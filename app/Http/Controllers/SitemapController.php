<?php

namespace App\Http\Controllers;

use App\Models\JobRole;
use App\Models\Page;
use App\Support\LocalizedUrls;
use App\Support\Navigation;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Sitemaps and robots.txt (Phase 10).
 *
 * - /sitemap.xml: an index of one sitemap per language.
 * - /sitemap-en.xml, /sitemap-de.xml: the public pages that are live (CMS
 *   pages only when published), the legal pages and every listed role, each
 *   with its hreflang alternates (en, de, x-default).
 * - /robots.txt: points crawlers at the sitemap and keeps them out of the
 *   admin and the Talent Network links from emails. Scripts stay crawlable:
 *   Google needs them to render the Livewire pages.
 *
 * Built on request from the database, so a published page or role shows up
 * at once. Never lists noindex pages: thank-you, verification, consent and
 * the admin.
 */
class SitemapController extends Controller
{
    /** Seconds crawlers and proxies may keep a sitemap. */
    private const MAX_AGE = 3600;

    public function index(Request $request): SymfonyResponse
    {
        $index = SitemapIndex::create();

        foreach (LocalizedUrls::locales() as $locale) {
            $index->add(url("sitemap-{$locale}.xml"));
        }

        return $this->cacheable($index->toResponse($request));
    }

    public function locale(Request $request, string $locale): SymfonyResponse
    {
        abort_unless(in_array($locale, LocalizedUrls::locales(), true), 404);

        $sitemap = Sitemap::create();

        foreach ($this->pages() as $key => $updatedAt) {
            $sitemap->add($this->url(
                fn (string $in) => $this->pageUrl($key, $in),
                $locale,
                $updatedAt,
            ));
        }

        JobRole::query()->listed()->orderBy('id')->get()->each(function (JobRole $role) use ($sitemap, $locale) {
            $sitemap->add($this->url(fn (string $in) => $role->publicUrl($in), $locale, $role->updated_at));
        });

        return $this->cacheable($sitemap->toResponse($request));
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /talent/',
            '',
            'Sitemap: '.url('sitemap.xml'),
            '',
        ];

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age='.self::MAX_AGE,
        ]);
    }

    /**
     * Public pages to list, with their last change: CMS pages only when live;
     * the pages with their own views (careers, join, legal) always.
     *
     * @return array<string, Carbon|null>
     */
    private function pages(): array
    {
        $live = Page::query()->live()->pluck('updated_at', 'key');
        $lastRole = JobRole::query()->listed()->max('updated_at');

        $pages = [];

        foreach (Navigation::allPages() as $key) {
            if (in_array($key, Navigation::CMS, true)) {
                if ($live->has($key)) {
                    $pages[$key] = $live[$key] ? Carbon::parse($live[$key]) : null;
                }

                continue;
            }

            $pages[$key] = $key === 'careers' && $lastRole ? Carbon::parse($lastRole) : null;
        }

        return $pages;
    }

    /** A page's URL in a language, e.g. /de/karriere. */
    private function pageUrl(string $key, string $locale): string
    {
        return $key === 'home'
            ? url($locale)
            : url($locale.'/'.trans("routes.{$key}", [], $locale));
    }

    /** @param  callable(string): string  $urlIn  the URL in a given language */
    private function url(callable $urlIn, string $locale, ?Carbon $updatedAt): Url
    {
        $url = Url::create($urlIn($locale));
        $url->lastModificationDate = $updatedAt;

        foreach (LocalizedUrls::locales() as $alternate) {
            $url->addAlternate($urlIn($alternate), $alternate);
        }

        $url->addAlternate($urlIn(config('app.fallback_locale', 'en')), 'x-default');

        return $url;
    }

    private function cacheable(SymfonyResponse $response): SymfonyResponse
    {
        $response->headers->set('Cache-Control', 'public, max-age='.self::MAX_AGE);

        return $response;
    }
}
