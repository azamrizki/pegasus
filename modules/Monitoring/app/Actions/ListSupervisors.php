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
        private readonly SupervisorRepository $supervisorRepository,
    ) {}

    /**
     * Every supervisor (name, master, pid, status, processes per queue, options).
     *
     * @return list<stdClass>
     */
    public function handle(): array
    {
        $supervisors = $this->supervisorRepository
            ->all();

        return array_values(array_filter((array) $supervisors, fn (mixed $supervisor): bool => $supervisor instanceof stdClass));
    }
}
