<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\JobRepository;
use stdClass;

/**
 * Reads one job Horizon still remembers.
 */
final class FindJob
{
    public function __construct(
        private readonly JobRepository $jobs,
    ) {}

    /**
     * The job record by its id (payload still a JSON string), or null when Horizon no longer has it.
     */
    public function handle(string $id): ?stdClass
    {
        $job = $this->jobs->getJobs([$id])->first();

        return $job instanceof stdClass ? $job : null;
    }
}
