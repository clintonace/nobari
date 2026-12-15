<?php

namespace App\Services\Cv;

use RuntimeException;

/**
 * Ollama gave no usable answer. $reason is one of the constants below. The
 * exception message is for the log and never contains CV content.
 */
class CvParseFailed extends RuntimeException
{
    /** No OLLAMA_URL is set. */
    public const DISABLED = 'disabled';

    /** The server could not be reached or did not answer in time. */
    public const UNREACHABLE = 'unreachable';

    /** The server answered with an error (for example: model not installed). */
    public const ERROR = 'error';

    /** The answer was not the JSON object that was asked for. */
    public const INVALID = 'invalid';

    public function __construct(public readonly string $reason, string $message = '')
    {
        parent::__construct($message !== '' ? $message : "CV could not be parsed ({$reason}).");
    }
}
