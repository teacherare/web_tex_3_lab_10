<?php

namespace Tests\Feature\Services;

use App\Models\Message;
use App\Models\PageView;
use App\Models\Student;
use App\Models\User;
use App\Services\PortfolioStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortfolioStatisticsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cache.default' => 'array',
            'session.driver' => 'database',
            'session.table' => 'sessions',
            'session.connection' => null,
            'portfolio.site_launch_date' => '2026-09-01',
        ]);

        Cache::flush();
    }

    public function test_get_statistics_returns_all_six_public_values(): void
    {
        DB::table('profiles')->insert([
            'name' => 'Test Portfolio',
            'updated_at' => '2026-10-03 10:00:00',
            'created_at' => '2026-09-01 10:00:00',
        ]);

        Message::create([
            'ism' => 'Aziz',
            'fam' => 'Karimov',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/example',
            'xabar' => 'Xabar',
            'show_author' => true,
        ]);

        DB::table('sessions')->insert([
            'id' => 'active-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => '',
            'last_activity' => now()->subMinute()->timestamp,
        ]);

        PageView::query()->whereKey(1)->update(['views' => 42]);

        $statistics = app(PortfolioStatisticsService::class)->getStatistics();

        $this->assertSame([
            'last_update_date',
            'message_count',
            'latest_commenter',
            'site_launch_date',
            'total_views',
            'online_users',
        ], array_keys($statistics));
        $this->assertSame('2026-10-03', $statistics['last_update_date']);
        $this->assertSame(1, $statistics['message_count']);
        $this->assertSame('Aziz Karimov', $statistics['latest_commenter']);
        $this->assertSame('2026-09-01', $statistics['site_launch_date']);
        $this->assertSame(42, $statistics['total_views']);
        $this->assertSame(1, $statistics['online_users']);
    }

    public function test_statistics_are_cached_for_thirty_seconds(): void
    {
        $service = app(PortfolioStatisticsService::class);
        $initial = $service->getStatistics();

        Message::create([
            'ism' => 'Bir',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/example',
            'xabar' => 'Bir',
            'show_author' => false,
        ]);

        $cached = $service->getStatistics();

        $this->assertSame($initial['message_count'], $cached['message_count']);

        $this->travel(31)->seconds();
        $refreshed = $service->getStatistics();

        $this->assertSame(1, $refreshed['message_count']);
    }

    public function test_public_page_requests_increment_views_but_admin_and_api_requests_do_not(): void
    {
        $this->get('/')->assertOk();
        $this->get('/admin')->assertRedirect();
        $this->get('/api/portfolio-statistics')->assertOk();

        $this->assertSame(1, (int) PageView::whereKey(1)->value('views'));
    }

    public function test_only_sessions_active_in_last_five_minutes_are_counted(): void
    {
        $now = now();

        DB::table('sessions')->insert([
            [
                'id' => 'active-one',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'payload' => '',
                'last_activity' => $now->copy()->subMinutes(4)->timestamp,
            ],
            [
                'id' => 'active-two',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'payload' => '',
                'last_activity' => $now->copy()->subMinute()->timestamp,
            ],
            [
                'id' => 'expired',
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Test',
                'payload' => '',
                'last_activity' => $now->copy()->subMinutes(6)->timestamp,
            ],
        ]);

        $statistics = app(PortfolioStatisticsService::class)->getStatistics();

        $this->assertSame(2, $statistics['online_users']);
    }

    public function test_latest_commenter_must_be_most_recent_message_with_author_consent(): void
    {
        Message::create([
            'ism' => 'Eski',
            'fam' => 'Ism',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/old',
            'xabar' => 'Eski',
            'show_author' => true,
            'created_at' => '2026-10-01 10:00:00',
        ]);

        Message::create([
            'ism' => 'Maxfiy',
            'fam' => 'Shaxs',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/private',
            'xabar' => 'Maxfiy',
            'show_author' => false,
            'created_at' => '2026-10-03 10:00:00',
        ]);

        Message::create([
            'ism' => 'Yangi',
            'fam' => 'Rozili',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/new',
            'xabar' => 'Yangi',
            'show_author' => true,
            'created_at' => '2026-10-02 10:00:00',
        ]);

        $statistics = app(PortfolioStatisticsService::class)->getStatistics();

        $this->assertSame('Yangi Rozili', $statistics['latest_commenter']);
    }

    public function test_administrator_cannot_activate_author_consent_through_update(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $message = Message::create([
            'ism' => 'Foydalanuvchi',
            'fam' => 'Roziligisiz',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/user',
            'xabar' => 'Xabar',
            'show_author' => false,
        ]);

        $this->actingAs($admin)
            ->patch('/admin/messages/'.$message->id, [
                'status' => 'read',
                'show_author' => '1',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $message->fresh()->show_author);
    }

    public function test_administrator_can_revoke_existing_author_consent_and_cache_is_cleared(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $message = Message::create([
            'ism' => 'Rozilik',
            'fam' => 'Berilgan',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/user',
            'xabar' => 'Xabar',
            'show_author' => true,
        ]);

        Cache::put(PortfolioStatisticsService::CACHE_KEY, ['latest_commenter' => 'Rozilik Berilgan'], 30);

        $this->actingAs($admin)
            ->patch('/admin/messages/'.$message->id, [
                'status' => 'read',
                'show_author' => '0',
            ])
            ->assertRedirect();

        $this->assertFalse((bool) $message->fresh()->show_author);
        $this->assertFalse(Cache::has(PortfolioStatisticsService::CACHE_KEY));
    }

    public function test_statistics_are_safe_when_no_content_or_sessions_exist(): void
    {
        $statistics = app(PortfolioStatisticsService::class)->getStatistics();

        $this->assertNull($statistics['last_update_date']);
        $this->assertSame(0, $statistics['message_count']);
        $this->assertNull($statistics['latest_commenter']);
        $this->assertSame('2026-09-01', $statistics['site_launch_date']);
        $this->assertSame(0, $statistics['total_views']);
        $this->assertSame(0, $statistics['online_users']);
    }

    public function test_unapproved_students_and_messages_do_not_affect_last_update_date(): void
    {
        DB::table('profiles')->insert([
            'name' => 'Ma’lum profil',
            'updated_at' => '2026-09-10 10:00:00',
            'created_at' => '2026-09-01 10:00:00',
        ]);

        Student::create([
            'name' => 'Tasdiqlanmagan talaba',
            'category' => 'bachelor',
            'status' => 'pending',
            'updated_at' => '2026-11-10 10:00:00',
            'created_at' => '2026-11-10 10:00:00',
        ]);

        Message::create([
            'ism' => 'Xabar',
            'ij_tarmoq_turi' => 'Telegram',
            'ij_tarmoq_manzili' => 'https://t.me/message',
            'xabar' => 'Yangilik',
            'show_author' => false,
            'updated_at' => '2026-12-10 10:00:00',
            'created_at' => '2026-12-10 10:00:00',
        ]);

        $statistics = app(PortfolioStatisticsService::class)->getStatistics();

        $this->assertSame('2026-09-10', $statistics['last_update_date']);
    }
}
