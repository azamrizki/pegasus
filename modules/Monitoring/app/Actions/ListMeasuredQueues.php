<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\MetricsRepository;

/**
 * Reads the queues Horizon has throughput and runtime metrics for.
 */
final class ListMeasuredQueues
{
    public function __construct(
        private readonly MetricsRepository $metricsRepository,
    ) {}

    /**
     * The measured queue names.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        $measuredQueues = $this->metricsRepository
            ->measuredQueues();

        return array_values(array_map(fn (mixed $queue): string => (string) $queue, (array) $measuredQueues));
    }
}
