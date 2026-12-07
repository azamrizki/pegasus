<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\Contracts\MasterSupervisorRepository;
use stdClass;

/**
 * Reads the running Horizon master supervisors.
 */
final class ListMasterSupervisors
{
    public function __construct(
        private readonly MasterSupervisorRepository $masters,
    ) {}

    /**
     * Every master supervisor (name, environment, pid, status, supervisor names).
     *
     * @return list<stdClass>
     */
    public function handle(): array
    {
        return array_values(array_filter((array) $this->masters->all(), fn (mixed $master): bool => $master instanceof stdClass));
    }
}
