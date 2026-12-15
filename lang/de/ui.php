<?php

/*
| Oberflächentexte für alle öffentlichen Seiten: Header, Navigation, Footer,
| Sprach- und Farbschema-Umschalter.
*/

return [

    'brand' => [
        'name' => 'NOBARI',
        'descriptor' => 'Pro Services',
        'legal_name' => 'NOBARI Pro Services Ltd.',
        'home_link' => 'NOBARI Pro Services, Startseite',
    ],

    'skip_link' => 'Zum Hauptinhalt springen',

    'nav' => [
        'label' => 'Hauptnavigation',
        'home' => 'Startseite',
        'about' => 'Über uns',
        'what_we_do' => 'Leistungen',
        'why_nobari' => 'Warum NOBARI',
        'careers' => 'Karriere',
        'faqs' => 'FAQ',
        'contact' => 'Kontakt',
        'join' => 'Dem Talent-Netzwerk beitreten',
    ],

    'menu' => [
        'toggle' => 'Menü',
        'label' => 'Mobile Navigation',
    ],

    'language' => [
        'label' => 'Sprache',
        // Steht am Link zu dieser Sprache, in dieser Sprache.
        'switch' => 'Auf Deutsch lesen',
    ],

    // Erscheint auf einer anderssprachigen Seite als Vorschlag für Deutsch. In dieser Sprache.
    'language_suggestion' => [
        'label' => 'Sprachvorschlag',
        'message' => 'Diese Seite gibt es auch auf Deutsch.',
        'action' => 'Auf Deutsch ansehen',
        'dismiss' => 'Nein, danke',
    ],

    'theme' => [
        'toggle' => 'Dunkler Modus',
    ],

    'cta' => [
        'join' => 'Dem Talent-Netzwerk beitreten',
        'join_short' => 'Beitreten',
        'explore' => 'Stellen entdecken',
    ],

    'legal' => [
        'imprint' => 'Impressum',
        'privacy' => 'Datenschutz',
        'terms' => 'Nutzungsbedingungen',
    ],

    'footer' => [
        'tagline' => 'Von Menschen gemacht. Für morgen gebaut.',
        'contact_heading' => 'Kontakt',
        'email' => 'E-Mail',
        'phone' => 'Telefon',
        'whatsapp' => 'WhatsApp',
        'social_label' => 'NOBARI in sozialen Netzwerken',
        'cta_label' => 'Arbeiten mit NOBARI',
        'cta_title' => 'Finden Sie Ihre nächste Rolle in Daten und digitaler Arbeit.',
        'company_heading' => 'Unternehmen',
        'opportunities_heading' => 'Karriere',
        'legal_heading' => 'Rechtliches',
        'copyright' => '© :year NOBARI Pro Services Ltd. Alle Rechte vorbehalten.',
        // Phase 11: das langsam laufende Band unter „Arbeiten mit NOBARI“.
        'ticker' => [
            'Datenverarbeitung',
            'Datenanalyse',
            'Digitale Lösungen',
            'KI-gestützte Prozesse',
            'Talent-Netzwerk',
            'Afrika ↔ Deutschland',
            'Deutschkurse',
        ],
    ],

    // Phase 11: der Anfang der Unterseiten (blocks/page_header).
    'page' => [
        'on_this_page' => 'Auf dieser Seite',
    ],

    // Phase 11: neben der vollständigen Fragenliste auf der FAQ-Seite (blocks/faqs).
    'faqs' => [
        'count' => '{1} beantwortete Frage|[2,*] beantwortete Fragen',
        'ask' => 'Keine passende Antwort gefunden?',
        'ask_link' => 'Fragen Sie das NOBARI-Team',
    ],

    // Phase 11: das abschließende Kontakt-Panel (blocks/cta).
    'closing' => [
        'label' => 'Nächster Schritt',
        'direct' => 'Oder direkt Kontakt aufnehmen',
        'faqs_hint' => 'Antworten auf die häufigsten Fragen',
    ],

    'placeholder' => [
        'title' => 'Inhalt in Arbeit',
        'body' => 'Der vollständige Inhalt dieser Seite wird im NOBARI-Adminbereich gepflegt.',
    ],

    'preview' => [
        'label' => 'Vorschau',
        'text' => 'Diese Seite ist nicht veröffentlicht. Nur angemeldete Mitarbeitende sehen sie.',
        'edit' => 'Im Admin bearbeiten',
    ],

    // Fotos von Menschen (Phase 11): schwebende Hinweise und das Foto neben der Anmeldung.
    'people' => [
        'chips' => [
            'network' => 'Talent-Netzwerk',
            'bridge' => 'Afrika ↔ Deutschland',
            'fields' => 'Daten · KI · Digital',
        ],
        'tagline' => 'Wachsen Sie mit uns. Gestalten Sie, was kommt.',
        'auth_label' => 'NOBARI-Talente',
    ],

];
