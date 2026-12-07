<?php

namespace Database\Factories;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->slug(2),
            'guard_name' => 'web',
            'requires_2fa' => false,
        ];
    }

    /**
     * A role holding the given permissions, created when missing.
     *
     * @param  list<string>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        return $this->afterCreating(function (Role $role) use ($permissions): void {
            foreach ($permissions as $name) {
                Permission::findOrCreate($name);
            }

            $role->syncPermissions($permissions);
        });
    }

    /**
     * A role whose holders must enrol in two-factor authentication.
     */
    public function requiresTwoFactor(): static
    {
        return $this->state(fn (): array => ['requires_2fa' => true]);
    }
}
