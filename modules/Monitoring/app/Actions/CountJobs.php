<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\JobRepository;

/**
 * Counts the jobs Horizon keeps in one of its lists.
 */
final class CountJobs
{
    public function __construct(
        private readonly JobRepository $jobs,
    ) {}

    /**
     * How many jobs the list holds; `recently_failed` counts the failures still inside the recent-failed window.
     *
     * @param  'recent'|'failed'|'pending'|'completed'|'silenced'|'recently_failed'  $list
     */
    public function handle(string $list): int
    {
        return (int) match ($list) {
            'recent' => $this->jobs->countRecent(),
            'failed' => $this->jobs->countFailed(),
            'pending' => $this->jobs->countPending(),
            'completed' => $this->jobs->countCompleted(),
            'silenced' => $this->jobs->countSilenced(),
            'recently_failed' => $this->jobs->countRecentlyFailed(),
        };
    }
}
