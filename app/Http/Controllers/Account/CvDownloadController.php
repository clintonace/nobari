<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A candidate downloads their own CV (Phase 11): "current" or one of their
 * earlier versions by number. The version is looked up through the logged-in
 * candidate's own history, so another candidate's number is simply not found
 * (404). Files come from the private "cvs" disk, never from public storage.
 */
class CvDownloadController extends Controller
{
    public function __invoke(Request $request, string $version): StreamedResponse
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        [$path, $uploadedAt] = $version === 'current'
            ? [$candidate->cv_path, $candidate->cv_uploaded_at]
            : (function () use ($candidate, $version) {
                $record = $candidate->cvVersions()->whereKey((int) $version)->firstOrFail();

                return [$record->path, $record->uploaded_at];
            })();

        $disk = Storage::disk(config('talent.cv.disk'));

        abort_if(blank($path) || ! $disk->exists($path), 404);

        $name = Str::slug($candidate->name).'-cv'.($uploadedAt ? '-'.$uploadedAt->format('Y-m-d') : '').'.'.pathinfo($path, PATHINFO_EXTENSION);

        return $disk->download($path, $name, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
