<?php

namespace App\Services\Recruitment;

use App\Models\Application;
use App\Models\User;
use App\Support\Talent\ApplicationStatus;

/**
 * Moves applications through the recruitment pipeline (board, lists, bulk
 * actions) and assigns reviewers. Every change is written to the activity log
 * by the Application model, with the signed-in user as the one who did it.
 *
 * - Nothing moves into or out of New: New means the candidate has not
 *   confirmed their email address yet (it becomes Received when they do).
 * - Anonymised profiles are closed.
 */
class Pipeline
{
    /**
     * @return bool false when the application already had that status
     *
     * @throws RecruitmentRefused
     */
    public function move(Application $application, ApplicationStatus $to): bool
    {
        $this->ensureOpen($application);

        if ($to === ApplicationStatus::New) {
            throw new RecruitmentRefused('to_new');
        }

        if ($application->status === $to) {
            return false;
        }

        $application->update(['status' => $to]);

        return true;
    }

    /**
     * Moves each application it can; the others are counted with the reason.
     *
     * @param  iterable<Application>  $applications
     * @return array{moved: int, skipped: int}
     */
    public function moveMany(iterable $applications, ApplicationStatus $to): array
    {
        $result = ['moved' => 0, 'skipped' => 0];

        foreach ($applications as $application) {
            try {
                $this->move($application, $to) ? $result['moved']++ : $result['skipped']++;
            } catch (RecruitmentRefused) {
                $result['skipped']++;
            }
        }

        return $result;
    }

    /**
     * @return bool false when nothing changed
     *
     * @throws RecruitmentRefused
     */
    public function assignReviewer(Application $application, ?User $reviewer): bool
    {
        $this->ensureOpen($application);

        if ($reviewer !== null && ! $reviewer->can('Update:Application')) {
            throw new RecruitmentRefused('not_a_reviewer');
        }

        if ($application->reviewer_id === $reviewer?->getKey()) {
            return false;
        }

        $application->update(['reviewer_id' => $reviewer?->getKey()]);

        return true;
    }

    /** @throws RecruitmentRefused */
    private function ensureOpen(Application $application): void
    {
        if ($application->candidate?->isAnonymised()) {
            throw new RecruitmentRefused('anonymised');
        }

        if ($application->status === ApplicationStatus::New) {
            throw new RecruitmentRefused('unconfirmed');
        }
    }
}
