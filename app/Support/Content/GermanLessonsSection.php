<?php

namespace App\Support\Content;

/**
 * The homepage's German lessons section (Phase 11 addition): the starting
 * content of the "german_lessons" CMS block, in English and German. Used by
 * the ContentSeeder (new sites) and by the migration that moved the German
 * Lessons page onto the homepage. Editors change it in Admin → Pages → Home.
 */
final class GermanLessonsSection
{
    /** Pictures for the three points (resources/views/components/illustrations). */
    public const ILLUSTRATIONS = ['talk', 'team', 'growth', 'calendar'];

    /** @return array<string, mixed> the block's data for $locale */
    public static function data(string $locale): array
    {
        return $locale === 'de' ? self::german() : self::english();
    }

    /** @return array<string, mixed> */
    private static function english(): array
    {
        return [
            'label' => 'German Lessons & Talent Development',
            'heading' => 'German lessons for working with German-speaking teams',
            'body' => "German lessons are part of NOBARI's support for talent development and workplace integration. They help talents acclimatize to working with German-speaking colleagues and teams, and support communication, collaboration and professional growth.",
            'image' => null,
            'highlights' => [
                ['illustration' => 'talk', 'title' => 'Communication', 'text' => 'Everyday German for meetings, emails and the chat at the coffee machine.'],
                ['illustration' => 'team', 'title' => 'Collaboration', 'text' => 'Feel at home in German-speaking teams, from the very first stand-up.'],
                ['illustration' => 'growth', 'title' => 'Professional growth', 'text' => 'Step by step from A1 upwards, at a pace that fits your work.'],
            ],
            'phrases_heading' => 'Phrases you will use at work',
            'phrases' => [
                ['phrase' => 'Guten Morgen zusammen!', 'meaning' => 'Good morning, everyone! The way to start the day with your team.'],
                ['phrase' => 'Können Sie das bitte wiederholen?', 'meaning' => 'Could you repeat that, please? Always allowed, always polite.'],
                ['phrase' => 'Ich kümmere mich darum.', 'meaning' => 'I will take care of it. Colleagues love hearing this one.'],
                ['phrase' => 'Schönes Wochenende!', 'meaning' => 'Have a nice weekend! Said every Friday afternoon.'],
            ],
            'button_label' => 'Register your interest',
            'button_target' => 'contact:german_lessons',
            'note' => 'Schedules, levels and format will be shared once they are confirmed.',
        ];
    }

    /** @return array<string, mixed> */
    private static function german(): array
    {
        return [
            'label' => 'Deutschkurse & Talententwicklung',
            'heading' => 'Deutsch lernen für die Arbeit in deutschsprachigen Teams',
            'body' => 'Deutschkurse sind Teil der Talententwicklung bei NOBARI und unterstützen die Integration am Arbeitsplatz. Sie helfen Talenten, sich in der Zusammenarbeit mit deutschsprachigen Kolleginnen, Kollegen und Teams zurechtzufinden, und fördern Kommunikation, Zusammenarbeit und berufliche Entwicklung.',
            'image' => null,
            'highlights' => [
                ['illustration' => 'talk', 'title' => 'Kommunikation', 'text' => 'Alltagsdeutsch für Meetings, E-Mails und das Gespräch an der Kaffeemaschine.'],
                ['illustration' => 'team', 'title' => 'Zusammenarbeit', 'text' => 'Ankommen in deutschsprachigen Teams, vom ersten Stand-up an.'],
                ['illustration' => 'growth', 'title' => 'Berufliche Entwicklung', 'text' => 'Schritt für Schritt ab A1, in einem Tempo, das zu Ihrer Arbeit passt.'],
            ],
            'phrases_heading' => 'Sätze für den Arbeitsalltag',
            'phrases' => [
                ['phrase' => 'Guten Morgen zusammen!', 'meaning' => 'Auf Englisch: Good morning, everyone! So beginnt der Tag im Team.'],
                ['phrase' => 'Können Sie das bitte wiederholen?', 'meaning' => 'Auf Englisch: Could you repeat that, please? Immer erlaubt, immer höflich.'],
                ['phrase' => 'Ich kümmere mich darum.', 'meaning' => 'Auf Englisch: I will take care of it. Das hören Kolleginnen und Kollegen gern.'],
                ['phrase' => 'Schönes Wochenende!', 'meaning' => 'Auf Englisch: Have a nice weekend! Jeden Freitagnachmittag zu hören.'],
            ],
            'button_label' => 'Interesse anmelden',
            'button_target' => 'contact:german_lessons',
            'note' => 'Termine, Niveaus und Format teilen wir mit, sobald sie feststehen.',
        ];
    }
}
