<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\JobRepository;
use stdClass;

/**
 * Reads one page of a Horizon job list, newest first.
 */
final class ListJobs
{
    public function __construct(
        private readonly JobRepository $jobs,
    ) {}

    /**
     * The jobs after the given list index (from the start when null), as Horizon stores them: the payload is
     * still a JSON string.
     *
     * @param  'recent'|'failed'|'pending'|'completed'|'silenced'  $list
     * @return list<stdClass>
     */
    public function handle(string $list, ?int $afterIndex): array
    {
        $index = $afterIndex === null ? null : (string) $afterIndex;

        $page = match ($list) {
            'recent' => $this->jobs->getRecent($index),
            'failed' => $this->jobs->getFailed($index),
            'pending' => $this->jobs->getPending($index),
            'completed' => $this->jobs->getCompleted($index),
            'silenced' => $this->jobs->getSilenced($index),
        };

        return array_values(array_filter($page->all(), fn (mixed $job): bool => $job instanceof stdClass));
    }
}
