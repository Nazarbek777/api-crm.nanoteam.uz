<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultEmail = env('SUPER_ADMIN_EMAIL', 'admin@crm.nanoteam.uz');
        $defaultName = env('SUPER_ADMIN_NAME', 'Super Admin');
        $defaultPassword = env('SUPER_ADMIN_PASSWORD', 'password123');

        User::updateOrCreate(
            ['email' => $defaultEmail],
            [
                'name' => $defaultName,
                'password' => Hash::make($defaultPassword),
                'role' => 'super_admin',
            ]
        );
    }
}


