<?php

/*
| Karriere: die Übersicht unter /karriere, die Stellenseiten und die Bezeichnungen,
| die auch der Adminbereich nutzt.
*/

return [

    // Dates such as the application deadline (PHP date format, month names translated).
    'date_format' => 'j. F Y',

    'workstreams' => [
        'data_management' => 'Datenverarbeitung & -management',
        'data_analysis' => 'Datenanalyse',
        'digital_solutions' => 'Digitale Lösungen',
        'ai' => 'Künstliche Intelligenz',
    ],

    'arrangements' => [
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'on_site' => 'Vor Ort',
    ],

    'engagement_types' => [
        'full_time' => 'Vollzeit',
        'part_time' => 'Teilzeit',
        'contract' => 'Freiberuflich',
        'temporary' => 'Befristet',
        'internship' => 'Praktikum',
    ],

    'salary_periods' => [
        'year' => 'Jahr',
        'month' => 'Monat',
        'hour' => 'Stunde',
    ],

    'salary' => [
        'from' => 'ab :amount',
        'up_to' => 'bis zu :amount',
        'per' => ':amount pro :period',
    ],

    'listing' => [
        'label' => 'Offene Stellen',
        'filters' => 'Stellen filtern',
        'search' => 'Suche',
        'search_placeholder' => 'Stelle, Fähigkeit oder Stichwort',
        'workstream' => 'Bereich',
        'arrangement' => 'Arbeitsmodell',
        'location' => 'Standort',
        'type' => 'Anstellungsart',
        'any_workstream' => 'Alle Bereiche',
        'any_arrangement' => 'Alle Arbeitsmodelle',
        'any_location' => 'Alle Standorte',
        'any_type' => 'Alle Anstellungsarten',
        'apply_filters' => 'Stellen anzeigen',
        'clear' => 'Filter zurücksetzen',
        'results' => '{0} Keine Stellen|{1} :count offene Stelle|[2,*] :count offene Stellen',
        'apply_by' => 'Bewerbung bis :date',
        'open_until_filled' => 'Offen bis zur Besetzung',
        'none_heading' => 'Derzeit keine offenen Stellen',
        'none_text' => 'Neue Stellen erscheinen hier, sobald sie freigegeben sind. Treten Sie dem Talent-Netzwerk bei, damit wir Sie kontaktieren können, wenn eine passende Stelle frei wird.',
        'no_match_heading' => 'Keine Stellen passen zu diesen Filtern',
        'no_match_text' => 'Versuchen Sie es mit weniger Filtern oder einem anderen Stichwort. Sie können dem Talent-Netzwerk auch ohne konkrete Stelle beitreten.',
        'join' => 'Dem Talent-Netzwerk beitreten',
    ],

    'role' => [
        'breadcrumb' => 'Brotkrumennavigation',
        'about' => 'Über die Stelle',
        'responsibilities' => 'Ihre Aufgaben',
        'required_skills' => 'Was Sie mitbringen',
        'preferred_skills' => 'Wünschenswert',
        'details' => 'Details zur Stelle',
        'workstream' => 'Bereich',
        'arrangement' => 'Arbeitsmodell',
        'location' => 'Standort',
        'type' => 'Anstellungsart',
        'salary' => 'Gehalt',
        'deadline' => 'Bewerbung bis',
        'apply' => 'Jetzt bewerben',
        'apply_note' => 'Die Bewerbung dauert nur wenige Minuten. Halten Sie Ihren Lebenslauf als PDF- oder Word-Datei bereit.',
        'share' => 'Stelle teilen',
        'share_linkedin' => 'Auf LinkedIn teilen',
        'share_whatsapp' => 'Über WhatsApp teilen',
        'share_x' => 'Auf X teilen',
        'copy_link' => 'Link kopieren',
        'copied' => 'Link kopiert',
        'share_text' => ':title bei NOBARI',
        'closed_label' => 'Geschlossen',
        'closed_heading' => 'Diese Stelle ist geschlossen',
        'closed_text' => 'Für diese Stelle werden keine Bewerbungen mehr angenommen. Sehen Sie sich die offenen Stellen an oder treten Sie dem Talent-Netzwerk bei, damit wir Sie über künftige Möglichkeiten informieren können.',
        'closed_meta' => ':title (geschlossen)',
        'see_open_roles' => 'Offene Stellen ansehen',
        'all_roles' => 'Alle Stellen',
        'preview' => 'Vorschau: Diese Stelle ist nicht veröffentlicht, daher sehen nur Mitarbeitende diese Seite.',
        'preview_edit' => 'Im Adminbereich bearbeiten',
    ],

];
