<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Models\CandidateMessage;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The candidate's inbox (Phase 11 addition): copies of the emails the site
 * sent them (App\Models\CandidateMessage), newest first. Opening one marks it
 * read. Only through the logged-in candidate's relation, so another
 * candidate's message is a 404.
 */
class InboxController extends Controller
{
    public const PER_PAGE = 20;

    public function index(Request $request): View
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        return view('account.inbox', [
            'messages' => $candidate->messages()->paginate(self::PER_PAGE),
        ]);
    }

    public function show(Request $request, string $message): View
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        /** @var CandidateMessage $found */
        $found = $candidate->messages()->whereKey((int) $message)->firstOrFail();
        $found->markRead();

        return view('account.inbox-message', [
            'message' => $found,
            'candidate' => $candidate,
        ]);
    }
}
