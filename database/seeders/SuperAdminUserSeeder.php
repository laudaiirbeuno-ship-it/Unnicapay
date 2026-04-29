<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = Role::query()->where('name', Role::SUPERADMIN)->firstOrFail();

        User::updateOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'superadmin@unnicapay.local')],
            [
                'name' => env('SUPERADMIN_NAME', 'Super Administrador'),
                'password' => Hash::make(env('SUPERADMIN_PASSWORD', 'SuperAdmin123!')),
                'role_id' => $role->id,
                'email_verified_at' => now(),
            ]
        );
    }
}
