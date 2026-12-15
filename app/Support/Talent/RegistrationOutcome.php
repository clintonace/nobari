<?php

namespace App\Support\Talent;

/** What happened to a Talent Network submission. */
enum RegistrationOutcome: string
{
    /** A new profile, waiting for the email to be confirmed. */
    case Created = 'created';

    /** The email was registered but not confirmed yet: that profile was updated. */
    case Updated = 'updated';

    /** The email belongs to a confirmed profile: the update waits for the confirmation link. */
    case PendingConfirmation = 'pending_confirmation';
}
