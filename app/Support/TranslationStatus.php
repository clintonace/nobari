<?php

namespace App\Support;

/**
 * State of one translation (e.g. German) of a CMS record, measured against
 * the source language (English).
 */
enum TranslationStatus: string
{
    /** Checked and approved by a person against the current English text. */
    case Complete = 'complete';

    /** Never approved, or a required field is empty. The site shows English instead. */
    case Missing = 'missing';

    /** Approved once, but the English text has changed since. */
    case Outdated = 'outdated';

    public function label(): string
    {
        return __("admin.translation_status.{$this->value}");
    }

    public function color(): string
    {
        return match ($this) {
            self::Complete => 'success',
            self::Missing => 'danger',
            self::Outdated => 'warning',
        };
    }
}
