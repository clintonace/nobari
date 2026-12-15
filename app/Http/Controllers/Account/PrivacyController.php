<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Candidate;
use App\Services\Recruitment\CandidateDataExport;
use App\Services\Recruitment\CandidateEraser;
use App\Support\Account\AccountUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "My data" (Phase 11).
 *
 * download(): everything we hold about the candidate as a ZIP (the same
 * export staff use for data requests, without internal notes), after the
 * password is typed again.
 * destroy(): deletes the account for good (profile, CVs and their history,
 * applications, consents, emails): the same eraser staff use. Needs the
 * password and a confirmation tick; logs the candidate out.
 */
class PrivacyController extends Controller
{
    public function show(): View
    {
        return view('account.data');
    }

    public function download(Request $request, CandidateDataExport $export): StreamedResponse
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        $request->validateWithBag('download', [
            'password' => ['required', 'string', 'current_password:candidate'],
        ], [], ['password' => __('account.fields.password')]);

        return $export->download($candidate, $candidate, withNotes: false);
    }

    public function destroy(Request $request, CandidateEraser $eraser): RedirectResponse
    {
        /** @var Candidate $candidate */
        $candidate = $request->user('candidate');

        $request->validateWithBag('delete', [
            'password' => ['required', 'string', 'current_password:candidate'],
            'confirm' => ['accepted'],
        ], ['confirm.accepted' => __('account.data.delete_confirm_required')], ['password' => __('account.fields.password')]);

        Auth::guard('candidate')->logout();
        $eraser->delete($candidate, null);

        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->to(AccountUrls::to('account_deleted'));
    }
}
