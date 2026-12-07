<?php

namespace Database\Seeders;

use App\Models\Operator;
use Illuminate\Database\Seeder;

/**
 * Seeds the default superadmin and read-only operator accounts.
 */
class OperatorSeeder extends Seeder
{
    /**
     * Seed one superadmin and one read-only operator. Safe to re-run: keyed on username.
     */
    public function run(): void
    {
        Operator::query()->updateOrCreate(
            ['username' => 'superadmin'],
            ['fullname' => 'Super Admin', 'email' => 'superadmin@email.com', 'password' => 'qwe123', 'active' => true],
        )->syncRoles(['superadmin']);

        Operator::query()->updateOrCreate(
            ['username' => 'operator'],
            ['fullname' => 'Regular Operator', 'email' => 'operator@email.com', 'password' => 'qwe123', 'active' => true],
        )->syncRoles(['operator']);
    }
}
