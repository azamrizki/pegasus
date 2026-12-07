<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seeds the menu, the roles and permissions, and the default operators.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Order matters: ModuleSeeder declares which permissions exist,
     * RolePermissionSeeder creates them, OperatorSeeder assigns the roles.
     */
    public function run(): void
    {
        $this->call([
            ModuleSeeder::class,
            RolePermissionSeeder::class,
            OperatorSeeder::class,
        ]);
    }
}
