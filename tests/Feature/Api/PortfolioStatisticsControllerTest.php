<?php

namespace Tests\Feature\Api;

use App\Models\Message;
use App\Models\PageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortfolioStatisticsControllerTest extends TestCase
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

    public function test_api_returns_exactly_the_public_statistics_keys(): void
    {
        $response = $this->getJson(route('api.portfolio.statistics'));

        $response->assertOk();
        $response->assertExactJson([
            'last_update_date' => null,
            'message_count' => 0,
            'latest_commenter' => null,
            'site_launch_date' => '2026-09-01',
            'total_views' => 0,
            'online_users' => 0,
        ]);
    }

    public function test_api_request_does_not_increment_page_views(): void
    {
        PageView::query()->whereKey(1)->update(['views' => 12]);

        $this->getJson(route('api.portfolio.statistics'))->assertOk();

        $this->assertSame(12, (int) PageView::whereKey(1)->value('views'));
    }

    public function test_api_request_does_not_update_session_activity(): void
    {
        DB::table('sessions')->insert([
            'id' => 'existing-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test',
            'payload' => '',
            'last_activity' => 100000,
        ]);

        $this->getJson(route('api.portfolio.statistics'))->assertOk();

        $this->assertSame(100000, (int) DB::table('sessions')
            ->where('id', 'existing-session')
            ->value('last_activity'));
    }

    public function test_api_returns_only_the_latest_commenter_who_consented(): void
    {
        Message::create([
            'ism' => 'Eski',
            'fam' => 'Rozili',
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

        $this->getJson(route('api.portfolio.statistics'))
            ->assertOk()
            ->assertJsonPath('latest_commenter', 'Eski Rozili');
    }

    public function test_api_is_limited_to_sixty_requests_per_minute(): void
    {
        for ($request = 1; $request <= 60; $request++) {
            $this->getJson(route('api.portfolio.statistics'))->assertOk();
        }

        $this->getJson(route('api.portfolio.statistics'))
            ->assertTooManyRequests();
    }
}
