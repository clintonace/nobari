<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AdminRole;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * One admin user per role, for development and first set-up.
 *
 *   admin@nobari.local      super_admin
 *   editor@nobari.local     content_editor
 *   recruiter@nobari.local  recruiter
 *
 * Password: SEED_STAFF_PASSWORD from .env ("password" when unset, outside production).
 * Each user must set up two-factor authentication at first sign-in.
 * Safe to run again: existing users keep their password and 2FA.
 */
class StaffUserSeeder extends Seeder
{
    public const USERS = [
        'admin@nobari.local' => ['name' => 'NOBARI Admin', 'role' => AdminRole::SuperAdmin],
        'editor@nobari.local' => ['name' => 'Content Editor', 'role' => AdminRole::ContentEditor],
        'recruiter@nobari.local' => ['name' => 'Recruiter', 'role' => AdminRole::Recruiter],
    ];

    public function run(): void
    {
        $password = env('SEED_STAFF_PASSWORD');

        if (blank($password)) {
            if (app()->isProduction()) {
                throw new RuntimeException('Set SEED_STAFF_PASSWORD before seeding staff users in production.');
            }

            $password = 'password';
        }

        foreach (self::USERS as $email => $user) {
            $model = User::firstOrCreate(
                ['email' => $email],
                ['name' => $user['name'], 'password' => $password, 'email_verified_at' => now()],
            );

            $model->syncRoles([$user['role']->value]);
        }
    }
}
