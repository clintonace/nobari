<?php

/*
| Platzhaltertexte der Seiten (Phase 1). Überschriften und Einleitungen folgen
| dem NOBARI-Anforderungsdokument. Ab Phase 3 kommen die Inhalte aus dem CMS.
|
| meta_title: höchstens 60 Zeichen inklusive " | NOBARI Pro Services"
| meta_description: höchstens 155 Zeichen
*/

return [

    'careers' => [
        'meta_title' => 'Karriere & Stellenangebote',
        'meta_description' => 'Aktuelle, freigegebene Stellen bei NOBARI in den Bereichen Daten, digitale Lösungen und KI. Finden Sie eine Stelle und bewerben Sie sich online.',
        'heading' => 'Karriere & Stellenangebote',
        'lead' => 'Aktuelle, freigegebene Stellen bei NOBARI. Neue Stellen erscheinen hier, sobald sie veröffentlicht sind.',
    ],

    'join' => [
        'meta_title' => 'Dem NOBARI Talent-Netzwerk beitreten',
        'meta_description' => 'Senden Sie Profil und Lebenslauf an das NOBARI Talent-Netzwerk und werden Sie für passende Stellen berücksichtigt, auch ohne konkrete Ausschreibung.',
        'heading' => 'Dem NOBARI Talent-Netzwerk beitreten',
        'lead' => 'Reichen Sie ein allgemeines Profil ein, auch wenn Sie sich nicht auf eine bestimmte Stelle bewerben.',
    ],

    'join_thanks' => [
        'meta_title' => 'Vielen Dank: Bitte prüfen Sie Ihre E-Mails',
        'meta_description' => 'Ihre Angaben sind bei NOBARI Pro Services eingegangen. Bestätigen Sie Ihre E-Mail-Adresse, um Ihr Profil zu aktivieren.',
        'heading' => 'Vielen Dank: Bitte prüfen Sie Ihre E-Mails',
    ],

    'join_confirmed' => [
        'meta_title' => 'E-Mail-Bestätigung',
        'meta_description' => 'Bestätigung Ihrer E-Mail-Adresse für das NOBARI Talent-Netzwerk.',
        'heading' => 'E-Mail-Bestätigung',
    ],

    'consent_renew' => [
        'meta_title' => 'Profil behalten',
        'meta_description' => 'Behalten Sie Ihr Profil im NOBARI Talent-Netzwerk.',
        'heading' => 'Profil behalten',
    ],

    'imprint' => [
        'meta_title' => 'Impressum',
        'meta_description' => 'Rechtliche Angaben zur NOBARI Pro Services Ltd., dem für diese Website verantwortlichen Unternehmen.',
        'heading' => 'Impressum',
        'lead' => 'Rechtliche Angaben zur NOBARI Pro Services Ltd.',
    ],

    'privacy' => [
        'meta_title' => 'Datenschutzerklärung',
        'meta_description' => 'Wie die NOBARI Pro Services Ltd. personenbezogene Daten erhebt, nutzt und schützt, einschließlich Bewerberdaten und Lebensläufen.',
        'heading' => 'Datenschutzerklärung',
        'lead' => 'Wie NOBARI personenbezogene Daten erhebt, nutzt und schützt.',
    ],

    'terms' => [
        'meta_title' => 'Nutzungsbedingungen',
        'meta_description' => 'Die Bedingungen, die für die Nutzung der Website der NOBARI Pro Services Ltd. gelten.',
        'heading' => 'Nutzungsbedingungen',
        'lead' => 'Die Bedingungen, die für die Nutzung dieser Website gelten.',
    ],

    // Deutschkurse auf der Startseite (Phase 11, blocks/german_lessons).
    // Der Chat ist in beiden Sprachen Deutsch; "gloss" ist die Übersetzung auf Wunsch.
    'german_lessons' => [
        'chat' => [
            'channel' => '#team-berlin',
            'caption' => 'Ein Teamchat auf Deutsch: Eine Kollegin und ein neues Teammitglied verabreden ein kurzes Stand-up.',
            'colleague' => 'Kollegin',
            'colleague_initials' => 'LM',
            'you' => 'Sie',
            'you_initials' => 'DU',
            'show_english' => 'Auf Englisch zeigen',
            'hide_english' => 'Englisch ausblenden',
            'level_label' => 'Ihr Deutsch',
            'messages' => [
                ['from' => 'colleague', 'de' => 'Guten Morgen! Kurzes Stand-up um 10?', 'gloss' => 'Good morning! Quick stand-up at 10?'],
                ['from' => 'you', 'de' => 'Guten Morgen! Ja, ich bin dabei.', 'gloss' => 'Good morning! Yes, count me in.'],
                ['from' => 'colleague', 'de' => 'Super, bis gleich!', 'gloss' => 'Great, see you soon!'],
            ],
        ],
        'flip_hint' => 'Tippen Sie auf eine Karte, um die Bedeutung zu sehen.',
        'flip' => 'Was heißt das?',
    ],

];
