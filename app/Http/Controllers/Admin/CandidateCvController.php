<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads a candidate's CV from the private "cvs" disk:
 * /admin/candidates/{candidate}/cv?expires=…&signature=…
 *
 * Registered as an authenticated admin panel route (AdminPanelProvider), so
 * the panel's login and two-factor checks apply. On top of that the link
 * must be signed and unexpired (config('talent.cv.link_minutes')), and the
 * staff member must be allowed to view the candidate. Each download is
 * written to the activity log.
 *
 * Phase 11: ?version={id} downloads one of the candidate's earlier CVs (the
 * CV history); only a version of this candidate is found.
 */
class CandidateCvController extends Controller
{
    public function __invoke(Request $request, Candidate $candidate): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user !== null && $user->canAccessPanel(Filament::getPanel('admin')) && $user->can('view', $candidate), 403);

        $disk = Storage::disk(config('talent.cv.disk'));

        $version = $request->filled('version')
            ? $candidate->cvVersions()->whereKey((int) $request->query('version'))->firstOrFail()
            : null;

        [$path, $file] = $version ? [$version->path, $version->original_name] : [$candidate->cv_path, $candidate->cv_original_name];

        abort_if(blank($path) || ! $disk->exists($path), 404);

        activity('recruitment')
            ->performedOn($candidate)
            ->causedBy($user)
            ->event('cv_downloaded')
            ->withProperties(array_filter(['file' => $file, 'version' => $version?->getKey()]))
            ->log('cv_downloaded');

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $suffix = $version ? '-'.$version->uploaded_at?->format('Y-m-d') : '';

        return $disk->download($path, Str::slug($candidate->name).'-cv'.$suffix.'.'.$extension, [
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
