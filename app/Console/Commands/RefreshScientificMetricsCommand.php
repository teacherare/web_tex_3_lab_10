<?php

namespace App\Console\Commands;

use App\Models\ScientificMetric;
use App\Services\ScientificMetricRefreshService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('scientific-metrics:refresh')]
#[Description('Queue refreshes for configured scientific author profiles')]
class RefreshScientificMetricsCommand extends Command
{
    public function handle(ScientificMetricRefreshService $refresh): int
    {
        $queued = 0;
        $metrics = ScientificMetric::query()
            ->whereNotNull('profile_url')
            ->where('profile_url', '<>', '')
            ->get();

        foreach ($metrics as $metric) {
            if ($refresh->queueRefresh($metric)) {
                $queued++;
            }
        }

        $this->info("Queued {$queued} scientific metric profile refresh(es).");

        return self::SUCCESS;
    }
}
