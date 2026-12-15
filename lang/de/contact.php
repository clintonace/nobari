<?php

/*
| Kontaktformular (Phase 3). Der Seitentext um das Formular kommt aus dem CMS.
*/

return [

    'form_heading' => 'Schreiben Sie uns',
    'required_note' => 'Alle Felder sind Pflichtfelder.',
    'choose_topic' => 'Thema auswählen',
    'submit' => 'Nachricht senden',
    'sent' => 'Vielen Dank. Ihre Nachricht wurde gesendet, das NOBARI-Team antwortet Ihnen per E-Mail.',
    'whatsapp_link' => 'Per WhatsApp schreiben',
    'address' => 'Adresse',
    'honeypot' => 'Dieses Feld bitte leer lassen',
    'privacy_note' => 'Wir verwenden Ihre Angaben nur, um Ihre Nachricht zu beantworten. Siehe :link.',

    'fields' => [
        'name' => 'Ihr Name',
        'email' => 'E-Mail-Adresse',
        'topic' => 'Thema',
        'message' => 'Nachricht',
    ],

    'topics' => [
        'general' => 'Allgemeine Frage',
        'opportunities' => 'Stellen und Bewerbungen',
        'talent_network' => 'Registrierung im Talent-Netzwerk',
        'german_lessons' => 'Deutschkurse',
        'data_protection' => 'Anfrage zu Daten und Datenschutz',
    ],

    'errors' => [
        'throttled' => 'Zu viele Nachrichten von Ihrer Verbindung. Bitte versuchen Sie es in :minutes Minuten erneut.',
        'turnstile' => 'Wir konnten nicht bestätigen, dass Sie kein Bot sind. Bitte versuchen Sie es erneut.',
    ],

];
