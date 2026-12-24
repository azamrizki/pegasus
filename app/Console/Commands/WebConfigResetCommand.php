<?php

namespace App\Console\Commands;

use App\Services\SettingService;
use Illuminate\Console\Command;

/**
 * Lifts a Web Config lockout from the command line.
 */
class WebConfigResetCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'web-config:reset';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Switch maintenance mode off and clear the IP access whitelist and blacklist';

    /**
     * Recovery path for a lockout the Web Config page itself can no longer fix,
     * e.g. an operator's IP changed after it was whitelisted. The maintenance
     * whitelist, the default locale and the default display timezone are left
     * as they are.
     */
    public function handle(SettingService $settingService): int
    {
        $settingService->reset();

        $this->info('Maintenance is off and the IP access lists are cleared.');

        return self::SUCCESS;
    }
}
