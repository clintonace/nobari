<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Site settings get their defaults from database/settings (run by `migrate`).
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            StaffUserSeeder::class,
            ContentSeeder::class,
            SkillSeeder::class,
            EmailTemplateSeeder::class,
        ]);
    }
}
