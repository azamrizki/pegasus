<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\TagRepository;

/**
 * Reads the tags Horizon monitors, with how many jobs each one holds.
 */
final class ListMonitoredTags
{
    public function __construct(
        private readonly TagRepository $tags,
    ) {}

    /**
     * Every monitored tag and its job count, failed jobs included.
     *
     * @return list<array{tag: string, count: int}>
     */
    public function handle(): array
    {
        $monitored = [];

        foreach ((array) $this->tags->monitoring() as $tag) {
            $tag = (string) $tag;
            $monitored[] = ['tag' => $tag, 'count' => (int) $this->tags->count($tag) + (int) $this->tags->count('failed:'.$tag)];
        }

        return $monitored;
    }
}
