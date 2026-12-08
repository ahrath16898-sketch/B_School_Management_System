<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application roles.
     */
    public function run(): void
    {
        foreach (Role::ALL as $roleName) {
            Role::firstOrCreate(
                ['name' => $roleName],
                ['guard_name' => 'api']
            );
        }
    }
}
