<?php

namespace App\Support;

/**
 * The public pages, in one place.
 *
 * Each key is both the route name and the key in lang/{locale}/routes.php
 * (the translated slug) and lang/{locale}/ui.php (the nav label).
 */
final class Navigation
{
    /** Pages in the main navigation, in display order. */
    public const MAIN = [
        'home',
        'about',
        'what_we_do',
        'why_nobari',
        'careers',
        'faqs',
        'contact',
    ];

    /** Legal pages linked from the footer. */
    public const LEGAL = [
        'imprint',
        'privacy',
        'terms',
    ];

    /**
     * Pages whose content comes from the CMS (App\Models\Page, Phase 3).
     * The others have their own views: careers (Phase 4, a Livewire listing),
     * join (Phase 5) and the legal pages.
     */
    public const CMS = [
        'home',
        'about',
        'what_we_do',
        'why_nobari',
        'faqs',
        'contact',
    ];

    /**
     * Pages that were removed: their address redirects (301) to a section of
     * another page, so old links and search results still land somewhere.
     * German Lessons became a section of the homepage (Phase 11 addition).
     *
     * @var array<string, array{page: string, anchor: string}>
     */
    public const MOVED = [
        'german_lessons' => ['page' => 'home', 'anchor' => 'german-lessons'],
    ];

    /** Pages reached from buttons rather than the nav bar. */
    public const OTHER = [
        'join',
    ];

    /**
     * Every public page that has a translated route.
     *
     * @return list<string>
     */
    public static function translatedPages(): array
    {
        return array_values(array_filter(
            [...self::MAIN, ...self::OTHER, ...self::LEGAL],
            fn (string $page) => $page !== 'home',
        ));
    }

    /**
     * Every public page, home included.
     *
     * @return list<string>
     */
    public static function allPages(): array
    {
        return ['home', ...self::translatedPages()];
    }
}
