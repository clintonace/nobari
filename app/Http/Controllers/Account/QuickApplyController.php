<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\Account\QuickApply;
use App\Support\Account\AccountUrls;
use App\Support\Careers\JobStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Quick apply (Phase 11): /en/account/apply/{role}. A dashboard page (not
 * the cached public role page), so a guest is sent to the login and back.
 *
 * show(): the role, the profile and CV that will be sent, and the consent.
 * store(): applies with App\Services\Account\QuickApply.
 */
class QuickApplyController extends Controller
{
    public function show(Request $request, string $slug): View
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');
        $role = $this->role($slug);

        return view('account.apply', [
            'candidate' => $candidate,
            'role' => $role,
            'state' => $this->state($candidate, $role),
        ]);
    }

    public function store(Request $request, string $slug, QuickApply $quickApply): RedirectResponse
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');
        $role = $this->role($slug);

        $request->validate(
            ['consent' => ['accepted']],
            ['consent.accepted' => __('account.apply.consent_required')],
        );

        if ($this->state($candidate, $role) !== 'ready') {
            return redirect()->to(AccountUrls::to('account_apply', ['slug' => $role->slug]));
        }

        $quickApply->apply($candidate, $role, app()->getLocale());

        return redirect()
            ->to(AccountUrls::to('account_applications'))
            ->with('status', __('account.apply.done', ['title' => $role->translated('title')]));
    }

    /** Published roles only (open, scheduled or past their deadline); drafts and closed roles are 404. */
    private function role(string $slug): JobRole
    {
        return JobRole::query()
            ->where('slug', $slug)
            ->where('status', JobStatus::Published)
            ->firstOrFail();
    }

    /** @return 'ready'|'applied'|'closed'|'no_cv' */
    private function state(Candidate $candidate, JobRole $role): string
    {
        return match (true) {
            QuickApply::hasApplied($candidate, $role) => 'applied',
            ! $role->isOpen() => 'closed',
            blank($candidate->cv_path) => 'no_cv',
            default => 'ready',
        };
    }
}
