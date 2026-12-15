<?php

use App\Models\User;
use App\Support\AdminRole;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StaffUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

it('creates the three roles and one user per role', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Role::pluck('name')->sort()->values()->all())->toBe(['content_editor', 'recruiter', 'super_admin']);

    foreach (StaffUserSeeder::USERS as $email => $definition) {
        $user = User::where('email', $email)->sole();

        expect($user->getRoleNames()->all())->toBe([$definition['role']->value])
            ->and(Hash::check('password', $user->password))->toBeTrue()
            // 2FA is set up by the user at first sign-in.
            ->and($user->getAppAuthenticationSecret())->toBeNull();
    }
});

it('can run again without duplicating anything', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Role::count())->toBe(3)
        ->and(User::count())->toBe(3)
        ->and(User::role(AdminRole::SuperAdmin->value)->count())->toBe(1);
});
