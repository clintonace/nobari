<?php

namespace App\Support\Account;

/**
 * URLs of the candidate dashboard pages (Phase 11) in a language, built from
 * lang/{locale}/routes.php, so they also work in emails, queued jobs and
 * responses outside the /en and /de route group:
 * AccountUrls::to('account_apply', ['slug' => 'data-analyst'], 'de')
 * === https://…/de/konto/bewerben/data-analyst
 */
final class AccountUrls
{
    /** @param  array<string, string|int>  $parameters */
    public static function to(string $key, array $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = (string) trans("routes.{$key}", [], $locale);

        foreach ($parameters as $name => $value) {
            $path = str_replace('{'.$name.'}', rawurlencode((string) $value), $path);
        }

        return url($locale.'/'.$path);
    }
}
