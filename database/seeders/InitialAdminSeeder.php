<?php

namespace Database\Seeders;

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Seeder;
use RuntimeException;

class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $credentials = config('desa.super_admin');
        $requiredValues = [
            'name' => $credentials['name'] ?? null,
            'email' => $credentials['email'] ?? null,
            'username' => $credentials['username'] ?? null,
            'password' => $credentials['password'] ?? null,
        ];

        if (in_array(null, $requiredValues, true) || in_array('', $requiredValues, true)) {
            throw new RuntimeException('Set SUPER_ADMIN_NAME, SUPER_ADMIN_EMAIL, SUPER_ADMIN_USERNAME, and SUPER_ADMIN_PASSWORD in .env before running the seeders.');
        }

        if (! filter_var($requiredValues['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SUPER_ADMIN_EMAIL must contain a valid email address.');
        }

        if (mb_strlen($requiredValues['password']) < 12) {
            throw new RuntimeException('SUPER_ADMIN_PASSWORD must contain at least 12 characters.');
        }

        $admin = User::withTrashed()->firstOrCreate(
            ['email' => $requiredValues['email']],
            [
                'name' => $requiredValues['name'],
                'username' => $requiredValues['username'],
                'password_hash' => $requiredValues['password'],
                'role' => UserRole::SuperAdmin,
                'is_active' => true,
                'failed_login_count' => 0,
                'must_change_password' => false,
            ],
        );

        if ($admin->trashed() || $admin->role !== UserRole::SuperAdmin) {
            throw new RuntimeException('The configured super admin email is already assigned to an inactive or non-super-admin account. Resolve it before seeding.');
        }
    }
}
