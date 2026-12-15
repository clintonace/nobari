<?php

namespace App\Support\Talent;

/**
 * A CV with a scan for the copy panel (App\Support\Talent\CvScan):
 * - TemporaryCv: uploaded at the top of the Talent Network form (Phase 9);
 * - SavedCvScan: a candidate's saved CV, scanned once and kept (Phase 11 addition).
 */
interface ScannedCv
{
    /**
     * [] before scanning, then stage scanning, done (with result: pages
     * without images, detected, method) or failed (error).
     *
     * @return array{stage?: string, error?: string, result?: array<string, mixed>}
     */
    public function scanStatus(): array;

    /** A signed, relative link to a scanned page image. */
    public function scanPageUrl(int $number): string;
}
