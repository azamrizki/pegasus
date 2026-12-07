<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\MetricsRepository;

/**
 * Reads the headline throughput figures Horizon measures.
 */
final class ReadMetricsSummary
{
    public function __construct(
        private readonly MetricsRepository $metricsRepository,
    ) {}

    /**
     * Jobs processed per minute since the last snapshot, and the queues with the longest runtime and the
     * highest throughput (null until something was measured).
     *
     * @return array{jobs_per_minute: int, max_runtime_queue: string|null, max_throughput_queue: string|null}
     */
    public function handle(): array
    {
        $jobsPerMinute = $this->metricsRepository
            ->jobsProcessedPerMinute();
        $maxRuntimeQueue = $this->metricsRepository
            ->queueWithMaximumRuntime();
        $maxThroughputQueue = $this->metricsRepository
            ->queueWithMaximumThroughput();

        return [
            'jobs_per_minute' => (int) $jobsPerMinute,
            'max_runtime_queue' => $this->queueName($maxRuntimeQueue),
            'max_throughput_queue' => $this->queueName($maxThroughputQueue),
        ];
    }

    /**
     * A queue name as the repository returns it (documented as int, actually the name or null when nothing
     * was measured yet).
     */
    private function queueName(mixed $queue): ?string
    {
        return is_scalar($queue) && $queue !== '' ? (string) $queue : null;
    }
}
