<?php

namespace App\Services\Recruitment;

use RuntimeException;

/**
 * A recruitment action that is not allowed for this record (for example moving
 * an unconfirmed application). The message is translated, ready to show to staff.
 */
class RecruitmentRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(__("admin.recruitment.refused.{$reason}"));
    }
}
