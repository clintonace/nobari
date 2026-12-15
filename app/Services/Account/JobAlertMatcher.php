<?php

namespace App\Services\Account;

use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Which new roles to tell a candidate about (Phase 11, job alerts).
 *
 * A role matches when its workstream is the candidate's main field, or when
 * one of its required or preferred skills (in any language) is one of the
 * candidate's skills. Roles the candidate has already applied for are left out.
 */
class JobAlertMatcher
{
    /** @return Builder<Candidate> Candidates who switched job alerts on and can still receive them. */
    public static function subscribers(): Builder
    {
        return Candidate::query()
            ->where('job_alerts', true)
            ->whereNotNull('email_verified_at')
            ->whereNull('anonymised_at');
    }

    /** @return Builder<JobRole> Published roles whose alerts have not gone out yet. */
    public static function newRoles(): Builder
    {
        return JobRole::query()->listed()->whereNull('alerts_sent_at');
    }

    /**
     * @param  Collection<int, JobRole>  $roles
     * @return list<int> ids of the roles in $roles that match $candidate
     */
    public function matching(Candidate $candidate, Collection $roles): array
    {
        $skills = $candidate->skills->map(fn (Skill $skill) => Skill::slugFor($skill->name))->filter()->all();
        $applied = $candidate->applications()->whereNotNull('job_role_id')->pluck('job_role_id')->all();

        return $roles
            ->reject(fn (JobRole $role) => in_array($role->getKey(), $applied, true))
            ->filter(fn (JobRole $role) => $this->matches($candidate, $role, $skills))
            ->map(fn (JobRole $role) => (int) $role->getKey())
            ->values()
            ->all();
    }

    /** @param  list<string>  $skills  the candidate's skills as slugs */
    public function matches(Candidate $candidate, JobRole $role, array $skills): bool
    {
        if ($candidate->discipline !== null && $role->workstream !== null && $candidate->discipline->value === $role->workstream->value) {
            return true;
        }

        return array_intersect($skills, self::roleSkills($role)) !== [];
    }

    /** @return list<string> The role's required and preferred skills in every language, as slugs. */
    public static function roleSkills(JobRole $role): array
    {
        $names = [];

        foreach (Locales::all() as $locale) {
            foreach (['required_skills', 'preferred_skills'] as $attribute) {
                foreach ((array) $role->getTranslation($attribute, $locale, false) as $name) {
                    $names[] = Skill::slugFor((string) $name);
                }
            }
        }

        return array_values(array_unique(array_filter($names)));
    }
}
