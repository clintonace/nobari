<?php

namespace App\Http\Responses\Account;

use App\Support\Account\AccountUrls;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;

/**
 * After a candidate logs in (with or without the authenticator-app step):
 * the dashboard page they wanted (such as Quick apply on a role), or their
 * dashboard in the page's language.
 *
 * Only a dashboard page counts as "wanted": the session's intended URL is
 * shared with the staff login, and a candidate must never be sent to /admin.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponse
{
    /** @param  Request  $request */
    public function toResponse($request): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false]);
        }

        $intended = $request->session()->pull('url.intended');

        return redirect()->to(is_string($intended) && self::isAccountUrl($intended) ? $intended : AccountUrls::to('account'));
    }

    public static function isAccountUrl(string $url): bool
    {
        if (! str_starts_with($url, url('/').'/')) {
            return false;
        }

        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');

        foreach (Locales::all() as $locale) {
            $base = '/'.$locale.'/'.trans('routes.account', [], $locale);

            if ($path === $base || str_starts_with($path, $base.'/')) {
                return true;
            }
        }

        return false;
    }
}
