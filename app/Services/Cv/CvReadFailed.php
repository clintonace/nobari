<?php

namespace App\Services\Cv;

use RuntimeException;

/**
 * The text of a CV could not be read. $reason is one of the constants below;
 * the form shows a message for it (talent.autofill.failures.*).
 */
class CvReadFailed extends RuntimeException
{
    /** A PDF with (almost) no text: a scanned page or a picture. */
    public const NO_TEXT = 'no_text';

    /** A broken, password-protected or oversized file. */
    public const UNREADABLE = 'unreadable';

    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message !== '' ? $message : "CV text could not be read ({$reason}).");
    }
}
