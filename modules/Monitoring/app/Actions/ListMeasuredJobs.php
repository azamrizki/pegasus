<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\MetricsRepository;

/**
 * Reads the job classes Horizon has throughput and runtime metrics for.
 */
final class ListMeasuredJobs
{
    public function __construct(
        private readonly MetricsRepository $metrics,
    ) {}

    /**
     * The measured job class names.
     *
     * @return list<string>
     */
    public function handle(): array
    {
        return array_values(array_map(fn (mixed $job): string => (string) $job, (array) $this->metrics->measuredJobs()));
    }
}
