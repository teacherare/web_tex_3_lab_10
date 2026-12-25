<?php

namespace App\Services;

use App\Models\ScientificMetric;

interface ScientificMetricProfileSource
{
    public function retrieve(ScientificMetric $metric): string;
}
