<?php

namespace App\Services;

use App\Models\Education;
use App\Models\Experience;
use App\Models\Message;
use App\Models\Other;
use App\Models\PageView;
use App\Models\Profile;
use App\Models\Publication;
use App\Models\Student;
use App\Models\Teaching;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PortfolioStatisticsService
{
    public const CACHE_KEY = 'portfolio.statistics';

    public function getStatistics(): array
    {
        return Cache::remember(self::CACHE_KEY, 30, function (): array {
            return [
                'last_update_date' => $this->lastUpdateDate(),
                'message_count' => Message::count(),
                'latest_commenter' => $this->latestCommenter(),
                'site_launch_date' => config('portfolio.site_launch_date'),
                'total_views' => (int) (PageView::whereKey(1)->value('views') ?? 0),
                'online_users' => $this->onlineUsers(),
            ];
        });
    }

    public function forgetStatistics(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function lastUpdateDate(): ?string
    {
        $dates = [
            Profile::max('updated_at'),
            Education::max('updated_at'),
            Experience::max('updated_at'),
            Publication::max('updated_at'),
            Teaching::max('updated_at'),
            Other::max('updated_at'),
            Student::where('status', 'approved')->max('updated_at'),
        ];

        $dates = array_values(array_filter($dates));

        if ($dates === []) {
            return null;
        }

        $latestTimestamp = collect($dates)
            ->map(fn (string $date): int => Carbon::parse($date)->getTimestamp())
            ->max();

        return $latestTimestamp
            ? Carbon::createFromTimestamp((int) $latestTimestamp)->toDateString()
            : null;
    }

    private function latestCommenter(): ?string
    {
        $message = Message::query()
            ->where('show_author', true)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first(['ism', 'fam']);

        if (! $message) {
            return null;
        }

        $name = trim(trim((string) $message->ism).' '.trim((string) ($message->fam ?? '')));

        return $name !== '' ? $name : null;
    }

    private function onlineUsers(): int
    {
        if (config('session.driver') !== 'database') {
            return 0;
        }

        $table = config('session.table', 'sessions');
        $connection = config('session.connection');

        $threshold = now()->subMinutes(5)->timestamp;

        $query = DB::connection($connection)->table($table)
            ->where('last_activity', '>=', $threshold);

        return (int) $query->count();
    }
}
