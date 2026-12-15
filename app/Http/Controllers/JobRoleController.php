<?php

namespace App\Http\Controllers;

use App\Models\JobRole;
use App\Support\Careers\JobPostingSchema;
use App\Support\Careers\JobStatus;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A role page: /en/careers/{slug}, /de/karriere/{slug}.
 *
 * - Open roles: Apply Now, share links, JobPosting and BreadcrumbList JSON-LD.
 * - Closed roles (closed, or past the deadline): a "closed" message, not a 404,
 *   without JobPosting and marked noindex so search engines drop the listing.
 * - Drafts and roles scheduled for later: 404, except for staff who may view
 *   roles (a preview, never cached or indexed).
 */
class JobRoleController extends Controller
{
    public function __invoke(Request $request, string $slug): Response
    {
        $role = JobRole::query()->with('shareImage.media')->where('slug', $slug)->first();

        abort_if($role === null, 404);

        $preview = $role->status === JobStatus::Draft
            || ($role->status === JobStatus::Published && $role->published_at?->isFuture());

        if ($preview) {
            abort_unless($request->user()?->can('view', $role), 404);
        }

        $locale = app()->getLocale();
        $closed = ! $preview && $role->isClosed();

        $response = response()->view('pages.role', [
            'role' => $role,
            'preview' => $preview,
            'closed' => $closed,
            'schema' => $closed || $preview
                ? JobPostingSchema::breadcrumbs($role, $locale)
                : [JobPostingSchema::jobPosting($role, $locale), JobPostingSchema::breadcrumbs($role, $locale)],
        ]);

        if ($preview) {
            $response->header('Cache-Control', 'no-store, private');
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
