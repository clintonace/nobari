<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Page;
use App\Settings\SiteSettings;
use App\Support\OrganizationSchema;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public CMS pages. The route name is the page key (home, about, ...).
 *
 * Drafts and pages scheduled for later are 404 for visitors; staff who may
 * view pages see them with a preview banner (never cached, never indexed).
 */
class PageController extends Controller
{
    public function __invoke(Request $request, string $page): Response
    {
        $record = Page::query()->with('shareImage.media')->where('key', $page)->first();

        abort_if($record === null, 404);

        $preview = ! $record->isLive();

        if ($preview) {
            abort_unless($request->user()?->can('view', $record), 404);
        }

        $response = response()->view('pages.cms', [
            'page' => $record,
            'preview' => $preview,
            'schema' => $this->schema($record),
        ]);

        if ($preview || $record->hasBlock('contact')) {
            $response->header('Cache-Control', 'no-store, private');
        }

        if ($preview) {
            $response->header('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }

    /**
     * JSON-LD: Organization on the homepage (App\Support\OrganizationSchema,
     * Phase 10), FAQPage on the page that lists every FAQ.
     *
     * @return array<int|string, mixed>|null
     */
    private function schema(Page $page): ?array
    {
        $schema = [];

        if ($page->key === 'home') {
            $schema[] = OrganizationSchema::make(app(SiteSettings::class), app()->getLocale(), $page->meta_description);
        }

        $listsAllFaqs = collect($page->blocks())
            ->contains(fn (array $block) => $block['type'] === 'faqs' && (int) ($block['data']['limit'] ?? 0) === 0);

        if ($listsAllFaqs) {
            $faqs = Faq::query()->forDisplay()->get();

            if ($faqs->isNotEmpty()) {
                $schema[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqs->map(fn (Faq $faq) => [
                        '@type' => 'Question',
                        'name' => $faq->question,
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq->answer],
                    ])->all(),
                ];
            }
        }

        return match (count($schema)) {
            0 => null,
            1 => $schema[0],
            default => $schema,
        };
    }
}
