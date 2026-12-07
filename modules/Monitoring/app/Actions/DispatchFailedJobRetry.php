<?php

namespace Modules\Monitoring\Actions;

use Illuminate\Contracts\Bus\Dispatcher;
use Laravel\Horizon\Jobs\RetryFailedJob;

/**
 * Asks Horizon to push a failed job back onto its queue.
 */
final class DispatchFailedJobRetry
{
    public function __construct(
        private readonly Dispatcher $dispatcher,
    ) {}

    /**
     * Dispatch Horizon's own retry job for the failed job id.
     */
    public function handle(string $id): void
    {
        $this->dispatcher
            ->dispatch(new RetryFailedJob($id));
    }
}
