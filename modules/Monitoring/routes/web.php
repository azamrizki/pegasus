<?php

use Illuminate\Support\Facades\Route;
use Modules\Monitoring\Http\Controllers\HorizonController;

/**
 * The in-app Horizon dashboard lives under the general `/monitor` area so other monitoring tools can sit beside
 * it later. Route names are prefixed `monitor.horizon.` so they never collide with Laravel Horizon's own `horizon.*`.
 */
Route::name('monitor.horizon.')
    ->prefix('monitor/horizon')
    ->controller(HorizonController::class)
    ->middleware('auth')
    ->group(function () {
        Route::get('/', 'index')->name('index')->middleware('can:horizon.read');

        /**
         * JSON feeds polled by the dashboard (read-only).
         */
        Route::middleware('can:horizon.read')->prefix('api')->name('api.')->group(function () {
            Route::get('stats', 'stats')->name('stats');
            Route::get('workload', 'workload')->name('workload');
            Route::get('masters', 'masters')->name('masters');
            Route::get('jobs/recent', 'recentJobs')->name('jobs.recent');
            Route::get('jobs/failed', 'failedJobs')->name('jobs.failed');
            Route::get('jobs/pending', 'pendingJobs')->name('jobs.pending');
            Route::get('jobs/completed', 'completedJobs')->name('jobs.completed');
            Route::get('jobs/silenced', 'silencedJobs')->name('jobs.silenced');
            Route::get('jobs/{id}', 'job')->name('jobs.show');
            Route::get('metrics/jobs', 'jobMetrics')->name('metrics.jobs');
            Route::get('metrics/queues', 'queueMetrics')->name('metrics.queues');
            Route::get('metrics/queues/{id}', 'queueMetric')->name('metrics.queue');
            Route::get('monitoring', 'monitoring')->name('monitoring');
        });

        /**
         * Mutating actions require the update permission.
         */
        Route::post('api/jobs/{id}/retry', 'retry')->name('api.jobs.retry')->middleware('can:horizon.update');
    });
