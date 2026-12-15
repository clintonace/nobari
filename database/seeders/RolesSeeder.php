<?php

namespace Database\Seeders;

use App\Support\AdminRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The three staff roles and their starting permissions.
 *
 * super_admin can do everything (Shield grants it through Gate::before), so it
 * needs no permissions here. Permission names follow Shield ("Update:Page");
 * `php artisan shield:generate --all --panel=admin` creates the full set.
 *
 * Safe to run again: roles and permissions are only ever added, so changes
 * made later in Admin → Roles are kept.
 */
class RolesSeeder extends Seeder
{
    /**
     * @var array<string, array<string, list<string>>>
     */
    public const PERMISSIONS = [
        'content_editor' => [
            'Page' => ['ViewAny', 'View', 'Update'],
            'Faq' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Reorder'],
            'MediaAsset' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
        ],
        'recruiter' => [
            'JobRole' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
            'Skill' => ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'],
            // Phase 6. Deleting a candidate (erasure) is left to super_admin.
            'Candidate' => ['ViewAny', 'View', 'Update', 'Export'],
            // Phase 8: the recruitment board and applications list.
            'Application' => ['ViewAny', 'View', 'Update'],
            'EmailTemplate' => ['ViewAny', 'View', 'Update'],
            'EmailLog' => ['ViewAny', 'View'],
            // Phase 11 addition: messages to candidates (Recruitment → Messages, "Send a message").
            'Broadcast' => ['ViewAny', 'View', 'Create'],
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (AdminRole::cases() as $adminRole) {
            $role = Role::findOrCreate($adminRole->value, 'web');

            foreach (self::PERMISSIONS[$adminRole->value] ?? [] as $model => $actions) {
                foreach ($actions as $action) {
                    $role->givePermissionTo(Permission::findOrCreate("{$action}:{$model}", 'web'));
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
