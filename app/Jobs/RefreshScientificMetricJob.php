<?php

namespace App\Jobs;

use App\Services\GeminiModelFailover;
use App\Services\ScientificMetricProfileSource;
use App\Services\ScientificMetricRefreshService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RefreshScientificMetricJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 80;

    public int $uniqueFor = 600;

    public function __construct(
        public int $scientificMetricId,
        public string $expectedProfileIdentifier,
    ) {}

    public function uniqueId(): string
    {
        return $this->scientificMetricId.':'.$this->expectedProfileIdentifier;
    }

    public function handle(
        ScientificMetricRefreshService $refresh,
        ScientificMetricProfileSource $profileSource,
        GeminiModelFailover $failover,
    ): void {
        $refresh->refresh(
            $this->scientificMetricId,
            $this->expectedProfileIdentifier,
            $profileSource,
            $failover,
        );
    }
}
