<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Services\Account\JobAlertMatcher;
use App\Support\Account\ApplicationProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The dashboard overview (Phase 11): stat cards (applications in progress,
 * CV, German level, job alerts), the latest applications and open roles that
 * match the profile, each with Quick apply.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, JobAlertMatcher $matcher): View
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');
        $candidate->load('skills');

        $applications = $candidate->applications()->with('jobRole')->latest('applied_at')->latest('id')->get();

        $openRoles = JobRole::query()->listed()->orderByDesc('published_at')->limit(50)->get();
        $matchIds = $matcher->matching($candidate, $openRoles);

        return view('account.dashboard', [
            'candidate' => $candidate,
            'recentApplications' => $applications->take(3),
            'activeCount' => $applications->filter(fn (Application $application) => ApplicationProgress::for($application->status)->isActive())->count(),
            'totalCount' => $applications->count(),
            'matchingRoles' => $openRoles->filter(fn (JobRole $role) => in_array($role->getKey(), $matchIds, true))->take(3)->values(),
        ]);
    }
}
