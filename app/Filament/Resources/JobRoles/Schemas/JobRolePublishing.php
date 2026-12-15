<?php

namespace App\Filament\Resources\JobRoles\Schemas;

use App\Models\JobRole;
use App\Support\Careers\JobStatus;

/**
 * The "Publishing" choice in the job role form, and how it maps to the database.
 *
 * The form offers four choices; the database keeps three statuses:
 *
 * - draft      → Draft, no publish date (drafts never keep one)
 * - published  → Published now ("Publish immediately"; a role that is already
 *                live keeps its original publish date)
 * - scheduled  → Published with a future publish date, the only choice that
 *                shows the date field
 * - closed     → Closed, publish date kept for the record
 */
final class JobRolePublishing
{
    public const SCHEDULED = 'scheduled';

    /** @return array<string, string> */
    public static function options(?JobRole $record = null): array
    {
        return [
            JobStatus::Draft->value => __('admin.job_roles.publishing.draft'),
            JobStatus::Published->value => self::isLive($record)
                ? __('admin.job_roles.publishing.live')
                : __('admin.job_roles.publishing.now'),
            self::SCHEDULED => __('admin.job_roles.publishing.scheduled'),
            JobStatus::Closed->value => __('admin.job_roles.publishing.closed'),
        ];
    }

    /** Form state for an existing role: a published role with a future date shows as "scheduled". */
    public static function fill(array $data, JobRole $record): array
    {
        if ($record->isScheduled()) {
            $data['status'] = self::SCHEDULED;
        }

        return $data;
    }

    /** Database values from the form state, before a role is created or saved. */
    public static function prepare(array $data, ?JobRole $record = null): array
    {
        $choice = $data['status'] ?? JobStatus::Draft->value;

        switch ($choice) {
            case self::SCHEDULED:
                $data['status'] = JobStatus::Published->value;
                // published_at comes from the (required, future) date field.
                break;

            case JobStatus::Published->value:
                $data['published_at'] = self::isLive($record) ? $record->published_at : now();
                break;

            case JobStatus::Draft->value:
                $data['published_at'] = null;
                break;

            default:
                // Closed: keep the date the role went live.
                unset($data['published_at']);
        }

        return $data;
    }

    /** Published and already past its publish date. */
    private static function isLive(?JobRole $record): bool
    {
        return $record !== null
            && $record->status === JobStatus::Published
            && $record->published_at !== null
            && ! $record->published_at->isFuture();
    }
}
