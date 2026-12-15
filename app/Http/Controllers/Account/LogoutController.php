<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\Account\AccountUrls;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Logs the candidate out (Phase 11). Only the "candidate" guard: a staff
 * member logged in to /admin in the same browser stays logged in there.
 */
class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        Auth::guard('candidate')->logout();

        $request->session()->regenerate(true);
        $request->session()->regenerateToken();

        return redirect()->to(AccountUrls::to('account_login'))->with('status', __('account.logout.done'));
    }
}
