<?php

/*
| Talent-Netzwerk: das dreistufige Registrierungsformular, seine Seiten und Bezeichnungen.
| Einwilligungstexte: Wenn Sie consent.* hier ändern, ändern Sie auch die Version in
| config/talent.php (jede Einwilligung speichert die Version, der zugestimmt wurde).
*/

return [

    'steps' => [
        'about' => 'Über Sie',
        'experience' => 'Erfahrung & Fähigkeiten',
        'submit' => 'Lebenslauf, Einwilligung & Absenden',
        'education' => 'Ausbildung',
        'work' => 'Berufserfahrung',
    ],
    'step_counter' => 'Schritt :current / :total',
    'progress_label' => 'Fortschritt',
    'draft_note' => 'Ihre Angaben bleiben bis zum Absenden auf diesem Gerät gespeichert.',

    'fields' => [
        'role' => 'Stelle, auf die Sie sich bewerben',
        'name' => 'Vollständiger Name',
        'email' => 'E-Mail-Adresse',
        'phoneCountry' => 'Ländervorwahl',
        'phone' => 'Telefonnummer',
        'country' => 'Land, in dem Sie leben',
        'city' => 'Stadt',
        'preferredLocale' => 'Sprache unserer E-Mails',
        'discipline' => 'Hauptbereich',
        'jobTitle' => 'Aktuelle oder letzte Berufsbezeichnung',
        'experience' => 'Berufserfahrung',
        'skills' => 'Fähigkeiten',
        'skill' => 'Fähigkeit',
        'preferredRole' => 'Gesuchte Position',
        'arrangement' => 'Bevorzugtes Arbeitsmodell',
        'availability' => 'Verfügbar ab',
        'linkedin' => 'LinkedIn-Profil',
        'portfolio' => 'Portfolio oder Website',
        'statement' => 'Möchten Sie uns noch etwas mitteilen?',
        'cv' => 'Ihr Lebenslauf',
        'consentApplication' => 'Einwilligung zur Prüfung Ihrer Bewerbung',
        'consentTalentPool' => 'Einwilligung zur Aufnahme ins Talent-Netzwerk',
    ],

    'optional' => 'optional',
    'choose' => 'Bitte wählen',
    'no_role' => 'Keine bestimmte Stelle: dem Talent-Netzwerk beitreten',
    'applying_for' => 'Sie bewerben sich auf: :role',
    'phone_placeholder' => '151 23456789',
    'phone_help' => 'Wählen Sie die Ländervorwahl und geben Sie dann Ihre Nummer ein. Sie können sie auch mit + und Ländervorwahl eingeben.',
    'preferred_role_placeholder' => 'Zum Beispiel: Datenanalyst',
    'skills_help' => 'Tippen Sie, um Vorschläge zu sehen. Mit Enter fügen Sie eine Fähigkeit hinzu. Bis zu :max Fähigkeiten.',
    'skills_placeholder' => 'Zum Beispiel: SQL, Power BI, Python',
    'skills_chosen' => 'Ihre Fähigkeiten',
    'skills_suggestions' => 'Vorgeschlagene Fähigkeiten',
    'add_skill' => 'Fähigkeit hinzufügen',
    'remove_skill' => ':skill entfernen',
    'statement_placeholder' => 'Ihre Motivation, Kündigungsfrist, Aufenthaltsstatus oder alles, was uns weiterhilft.',

    'cv_drop' => 'Lebenslauf auswählen oder hier ablegen',
    'cv_replace' => 'eine andere Datei wählen, um ihn zu ersetzen',
    'cv_help' => 'Nur PDF, max. :size MB. Vertraulich gespeichert, nie öffentlich.',
    'cv_uploading' => 'Ihr Lebenslauf wird hochgeladen',

    // Automatisches Ausfüllen aus dem Lebenslauf (Phase 7), oben in Schritt 1.
    'autofill' => [
        'title' => 'Laden Sie Ihren Lebenslauf hoch, um dieses Formular automatisch auszufüllen, oder füllen Sie es selbst aus.',
        'help' => 'Nur PDF, max. :size MB. Ihr Lebenslauf wird automatisch gelesen und nur gespeichert, wenn Sie das Formular absenden.',
        'uploading' => 'Ihr Lebenslauf wird hochgeladen',
        'progress_label' => 'Ihr Lebenslauf wird gelesen',
        'stages' => [
            'queued' => 'Ihr Lebenslauf wird gleich gelesen…',
            'reading' => 'Ihr Lebenslauf wird gelesen…',
            'analysing' => 'Das Formular wird aus Ihrem Lebenslauf ausgefüllt…',
        ],
        'wait' => 'Das dauert bis zu :seconds Sekunden. Sie können das Formular in der Zwischenzeit weiter ausfüllen.',
        'still_reading' => 'Ihr Lebenslauf wird noch gelesen. Leere Felder werden ausgefüllt, sobald wir fertig sind.',
        'done' => '{0} Wir haben keine Angaben zum Ausfüllen gefunden. Bitte füllen Sie das Formular selbst aus.|{1} Wir haben 1 Feld aus Ihrem Lebenslauf ausgefüllt. Bitte prüfen Sie es.|[2,*] Wir haben :count Felder aus Ihrem Lebenslauf ausgefüllt. Bitte prüfen Sie sie.',
        'partial' => 'Wir haben Ihre Kontaktdaten gelesen, aber nicht den Rest Ihres Lebenslaufs. Bitte füllen Sie die übrigen Felder selbst aus.',
        'failures' => [
            'no_text' => 'Ihr Lebenslauf scheint ein eingescanntes Bild zu sein, daher konnten wir ihn nicht lesen. Bitte füllen Sie das Formular selbst aus.',
            'unreadable' => 'Wir konnten Ihren Lebenslauf nicht öffnen. Bitte füllen Sie das Formular selbst aus.',
            'timeout' => 'Das Lesen Ihres Lebenslaufs dauert länger als üblich. Bitte füllen Sie das Formular selbst aus.',
            'busy' => 'Das automatische Lesen ist für einige Minuten pausiert. Bitte füllen Sie das Formular selbst aus.',
            'failed' => 'Das automatische Lesen ist gerade nicht verfügbar. Bitte füllen Sie das Formular selbst aus.',
        ],
        'missing' => 'In diesem Schritt noch auszufüllen: :fields.',
        'kept' => 'Ihr Lebenslauf (:name) ist Ihrer Bewerbung beigefügt. Sie müssen ihn nicht noch einmal hochladen.',
        'replace' => 'Anderen Lebenslauf verwenden',
        'remove' => 'Lebenslauf entfernen',
        'from_start' => 'zu Beginn des Formulars hochgeladen · eine andere Datei wählen, um ihn zu ersetzen',
    ],

    // Wie das Formular ausgefüllt wird (Phase 9), oben in Schritt 1.
    'fill' => [
        'legend' => 'Wie möchten Sie das Formular ausfüllen?',
        'methods' => [
            'ai' => [
                'title' => 'Mit KI ausfüllen',
                'help' => 'Laden Sie Ihren Lebenslauf hoch, und wir füllen das Formular für Sie aus. Sie prüfen die Angaben.',
            ],
            'scanner' => [
                'title' => 'Lebenslauf scannen und kopieren',
                'help' => 'Sehen Sie Ihren Lebenslauf neben dem Formular und kopieren Sie Teile daraus in die Felder.',
            ],
            'manual' => [
                'title' => 'Selbst ausfüllen',
                'help' => 'Sie tippen Ihre Angaben selbst ein. Ihren Lebenslauf fügen Sie am Ende hinzu.',
            ],
        ],
        'switch_note' => 'Sie können jederzeit wechseln. Ihre Angaben bleiben erhalten.',
    ],

    // CV-Scanner und Kopierbereich (Phase 9).
    'scanner' => [
        'title' => 'Laden Sie Ihren Lebenslauf hoch, um ihn neben dem Formular zu sehen und daraus zu kopieren.',
        'help' => 'Nur PDF, max. :size MB. Ihr Lebenslauf wird nur gespeichert, wenn Sie das Formular absenden.',
        'scanning' => 'Ihr Lebenslauf wird gescannt…',
        'scanning_wait' => 'Das dauert meist nur ein paar Sekunden. Ein eingescannter Papier-Lebenslauf dauert etwas länger.',
        'ready' => 'Ihr Lebenslauf ist bereit. Kopieren Sie daraus in das Formular.',
        'failures' => [
            'password_protected' => 'Ihr Lebenslauf ist mit einem Passwort geschützt, daher können wir ihn nicht anzeigen. Speichern Sie ihn ohne Passwort und laden Sie ihn erneut hoch, oder wählen Sie eine andere Art, das Formular auszufüllen.',
            'unreadable' => 'Wir konnten Ihren Lebenslauf nicht öffnen, um ihn anzuzeigen.',
            'timeout' => 'Das Scannen Ihres Lebenslaufs dauert länger als üblich.',
            'busy' => 'Das Scannen ist für ein paar Minuten pausiert.',
            'failed' => 'Das Scannen ist gerade nicht verfügbar.',
        ],
        'failure_help' => 'Ihr Lebenslauf bleibt Ihrer Bewerbung beigefügt. Sie können es erneut versuchen, mit KI ausfüllen oder das Formular selbst ausfüllen.',
        'try_again' => 'Erneut versuchen',
        'panel_title' => 'Ihr Lebenslauf',
        'view_cv' => 'Lebenslauf ansehen',
        'close' => 'Schließen',
        'views' => 'Lebenslauf anzeigen als',
        'page_view' => 'Seitenansicht',
        'text_view' => 'Textansicht',
        'hint' => 'Klicken Sie in ein Feld des Formulars und dann auf einen Teil Ihres Lebenslaufs, um es auszufüllen. Ist kein Feld ausgewählt, kopiert ein Klick den Teil.',
        'target' => 'Wird ausgefüllt: :field',
        'ocr_note' => 'Ihr Lebenslauf ist ein eingescanntes Bild, daher wurde sein Text automatisch erkannt. Bitte prüfen Sie, was Sie kopieren.',
        'detected' => 'In Ihrem Lebenslauf gefunden',
        'use' => [
            'email' => ':value als E-Mail-Adresse verwenden',
            'phone' => ':value als Telefonnummer verwenden',
            'linkedin' => ':value als LinkedIn-Profil verwenden',
        ],
        'copy' => 'Kopieren',
        'copy_label' => 'Kopieren: :text',
        'copy_section' => 'Abschnitt kopieren',
        'copy_section_label' => 'Den Abschnitt :section kopieren',
        'copied' => 'Kopiert',
        'filled' => 'Ausgefüllt: :field',
        'page_alt' => 'Seite :number von :total Ihres Lebenslaufs',
        'no_section' => 'Kopf Ihres Lebenslaufs',
        'empty' => 'Wir haben keinen Text in Ihrem Lebenslauf gefunden, aber Sie können ihn sich hier ansehen.',
    ],

    'consent' => [
        'legend' => 'Ihre Einwilligung',
        'application' => 'Ich willige ein, dass die NOBARI Pro Services Ltd. meine Angaben und meinen Lebenslauf verarbeitet, um meine Bewerbung auf :role zu prüfen. Meine Daten werden :months Monate nach Abschluss des Verfahrens gelöscht. Siehe :privacy.',
        'talent_pool' => 'Mein Profil für :months Monate im NOBARI Talent-Netzwerk speichern und mich zu passenden Stellen kontaktieren. Ich kann dies jederzeit widerrufen. Siehe :privacy.',
    ],

    'back' => 'Zurück',
    // Phase 11 addition: steps 1-3 register; two ways to submit on step 3.
    'register_note' => 'Für die Registrierung sind nur die Schritte 1 bis 3 nötig. Die Schritte 4 und 5 (Ausbildung und Berufserfahrung) sind freiwillig: Füllen Sie sie jetzt aus oder später in Ihrem Konto.',
    'submit_continue' => 'Absenden und weiter',
    'submit_later' => 'Absenden und später ergänzen',
    'submit_choice' => 'Beide Schaltflächen registrieren Sie. Fahren Sie fort, um Ausbildung und Berufserfahrung jetzt anzugeben, oder schließen Sie ab und ergänzen Sie sie später in Ihrem Konto.',
    'continue' => 'Weiter',
    'submit' => 'Absenden',
    'working' => 'Einen Moment …',

    'errors' => [
        'cv_required' => 'Bitte wählen Sie Ihren Lebenslauf aus.',
        'cv_type' => 'Bitte laden Sie Ihren Lebenslauf als PDF-Datei hoch (nur PDF, max. :size MB).',
        'cv_size' => 'Ihr Lebenslauf ist zu groß: nur PDF, max. :size MB.',
        'cv_virus' => 'Wir konnten diese Datei nicht annehmen: Unsere Virenprüfung hat darin etwas Schädliches gefunden. Bitte laden Sie eine saubere Kopie Ihres Lebenslaufs hoch.',
        'cv_unchecked' => 'Wir können Dateien gerade nicht auf Viren prüfen. Bitte versuchen Sie es in ein paar Minuten noch einmal.',
        'phone' => 'Bitte geben Sie eine gültige Telefonnummer für das gewählte Land ein.',
        'country' => 'Bitte wählen Sie ein Land aus der Liste.',
        'linkedin' => 'Bitte geben Sie einen Link zu linkedin.com ein.',
        'skills_max' => 'Sie können bis zu :max Fähigkeiten hinzufügen.',
        'throttled' => 'Zu viele Anfragen von Ihrer Verbindung. Bitte versuchen Sie es in :minutes Minuten erneut.',
        'turnstile' => 'Wir konnten nicht bestätigen, dass Sie ein Mensch sind. Bitte versuchen Sie es erneut.',
    ],

    'next' => [
        'heading' => 'So geht es weiter',
        'confirm' => 'Bestätigen Sie Ihre E-Mail-Adresse über den Link, den wir Ihnen senden.',
        'review' => 'Unser Team prüft Ihr Profil und Ihren Lebenslauf.',
        'contact' => 'Wir melden uns, wenn eine Stelle zu Ihren Fähigkeiten passt.',
    ],

    // Ausbildung und Berufserfahrung (Phase 11, Ergänzung): optionale Schritte 4
    // und 5 nach dem Absenden und die Seite „Ausbildung & Erfahrung“ im Konto.
    'background' => [
        'scan_pending' => 'Ihr Lebenslauf wird zum Kopieren vorbereitet. Er erscheint gleich neben dem Formular.',
        'registered_title' => 'Sie sind registriert. Bitte bestätigen Sie Ihre Adresse über den Link in unserer E-Mail.',
        'registered_text' => 'Möchten Sie Recruitern mehr erzählen? Ergänzen Sie unten Ihre Abschlüsse und Ihre Berufserfahrung. Beide Schritte sind optional und lassen sich später in Ihrem Konto ändern.',
        'optional_note' => 'Optional: so viel oder so wenig, wie Sie möchten.',
        'skip' => 'Schritt überspringen',
        'skip_finish' => 'Überspringen und abschließen',
        'save_continue' => 'Speichern und weiter',
        'finish' => 'Speichern und abschließen',
        'remove' => 'Entfernen',
        'present' => 'heute',
        'max' => 'Sie können bis zu :max Einträge hinzufügen.',
        'educations' => [
            'title' => 'Ausbildung',
            'intro' => 'Ihre Abschlüsse, Diplome und weiteren Qualifikationen, die neuesten zuerst.',
            'item' => 'Abschluss :number',
            'add' => 'Abschluss hinzufügen',
            'empty' => 'Keine Abschlüsse eingetragen.',
        ],
        'experiences' => [
            'title' => 'Berufserfahrung',
            'intro' => 'Ihre bisherigen Stellen, die neuesten zuerst.',
            'item' => 'Stelle :number',
            'add' => 'Stelle hinzufügen',
            'empty' => 'Keine Berufserfahrung eingetragen.',
        ],
        'fields' => [
            'qualification' => 'Abschluss',
            'field' => 'Fachrichtung',
            'institution' => 'Schule oder Hochschule',
            'country' => 'Land',
            'startYear' => 'Beginn (Jahr)',
            'endYear' => 'Abschlussjahr (oder voraussichtlich)',
            'jobTitle' => 'Berufsbezeichnung',
            'employer' => 'Arbeitgeber',
            'location' => 'Ort',
            'start' => 'Beginn',
            'end' => 'Ende',
            'current' => 'Ich arbeite derzeit hier',
            'description' => 'Ihre Aufgaben',
        ],
        'placeholders' => [
            'qualification' => 'Zum Beispiel: B.Sc., Master, IHK-Zertifikat',
            'field' => 'Zum Beispiel: Informatik',
            'institution' => 'Zum Beispiel: TU Berlin',
            'location' => 'Stadt, Land',
            'description' => 'Ihre wichtigsten Aufgaben und Ergebnisse in wenigen Zeilen.',
        ],
        'errors' => [
            'end_before_start' => 'Das Ende kann nicht vor dem Beginn liegen.',
            'end_required' => 'Bitte geben Sie an, wann diese Stelle endete, oder kreuzen Sie „Ich arbeite derzeit hier“ an.',
            'future' => 'Dieses Datum darf nicht in der Zukunft liegen.',
        ],
    ],

    'thanks' => [
        'sent' => 'Wir haben Ihnen eine E-Mail mit einem Bestätigungslink gesendet. Öffnen Sie ihn innerhalb von :days Tagen, um Ihre Adresse zu bestätigen: Erst dann ist Ihr Profil aktiv.',
        'missing' => 'Nach ein paar Minuten keine E-Mail? Sehen Sie im Spam-Ordner nach oder füllen Sie das Formular erneut aus, um einen neuen Link zu erhalten.',
        'missing_resend' => 'Nach ein paar Minuten keine E-Mail? Sehen Sie im Spam-Ordner nach oder senden Sie sie erneut.',
        'resend' => 'E-Mail erneut senden',
        'resend_sent' => 'Erledigt. Falls Ihre Adresse noch bestätigt werden muss, ist eine neue E-Mail unterwegs. Das kann ein paar Minuten dauern.',
        'resend_wait' => '{1} Sie können es in :seconds Sekunde erneut versuchen.|[2,*] Sie können es in :seconds Sekunden erneut versuchen.',
        'resend_limit' => '{1} Sie haben die E-Mail mehrmals angefordert. Versuchen Sie es in :minutes Minute erneut.|[2,*] Sie haben die E-Mail mehrmals angefordert. Versuchen Sie es in :minutes Minuten erneut.',
        'later' => 'Ausbildung und Berufserfahrung können Sie jederzeit in Ihrem Konto ergänzen oder ändern.',
        'roles' => 'Offene Stellen ansehen',
        'home' => 'Zur Startseite',
    ],

    'confirmed' => [
        'activated' => [
            'heading' => 'Ihre E-Mail-Adresse ist bestätigt',
            'text' => 'Vielen Dank. Ihr Profil ist jetzt aktiv und unser Team kann es prüfen. Wir melden uns, wenn eine Stelle zu Ihren Fähigkeiten passt.',
        ],
        'updated' => [
            'heading' => 'Ihr Profil wurde aktualisiert',
            'text' => 'Vielen Dank. Wir haben Ihre neuen Angaben in Ihr bestehendes Profil übernommen.',
        ],
        'already' => [
            'heading' => 'Bereits bestätigt',
            'text' => 'Diese E-Mail-Adresse wurde bereits bestätigt. Sie müssen nichts weiter tun.',
        ],
        'invalid' => [
            'heading' => 'Dieser Link ist nicht gültig',
            'text' => 'Der Link ist abgelaufen (Links gelten :days Tage) oder unvollständig. Füllen Sie das Formular mit derselben E-Mail-Adresse erneut aus und wir senden Ihnen einen neuen Link: Ihre Angaben werden dabei nicht doppelt gespeichert.',
        ],
        'form' => 'Zum Formular',
    ],

    'disciplines' => [
        'data_management' => 'Datenverarbeitung & -management',
        'data_analysis' => 'Datenanalyse',
        'digital_solutions' => 'Digitale Lösungen',
        'ai' => 'Künstliche Intelligenz',
        'other' => 'Etwas anderes',
    ],

    'experience_levels' => [
        'student' => 'Studium oder Ausbildung',
        'entry' => 'Weniger als 1 Jahr',
        'junior' => '1–3 Jahre',
        'mid' => '3–5 Jahre',
        'senior' => '5–10 Jahre',
        'lead' => 'Mehr als 10 Jahre',
    ],

    'availability_options' => [
        'immediately' => 'Sofort',
        'two_weeks' => 'Innerhalb von 2 Wochen',
        'one_month' => 'Innerhalb von 1 Monat',
        'three_months' => 'Innerhalb von 3 Monaten',
        'later' => 'In mehr als 3 Monaten',
    ],

    'work_preferences' => [
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'on_site' => 'Vor Ort',
        'any' => 'Alles möglich',
    ],

    // Seite „Profil behalten“, aus der Erinnerungs-E-Mail zur Einwilligung (Phase 8).
    'renew' => [
        'ready' => [
            'heading' => 'Ihr Profil im NOBARI Talent-Netzwerk behalten',
            'text' => 'Ihre Einwilligung, dass wir Ihr Profil speichern, endet am :date. Danach entfernen wir Ihre persönlichen Angaben und Ihren Lebenslauf.',
            'consent' => 'Mit dem Klick auf die Schaltfläche stimmen Sie zu, dass wir Ihr Profil weitere :months Monate speichern und Sie zu passenden Möglichkeiten kontaktieren. Sie können dies jederzeit widerrufen. Siehe unsere',
        ],
        'renewed' => [
            'heading' => 'Vielen Dank, Ihr Profil bleibt bei uns',
            'text' => 'Wir behalten Ihr Profil bis zum :date. Sie müssen nichts weiter tun.',
        ],
        'invalid' => [
            'heading' => 'Dieser Link ist nicht gültig',
            'text' => 'Der Link ist abgelaufen, wurde bereits verwendet oder ist unvollständig. Wenn Sie im Talent-Netzwerk bleiben möchten, füllen Sie unser Formular erneut aus oder schreiben Sie uns.',
        ],
        'button' => 'Profil :months Monate behalten',
        'not_now' => 'Jetzt nicht',
        'privacy' => 'Datenschutzerklärung',
    ],

    'candidate_status' => [
        'pending' => 'E-Mail noch nicht bestätigt',
        'active' => 'Aktiv',
        'anonymised' => 'Anonymisiert',
    ],

    'application_status' => [
        'new' => 'Neu',
        'received' => 'Eingegangen',
        'under_review' => 'In Prüfung',
        'shortlisted' => 'In der engeren Wahl',
        'assessment' => 'Eignungstest',
        'interview' => 'Vorstellungsgespräch',
        'selected' => 'Ausgewählt',
        'not_selected' => 'Nicht ausgewählt',
        'talent_pool' => 'Talent-Pool',
        'withdrawn' => 'Zurückgezogen',
    ],

];
