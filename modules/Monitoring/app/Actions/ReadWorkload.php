<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\WorkloadRepository;

/**
 * Reads the current workload of every queue Horizon works.
 */
final class ReadWorkload
{
    public function __construct(
        private readonly WorkloadRepository $workloadRepository,
    ) {}

    /**
     * One row per queue: its name, pending jobs, seconds to clear and assigned processes.
     *
     * @return list<array{name: string, length: int, wait: int, processes: int, split_queues: array<int, array{name: string, wait: int, length: int}>|null}>
     */
    public function handle(): array
    {
        $workload = $this->workloadRepository
            ->get();

        return array_values($workload);
    }
}
