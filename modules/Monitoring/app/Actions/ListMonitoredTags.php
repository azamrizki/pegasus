<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\TagRepository;

/**
 * Reads the tags Horizon monitors, with how many jobs each one holds.
 */
final class ListMonitoredTags
{
    public function __construct(
        private readonly TagRepository $tagRepository,
    ) {}

    /**
     * Every monitored tag and its job count, failed jobs included.
     *
     * @return list<array{tag: string, count: int}>
     */
    public function handle(): array
    {
        $monitored = [];

        $tags = $this->tagRepository
            ->monitoring();

        foreach ((array) $tags as $tag) {
            $tag = (string) $tag;
            $jobCount = $this->tagRepository
                ->count($tag);
            $failedCount = $this->tagRepository
                ->count('failed:'.$tag);

            $monitored[] = ['tag' => $tag, 'count' => (int) $jobCount + (int) $failedCount];
        }

        return $monitored;
    }
}
