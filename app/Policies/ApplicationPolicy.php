<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Application;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Applications (recruitment board and list, Phase 8). Update covers moving
 * an application, assigning its reviewer and sending recruitment emails.
 * Applications are created by the Talent Network form only, and go with
 * their candidate: no create or delete here.
 */
class ApplicationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Application');
    }

    public function view(AuthUser $authUser, Application $application): bool
    {
        return $authUser->can('View:Application');
    }

    public function create(AuthUser $authUser): bool
    {
        return false;
    }

    public function update(AuthUser $authUser, Application $application): bool
    {
        return $authUser->can('Update:Application');
    }

    /** Bulk changes on the list (status, reviewer, tags, emails). */
    public function updateAny(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Application');
    }

    public function delete(AuthUser $authUser, Application $application): bool
    {
        return false;
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
