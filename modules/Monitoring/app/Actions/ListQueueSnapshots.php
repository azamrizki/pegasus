<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\MetricsRepository;
use stdClass;

/**
 * Reads the metric snapshots Horizon took of one queue.
 */
final class ListQueueSnapshots
{
    public function __construct(
        private readonly MetricsRepository $metrics,
    ) {}

    /**
     * The queue's snapshots, oldest first (time, throughput, runtime in milliseconds, wait).
     *
     * @return list<stdClass>
     */
    public function handle(string $queue): array
    {
        return array_values(array_filter((array) $this->metrics->snapshotsForQueue($queue), fn (mixed $snapshot): bool => $snapshot instanceof stdClass));
    }
}
