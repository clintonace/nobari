<?php

namespace App\Services\Cv;

use RuntimeException;

/**
 * The CV scanner (cv-scanner container) gave no usable scan. $reason is one
 * of the constants below. The message is for the log and never has CV content.
 */
class CvScanFailed extends RuntimeException
{
    /** No CV_SCANNER_URL is set. */
    public const DISABLED = 'disabled';

    /** The scanner could not be reached or did not answer in time. */
    public const UNREACHABLE = 'unreachable';

    /** The PDF has a password, so it cannot be read. */
    public const PASSWORD = 'password_protected';

    /** The scanner refused the file: not a PDF, broken or too large. */
    public const UNREADABLE = 'unreadable';

    /** The scanner answered with an error. */
    public const ERROR = 'error';

    /** The answer was not the expected JSON. */
    public const INVALID = 'invalid';

    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message !== '' ? $message : "CV could not be scanned ({$reason}).");
    }
}
