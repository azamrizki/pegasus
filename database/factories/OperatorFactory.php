<?php

namespace Database\Factories;

use App\Models\Operator;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Operator>
 */
class OperatorFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'fullname' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'active' => true,
            'blocked' => false,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * An operator blocked from signing in.
     */
    public function blocked(): static
    {
        return $this->state(fn (): array => [
            'blocked' => true,
            'blocked_reason' => 'Test blocked',
        ]);
    }

    /**
     * An operator switched off by an administrator.
     */
    public function inactive(): static
    {
        return $this->state(fn (): array => ['active' => false]);
    }

    /**
     * An operator holding the given role, created when missing.
     */
    public function withRole(string $role): static
    {
        return $this->afterCreating(function (Operator $operator) use ($role): void {
            $operator->assignRole(Role::findOrCreate($role));
        });
    }

    /**
     * An operator holding exactly these permissions through a role of their own.
     *
     * @param  list<string>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        return $this->afterCreating(function (Operator $operator) use ($permissions): void {
            $role = Role::factory()->withPermissions($permissions)->create();

            $operator->assignRole($role);
        });
    }

    /**
     * A superadmin: every gate passes through Gate::before.
     */
    public function superadmin(): static
    {
        return $this->withRole('superadmin');
    }
}
