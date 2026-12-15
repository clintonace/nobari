<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CandidateNote;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

/**
 * Internal notes on a candidate (Phase 8). Whoever may see a candidate sees
 * their notes; whoever may update candidates writes them. Notes are never
 * edited; only the author or a super admin deletes one.
 */
class CandidateNotePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('View:Candidate');
    }

    public function view(AuthUser $authUser, CandidateNote $note): bool
    {
        return $authUser->can('View:Candidate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Candidate');
    }

    public function update(AuthUser $authUser, CandidateNote $note): bool
    {
        return false;
    }

    public function delete(AuthUser $authUser, CandidateNote $note): bool
    {
        return $note->user_id === $authUser->getAuthIdentifier()
            || ($authUser instanceof User && $authUser->isSuperAdmin());
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return false;
    }
}
