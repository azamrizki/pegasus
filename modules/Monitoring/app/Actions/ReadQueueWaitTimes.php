<?php

namespace Modules\Monitoring\Actions;

use Laravel\Horizon\WaitTimeCalculator;

/**
 * Reads how long each queue Horizon works needs to clear its backlog.
 */
final class ReadQueueWaitTimes
{
    public function __construct(
        private readonly WaitTimeCalculator $calculator,
    ) {}

    /**
     * Seconds to clear each queue, keyed `connection:queue`, longest first.
     *
     * @return array<string, float>
     */
    public function handle(): array
    {
        $waits = [];

        foreach ((array) $this->calculator->calculate() as $queue => $seconds) {
            $waits[(string) $queue] = is_numeric($seconds) ? (float) $seconds : 0.0;
        }

        return $waits;
    }
}
