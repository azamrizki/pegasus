<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\JobRepository;

/**
 * Counts the jobs Horizon keeps in one of its lists.
 */
final class CountJobs
{
    public function __construct(
        private readonly JobRepository $jobRepository,
    ) {}

    /**
     * How many jobs the list holds; `recently_failed` counts the failures still inside the recent-failed window.
     *
     * @param  'recent'|'failed'|'pending'|'completed'|'silenced'|'recently_failed'  $list
     */
    public function handle(string $list): int
    {
        return (int) match ($list) {
            'recent' => $this->jobRepository
                ->countRecent(),
            'failed' => $this->jobRepository
                ->countFailed(),
            'pending' => $this->jobRepository
                ->countPending(),
            'completed' => $this->jobRepository
                ->countCompleted(),
            'silenced' => $this->jobRepository
                ->countSilenced(),
            'recently_failed' => $this->jobRepository
                ->countRecentlyFailed(),
        };
    }
}
