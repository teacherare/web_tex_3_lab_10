<?php

namespace App\Services;

final readonly class ScientificMetricProfilePage
{
    public function __construct(
        public int $httpStatus,
        public string $finalUrl,
        public string $html,
        public string $content,
        public ?string $charset = null,
    ) {}
}
