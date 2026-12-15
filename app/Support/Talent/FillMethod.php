<?php

namespace App\Support\Talent;

/**
 * How a candidate filled in the Talent Network form (Phase 9), chosen at the
 * top of step 1 and switchable at any time:
 *
 * - Ai: the CV is read by Ollama and empty fields are filled in (Phase 7).
 * - Scanner: the CV is shown beside the form, split into blocks to copy from.
 * - Manual: the candidate types every answer; the CV is added on step 3.
 */
enum FillMethod: string
{
    case Ai = 'ai';
    case Scanner = 'scanner';
    case Manual = 'manual';

    /** For staff (the admin and the data export). */
    public function adminLabel(): string
    {
        return __("admin.candidates.fill_methods.{$this->value}");
    }
}
