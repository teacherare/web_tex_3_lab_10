<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PortfolioStatisticsService;
use Illuminate\Http\JsonResponse;

class PortfolioStatisticsController extends Controller
{
    public function __construct(
        private readonly PortfolioStatisticsService $statistics
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(
            $this->statistics->getStatistics()
        );
    }
}
