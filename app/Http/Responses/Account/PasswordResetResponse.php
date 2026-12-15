<?php

namespace App\Http\Responses\Account;

use App\Support\Account\AccountUrls;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordResetResponse as PasswordResetResponseContract;

/** The password is set: on to the login page, with a message in the page's language. */
class PasswordResetResponse implements PasswordResetResponseContract
{
    public function __construct(protected string $status = '') {}

    /** @param  Request  $request */
    public function toResponse($request): RedirectResponse|JsonResponse
    {
        $message = __('account.reset.done');

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message])
            : redirect()->to(AccountUrls::to('account_login'))->with('status', $message);
    }
}
