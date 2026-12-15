<?php

namespace App\Support\Talent;

use App\Models\Application;
use App\Models\Candidate;
use App\Support\Countries;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export of candidates for the admin (Excel-friendly: UTF-8 with BOM).
 *
 * - Streamed straight to the browser: the file is never stored on the server.
 * - No CV and no CV link in the file.
 * - Cells that a spreadsheet would run as a formula (=, +, -, @, tab, CR) are
 *   prefixed with an apostrophe, so a candidate cannot plant one.
 * - Every export is written to the activity log (who, how many rows).
 */
class CandidateCsvExport
{
    public static function download(Builder $query): StreamedResponse
    {
        $query->with(['skills', 'applications']);
        $count = (clone $query)->count();

        activity('recruitment')
            ->causedBy(auth()->user())
            ->event('exported')
            ->withProperties(['rows' => $count])
            ->log('candidates_exported');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::headings(), escape: '');

            foreach ($query->lazy(200) as $candidate) {
                fputcsv($out, array_map(self::safe(...), self::row($candidate)), escape: '');
            }

            fclose($out);
        }, 'candidates-'.now(config('careers.timezone'))->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** @return list<string> */
    public static function headings(): array
    {
        return array_map(fn (string $key) => __("admin.candidates.export.{$key}"), [
            'name', 'email', 'phone', 'city', 'country', 'discipline', 'job_title', 'experience_level',
            'skills', 'preferred_role', 'work_arrangement', 'availability', 'linkedin_url', 'portfolio_url',
            'applied_for', 'application_status', 'status', 'email_verified_at', 'preferred_locale',
            'utm_source', 'utm_medium', 'utm_campaign', 'created_at',
        ]);
    }

    /** @return list<string> */
    public static function row(Candidate $candidate): array
    {
        $timezone = config('careers.timezone');

        return [
            $candidate->name,
            $candidate->email,
            (string) $candidate->phone,
            (string) $candidate->city,
            Countries::name((string) $candidate->country),
            $candidate->discipline->label(),
            (string) $candidate->job_title,
            $candidate->experience_level->label(),
            $candidate->skills->pluck('name')->implode('; '),
            (string) $candidate->preferred_role,
            $candidate->work_arrangement->label(),
            $candidate->availability->label(),
            (string) $candidate->linkedin_url,
            (string) $candidate->portfolio_url,
            $candidate->applications->pluck('role_title')->implode('; '),
            $candidate->applications->map(fn (Application $application) => $application->status->label())->implode('; '),
            $candidate->status->label(),
            (string) $candidate->email_verified_at?->timezone($timezone)->format('Y-m-d H:i'),
            strtoupper((string) $candidate->preferred_locale),
            (string) ($candidate->source['utm_source'] ?? ''),
            (string) ($candidate->source['utm_medium'] ?? ''),
            (string) ($candidate->source['utm_campaign'] ?? ''),
            $candidate->created_at->timezone($timezone)->format('Y-m-d H:i'),
        ];
    }

    /** Neutralises spreadsheet formulas ("=HYPERLINK(...)" and friends). */
    public static function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
