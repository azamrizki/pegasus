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
        private readonly JobRepository $jobRepository,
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
            'recent' => $this->jobRepository
                ->getRecent($index),
            'failed' => $this->jobRepository
                ->getFailed($index),
            'pending' => $this->jobRepository
                ->getPending($index),
            'completed' => $this->jobRepository
                ->getCompleted($index),
            'silenced' => $this->jobRepository
                ->getSilenced($index),
        };

        return array_values(array_filter($page->all(), fn (mixed $job): bool => $job instanceof stdClass));
    }
}
