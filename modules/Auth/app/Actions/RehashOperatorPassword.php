<?php

namespace Modules\Auth\Actions;

use App\Models\Operator;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Upgrades an outdated password hash after the plain password was verified.
 */
final class RehashOperatorPassword
{
    public function __construct(
        private readonly Hasher $hasher,
    ) {}

    /**
     * Store a fresh hash of the verified password when the stored one uses outdated options.
     */
    public function handle(Operator $operator, string $password): void
    {
        $needsRehash = $this->hasher
            ->needsRehash($operator->password);

        if (! $needsRehash) {
            return;
        }

        $hashedPassword = $this->hasher
            ->make($password);

        $operator->forceFill(['password' => $hashedPassword])->save();
    }
}
