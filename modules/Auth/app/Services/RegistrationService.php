<?php

namespace Modules\Auth\Services;

use App\Models\Operator;
use App\Services\ActivityLogService;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Modules\Auth\Actions\CreateRegisteredOperator;

/**
 * Self sign-up: whether it is open (`auth.registration.enabled`), and creating the operator a
 * guest signs up as, with the role `auth.registration.role`, then signing it in.
 *
 * @phpstan-type RegistrationData array{username: string, password: string, fullname: string, email: string}
 */
final readonly class RegistrationService
{
    public function __construct(
        private CreateRegisteredOperator $createRegisteredOperator,
        private AuthService $authService,
        private ActivityLogService $activityLogService,
        private ConnectionInterface $connectionInterface,
        private ConfigRepository $configRepository,
    ) {}

    /**
     * Whether guests may sign up.
     */
    public function enabled(): bool
    {
        return (bool) $this->configRepository
            ->get('auth.registration.enabled', false);
    }

    /**
     * Create the operator with the sign-up role, write the `registered` audit row as that
     * operator, then sign it in like a completed login (no 2FA is set up yet).
     *
     * @param  RegistrationData  $data
     */
    public function register(array $data, Request $request): Operator
    {
        $role = $this->configRepository
            ->get('auth.registration.role', 'operator');

        $operator = $this->connectionInterface
            ->transaction(fn (): Operator => $this->createRegisteredOperator
                ->handle($data, is_string($role) ? $role : 'operator'));

        $this->activityLogService
            ->log('registered', $operator, operatorId: $operator->id);

        $this->authService
            ->completeLogin($operator, false, $request);

        return $operator;
    }
}
