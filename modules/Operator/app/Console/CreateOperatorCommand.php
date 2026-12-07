<?php

namespace Modules\Operator\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Support\Str;
use Modules\Operator\Services\OperatorService;

/**
 * Creates an operator from the terminal; the way to add the first superadmin.
 */
class CreateOperatorCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'operator:create
        {--fullname= : Full name of the operator}
        {--username= : Username for login}
        {--email= : Email address}
        {--password= : Password (hashed before it is stored)}
        {--role= : Role name to assign (default: superadmin)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a new operator via terminal';

    /**
     * Ask for every value not given as an option, validate, then create the operator.
     */
    public function handle(OperatorService $operatorService, ValidationFactory $validationFactory): int
    {
        $input = [
            'fullname' => $this->value('fullname', fn (): mixed => $this->ask('Full name')),
            'username' => Str::lower($this->value('username', fn (): mixed => $this->ask('Username'))),
            'email' => $this->value('email', fn (): mixed => $this->ask('Email (optional)', '')),
            'password' => $this->value('password', fn (): mixed => $this->secret('Password')),
            'role' => $this->value('role', fn (): mixed => $this->ask('Role', 'superadmin')),
        ];

        $validator = $validationFactory->make($input, [
            'fullname' => ['required', 'string', 'min:2', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:operators,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:operators,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', 'string', 'exists:roles,name'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $operator = $operatorService->createFromConsole([
            'username' => $input['username'],
            'password' => $input['password'],
            'role' => $input['role'] !== '' ? $input['role'] : null,
            'permissions' => [],
            'fullname' => $input['fullname'],
            'email' => $input['email'] !== '' ? $input['email'] : null,
            'phone' => null,
            'active' => true,
        ]);

        $this->info("Operator created: {$operator->fullname} ({$operator->username})");

        return self::SUCCESS;
    }

    /**
     * An option's value, or the answer to its prompt when the option was not given.
     *
     * @param  callable(): mixed  $prompt
     */
    private function value(string $option, callable $prompt): string
    {
        $value = $this->option($option) ?? $prompt();

        return is_string($value) ? trim($value) : '';
    }
}
