<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\SupervisorRepository;
use stdClass;

/**
 * Reads the running Horizon supervisors.
 */
final class ListSupervisors
{
    public function __construct(
        private readonly SupervisorRepository $supervisors,
    ) {}

    /**
     * Every supervisor (name, master, pid, status, processes per queue, options).
     *
     * @return list<stdClass>
     */
    public function handle(): array
    {
        return array_values(array_filter((array) $this->supervisors->all(), fn (mixed $supervisor): bool => $supervisor instanceof stdClass));
    }
}
