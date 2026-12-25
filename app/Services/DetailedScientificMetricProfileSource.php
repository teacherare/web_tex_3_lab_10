<?php

namespace App\Services;

use App\Models\ScientificMetric;

interface DetailedScientificMetricProfileSource extends ScientificMetricProfileSource
{
    public function retrievePage(ScientificMetric $metric): ScientificMetricProfilePage;
}
