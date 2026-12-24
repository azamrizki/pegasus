<?php

namespace App\Services;

use Illuminate\Container\Attributes\Scoped;

/**
 * Extra context for every audit row written while a block runs: a restore from the record history tags the
 * `updated` row the module writes with `restored_from`. One instance per request (scoped), shared by
 * {@see ActivityLogService} and the code that opens the block.
 */
#[Scoped]
final class ActivityLogContext
{
    /** @var array<string, mixed> */
    private array $context = [];

    /**
     * Run a block with the context added to the audit rows it writes; the previous context comes back afterwards.
     *
     * @template TReturn
     *
     * @param  array<string, mixed>  $context
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public function run(array $context, callable $callback): mixed
    {
        $previous = $this->context;
        $this->context = [...$previous, ...$context];

        try {
            return $callback();
        } finally {
            $this->context = $previous;
        }
    }

    /**
     * The context of the running block, empty outside one.
     *
     * @return array<string, mixed>
     */
    public function current(): array
    {
        return $this->context;
    }
}
