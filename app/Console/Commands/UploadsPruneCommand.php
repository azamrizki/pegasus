<?php

namespace App\Console\Commands;

use App\Services\UploadService;
use Illuminate\Console\Command;

/**
 * Deletes the direct uploads that were never saved with a record.
 */
class UploadsPruneCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'uploads:prune';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete temporary uploads whose token has expired';

    /**
     * Delete the objects under the temporary prefix older than the token lifetime. Does nothing while the
     * uploads disk is not configured.
     */
    public function handle(UploadService $uploadService): int
    {
        $isConfigured = $uploadService
            ->isConfigured();

        if (! $isConfigured) {
            $this->components->warn('The uploads disk is not configured; nothing to prune.');

            return self::SUCCESS;
        }

        $deleted = $uploadService
            ->prune();

        $this->components->info("Deleted {$deleted} stale upload(s).");

        return self::SUCCESS;
    }
}
