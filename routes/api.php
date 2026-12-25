<?php

use App\Http\Controllers\Api\PortfolioStatisticsController;
use Illuminate\Support\Facades\Route;

Route::get(
    '/portfolio-statistics',
    [PortfolioStatisticsController::class, 'index']
)
    ->middleware('throttle:60,1')
    ->name('api.portfolio.statistics');
