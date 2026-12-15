<?php

/*
|--------------------------------------------------------------------------
| Kandidatenkonto (Phase 11)
|--------------------------------------------------------------------------
|
| Anmeldung, Passwort festlegen/zurücksetzen, Zwei-Schritt-Anmeldung und die
| Kontoseiten unter /de/konto. Die E-Mails stehen in email_templates.php.
|
*/

return [

    'title' => 'Mein Konto',
    'header_link' => 'Mein Konto',

    'brand' => 'NOBARI Konto',
    'brand_short' => 'NOBARI',

    'nav' => [
        'label' => 'Kontomenü',
        'overview' => 'Übersicht',
        'inbox' => 'Postfach',
        'profile' => 'Profil',
        'background' => 'Ausbildung & Erfahrung',
        'cv' => 'Lebenslauf',
        'applications' => 'Bewerbungen',
        'alerts' => 'Jobalarm',
        'roles' => 'Offene Stellen',
        'security' => 'Sicherheit',
        'data' => 'Meine Daten',
        'website' => 'NOBARI-Website',
        'groups' => [
            'profile' => 'Ihr Profil',
            'jobs' => 'Jobs',
            'account' => 'Konto',
        ],
    ],

    'menu' => [
        'open' => 'Menü öffnen',
        'user' => 'Ihr Kontomenü',
    ],

    'fields' => [
        'email' => 'E-Mail-Adresse',
        'password' => 'Passwort',
        'current_password' => 'Aktuelles Passwort',
        'new_password' => 'Neues Passwort',
        'password_confirmation' => 'Passwort wiederholen',
        'german_level' => 'Ihr Deutsch',
    ],

    'password_help' => 'Mindestens 10 Zeichen, mit Buchstaben und Zahlen.',

    'german_levels' => [
        'none' => 'Noch keine Deutschkenntnisse',
        'a1' => 'A1 – Anfänger',
        'a2' => 'A2 – Grundkenntnisse',
        'b1' => 'B1 – Mittelstufe',
        'b2' => 'B2 – Gute Mittelstufe',
        'c1' => 'C1 – Fortgeschritten',
        'c2' => 'C2 – Annähernd muttersprachlich',
        'native' => 'Muttersprache',
    ],

    'claim' => [
        'heading' => 'Richten Sie Ihr Konto ein',
        'text' => 'Wählen Sie ein Passwort für Ihr NOBARI-Konto: Aktualisieren Sie Ihr Profil und Ihren Lebenslauf, verfolgen Sie Ihre Bewerbungen und bewerben Sie sich mit einem Klick auf neue Stellen. Diese Schaltfläche gilt :minutes Minuten; danach nutzen Sie „Passwort festlegen oder zurücksetzen“ auf der Anmeldeseite.',
        'button' => 'Passwort festlegen',
    ],

    'login' => [
        'title' => 'In Ihrem Konto anmelden',
        'intro' => 'Für Kandidatinnen und Kandidaten im NOBARI Talent-Netzwerk.',
        'forgot' => 'Passwort vergessen?',
        'remember' => 'Auf diesem Gerät angemeldet bleiben',
        'button' => 'Anmelden',
        'first_time' => 'Im Talent-Netzwerk, aber noch ohne Passwort?',
        'set_password' => 'Passwort festlegen',
        'not_joined' => 'Noch nicht im Talent-Netzwerk?',
        // Phase 11: der Anzeigen/Verbergen-Knopf im Passwortfeld.
        'show_password' => 'Passwort anzeigen',
        'hide_password' => 'Passwort verbergen',
    ],

    // Phase 11: das Panel neben den Anmeldeformularen (partials/auth-showcase).
    'showcase' => [
        'label' => 'Ihr NOBARI-Konto',
        'back' => 'Zurück zur Website',
        'points' => [
            'profile' => 'Profil und Lebenslauf aktuell halten',
            'applications' => 'Jede Bewerbung Schritt für Schritt verfolgen',
            'alerts' => 'Hinweise auf passende Stellen erhalten',
        ],
    ],

    'logout' => [
        'button' => 'Abmelden',
        'done' => 'Sie sind abgemeldet.',
    ],

    'two_factor' => [
        'title' => 'Code eingeben',
        'intro' => 'Öffnen Sie Ihre Authenticator-App und geben Sie den 6-stelligen Code für NOBARI ein.',
        'code' => 'Code aus der App',
        'recovery_code' => 'Oder ein Wiederherstellungscode',
        'recovery_help' => 'Kein Zugriff auf Ihre App? Geben Sie einen Ihrer gespeicherten Wiederherstellungscodes ein. Jeder funktioniert einmal.',
        'button' => 'Weiter',
        'back' => 'Zurück zur Anmeldung',
        'invalid_code' => 'Dieser Code stimmt nicht. Prüfen Sie die Uhrzeit auf Ihrem Telefon und versuchen Sie den neuesten Code.',
        'invalid_recovery_code' => 'Dieser Wiederherstellungscode stimmt nicht oder wurde schon verwendet.',
    ],

    'forgot' => [
        'title' => 'Passwort festlegen oder zurücksetzen',
        'intro' => 'Geben Sie die E-Mail-Adresse ein, mit der Sie dem Talent-Netzwerk beigetreten sind. Gehört sie zu einem bestätigten Profil, senden wir Ihnen einen Link, um ein Passwort zu wählen.',
        'button' => 'Link per E-Mail senden',
        'back' => 'Zurück zur Anmeldung',
        'sent' => 'Gehört diese Adresse zu einem bestätigten Profil, ist ein Link unterwegs. Er gilt 60 Minuten. Bitte sehen Sie auch im Spam-Ordner nach.',
    ],

    'reset' => [
        'title' => 'Passwort wählen',
        'intro' => 'Damit und mit Ihrer E-Mail-Adresse melden Sie sich in Ihrem Konto an.',
        'button' => 'Passwort speichern',
        'done' => 'Ihr Passwort ist gespeichert. Sie können sich jetzt anmelden.',
    ],

    'deleted' => [
        'title' => 'Ihr Konto ist gelöscht',
        'text' => 'Wir haben Ihr Profil, Ihre Lebensläufe, Ihre Bewerbungen und Ihre Einwilligungen endgültig gelöscht. Vielen Dank für Ihr Interesse an NOBARI. Sie können jederzeit wieder beitreten.',
    ],

    'alerts_off' => [
        'title' => 'Jobalarm beenden',
        'ready' => 'Klicken Sie auf die Schaltfläche, um keine E-Mails zu neuen Stellen mehr zu erhalten. Ihr Profil bleibt im Talent-Netzwerk.',
        'stopped' => 'Erledigt: Sie erhalten keine Jobalarm-E-Mails mehr. Sie können ihn in Ihrem Konto wieder einschalten.',
        'already' => 'Der Jobalarm ist für Ihr Profil bereits ausgeschaltet.',
        'invalid' => 'Dieser Link ist nicht gültig. Melden Sie sich in Ihrem Konto an, um Ihren Jobalarm zu ändern.',
        'button' => 'Jobalarm beenden',
    ],

    'overview' => [
        'title' => 'Hallo :name',
        'intro' => 'Ihr Profil, Ihr Lebenslauf und Ihre Bewerbungen an einem Ort.',
        'recent' => 'Neueste Bewerbungen',
        'all_applications' => 'Alle Bewerbungen',
        'matches' => 'Offene Stellen für Sie',
        'matches_intro' => 'Stellen, die zu Ihrem Fachgebiet oder Ihren Kenntnissen passen.',
        'no_matches' => 'Zurzeit passt keine offene Stelle zu Ihrem Profil. Schalten Sie den Jobalarm ein, dann informieren wir Sie per E-Mail.',
        'stats' => [
            'applications' => 'Laufende Bewerbungen',
            'applications_total' => '{0} Noch keine Bewerbungen|{1} 1 Bewerbung insgesamt|[2,*] :count Bewerbungen insgesamt',
            'cv' => 'Ihr Lebenslauf',
            'cv_on_file' => 'Vorhanden',
            'cv_missing' => 'Fehlt',
            'cv_updated' => 'Aktualisiert am :date',
            'german' => 'Deutschniveau',
            'not_set' => 'Nicht angegeben',
            'german_hint' => 'Im Profil ergänzen',
            'alerts' => 'Jobalarm',
            'alerts_on_note' => 'Wir informieren Sie über neue passende Stellen',
            'alerts_off_note' => 'Einschalten, um von neuen Stellen zu erfahren',
        ],
    ],

    'alerts' => [
        'title' => 'Jobalarm',
        'intro' => 'Erhalten Sie eine E-Mail, wenn wir eine Stelle veröffentlichen, die zu Ihrem Fachgebiet oder Ihren Kenntnissen passt.',
        'on' => 'An',
        'off' => 'Aus',
        'state_on' => 'Der Jobalarm ist eingeschaltet',
        'state_off' => 'Der Jobalarm ist ausgeschaltet',
        'since' => 'Seit :date',
        'turn_on' => 'Jobalarm einschalten',
        'turn_off' => 'Jobalarm ausschalten',
        'how' => 'Wir schreiben Ihnen, wenn eine neue Stelle in Ihrem Fachgebiet (:field) liegt oder eine Ihrer Kenntnisse verlangt. Höchstens eine E-Mail pro Stunde, nie zu Stellen, auf die Sie sich beworben haben.',
        'improve' => 'Ein aktuelles Profil sorgt für bessere Treffer:',
        'saved_on' => 'Der Jobalarm ist eingeschaltet. Wir informieren Sie über neue passende Stellen.',
        'saved_off' => 'Der Jobalarm ist ausgeschaltet.',
    ],

    // Phase 11: Kopien der E-Mails, die wir der Kandidatin oder dem Kandidaten senden.
    'inbox' => [
        'title' => 'Postfach',
        'intro' => 'Jede E-Mail, die wir Ihnen senden, erscheint auch hier, damit Sie sie lesen können, während Sie angemeldet sind. Die E-Mails gehen weiterhin auch an Ihre E-Mail-Adresse.',
        'empty' => 'Noch keine Nachrichten. E-Mails, die wir Ihnen senden, erscheinen hier.',
        'unread' => '(ungelesen)',
        'unread_count' => '{0} keine ungelesenen Nachrichten|{1} 1 ungelesene Nachricht|[2,*] :count ungelesene Nachrichten',
        'back' => 'Alle Nachrichten',
        'from' => 'Von :name',
        'also_emailed' => 'Diese Nachricht haben wir Ihnen auch an :email gesendet.',
        'email_button' => 'Postfach öffnen',
    ],

    'applications' => [
        'title' => 'Meine Bewerbungen',
        'intro' => 'Wo jede Bewerbung steht. Wir aktualisieren sie, sobald sich etwas ändert.',
        'empty' => 'Sie haben noch keine Bewerbungen.',
        'general' => 'NOBARI Talent-Netzwerk',
        'applied_on' => 'Gesendet am :date',
        'track' => 'Fortschritt',
        'step_done' => '(erreicht)',
        'step_open' => '(noch nicht)',
        'step_current' => '(aktueller Stand)',
        'step_skipped' => '(nicht erreicht)',
        'decision' => 'Entscheidung',
        'history' => 'Verlauf Ihrer Bewerbung',
        'moves' => '{1} 1 Schritt|[2,*] :count Schritte',
    ],

    'progress' => [
        'received' => [
            'label' => 'Eingegangen',
            'text' => 'Ihre Bewerbung liegt uns vor. Unser Team prüft jedes Profil persönlich.',
        ],
        'in_review' => [
            'label' => 'In Prüfung',
            'text' => 'Unser Team sieht sich Ihr Profil und Ihren Lebenslauf für diese Stelle an.',
        ],
        'shortlisted' => [
            'label' => 'In der engeren Wahl',
            'text' => 'Gute Nachrichten: Sie sind in der engeren Wahl. Wir melden uns zu den nächsten Schritten.',
        ],
        'assessment' => [
            'label' => 'Assessment',
            'text' => 'Sie sind zu einem Assessment eingeladen. Die Einzelheiten finden Sie in Ihrer E-Mail.',
        ],
        'interview' => [
            'label' => 'Vorstellungsgespräch',
            'text' => 'Sie sind in der Phase der Vorstellungsgespräche. Die Einzelheiten finden Sie in Ihrer E-Mail.',
        ],
        'offer' => [
            'label' => 'Erfolgreich',
            'text' => 'Herzlichen Glückwunsch: Wir haben Sie für diese Stelle ausgewählt. Wir melden uns per E-Mail.',
        ],
        'closed' => [
            'label' => 'Nicht weiterverfolgt',
            'text' => 'Wir haben diese Bewerbung nicht weiterverfolgt. Das betrifft nur diese Stelle: Ihr Profil bleibt in unserem Talent-Netzwerk.',
        ],
        'talent_pool' => [
            'label' => 'Im Talent-Netzwerk',
            'text' => 'Nicht diese Stelle, aber wir behalten Ihr Profil für künftige passende Stellen.',
        ],
        'withdrawn' => [
            'label' => 'Zurückgezogen',
            'text' => 'Diese Bewerbung wurde zurückgezogen.',
        ],
    ],

    'apply' => [
        'quick' => 'Schnell bewerben mit meinem Profil',
        'quick_note' => 'Schon im Talent-Netzwerk? Melden Sie sich an und bewerben Sie sich mit Ihrem gespeicherten Profil und Lebenslauf.',
        'title' => 'Bewerben: :title',
        'what_we_send' => 'Wir senden Ihr gespeichertes Profil',
        'check_profile' => 'Ist alles aktuell? Prüfen Sie es vor der Bewerbung:',
        'consent' => 'Ich bin einverstanden, dass NOBARI Pro Services mein Profil und meinen Lebenslauf nutzt, um mich für :title zu berücksichtigen, wie beschrieben in der',
        'consent_required' => 'Bitte stimmen Sie zu, damit wir Sie für diese Stelle berücksichtigen können.',
        'button' => 'Bewerbung senden',
        'done' => 'Ihre Bewerbung für :title ist gesendet. Wir haben Ihnen eine Bestätigung per E-Mail geschickt.',
        'about_role' => 'Über die Stelle',
        'see_role' => 'Die ganze Stelle lesen',
        'state' => [
            'applied' => [
                'heading' => 'Sie haben sich bereits beworben',
                'text' => 'Ihre Bewerbung für diese Stelle liegt uns vor. Sie können sie unter „Meine Bewerbungen“ verfolgen.',
            ],
            'closed' => [
                'heading' => 'Diese Stelle ist geschlossen',
                'text' => 'Bewerbungen für diese Stelle sind nicht mehr möglich. Sehen Sie sich unsere anderen offenen Stellen an.',
            ],
            'no_cv' => [
                'heading' => 'Laden Sie zuerst Ihren Lebenslauf hoch',
                'text' => 'Die Schnellbewerbung sendet Ihren Lebenslauf mit Ihrem Profil. Laden Sie einen Lebenslauf hoch und kommen Sie dann zu dieser Stelle zurück.',
            ],
        ],
    ],

    'profile' => [
        'title' => 'Mein Profil',
        'intro' => 'Die Angaben, die das Recruiting-Team sieht. Änderungen werden sofort gespeichert.',
        'email_note' => 'Ihre Anmeldung. Um sie zu ändern, kontaktieren Sie uns bitte.',
        'german_help' => 'Nach dem Europäischen Referenzrahmen (A1 bis C2). Viele unserer Stellen in Deutschland verlangen Deutsch.',
        'save' => 'Änderungen speichern',
        'saved' => 'Ihr Profil ist gespeichert.',
    ],

    'background' => [
        'title' => 'Ausbildung & Erfahrung',
        'intro' => 'Ihre Abschlüsse und Ihr beruflicher Werdegang, so wie Recruiter sie sehen. Einträge hinzufügen, ändern oder entfernen, dann speichern.',
        'save' => 'Änderungen speichern',
        'saved' => 'Ihre Ausbildung und Erfahrung sind gespeichert.',
        'scan_pending' => 'Ihr Lebenslauf wird zum Kopieren vorbereitet. Er erscheint gleich neben dem Formular.',
        'scan_failed' => 'Ihr Lebenslauf konnte nicht zum Kopieren vorbereitet werden. Sie können das Formular trotzdem selbst ausfüllen.',
        'scan_ready' => 'Ihr Lebenslauf steht neben dem Formular: Klicken Sie auf ein Feld und dann auf einen Teil Ihres Lebenslaufs, um es auszufüllen.',
    ],

    'cv' => [
        'title' => 'Mein Lebenslauf',
        'intro' => 'Das Recruiting-Team sieht immer Ihren neuesten Lebenslauf. Frühere Versionen bleiben in Ihrem Verlauf.',
        'current' => 'Aktueller Lebenslauf',
        'uploaded' => 'Hochgeladen am :date',
        'download' => 'Herunterladen',
        'none' => 'Es liegt kein Lebenslauf vor.',
        'replace' => 'Durch einen neuen Lebenslauf ersetzen',
        'upload' => 'Lebenslauf hochladen',
        'help' => 'Nur PDF, bis :size MB.',
        'uploading' => 'Wird hochgeladen …',
        'save' => 'Neuen Lebenslauf speichern',
        'saved' => 'Ihr neuer Lebenslauf ist gespeichert. Das Recruiting-Team sieht jetzt diesen.',
        'history' => 'Frühere Versionen',
        'history_intro' => 'Lebensläufe, die Sie ersetzt haben. Wir bewahren sie mit Ihrem Profil auf, bis Sie Ihr Konto löschen.',
        'history_empty' => 'Noch keine früheren Versionen.',
        'unnamed' => 'Lebenslauf',
        'replaced_on' => 'Ersetzt am :date',
    ],

    'security' => [
        'title' => 'Sicherheit',
        'intro' => 'Ihr Passwort und, wenn Sie möchten, ein zweiter Schritt bei der Anmeldung.',
        'password_title' => 'Passwort ändern',
        'password_button' => 'Passwort ändern',
        'password_changed' => 'Ihr Passwort ist geändert. Andere Geräte wurden abgemeldet.',
        'two_factor_title' => 'Anmeldung in zwei Schritten',
        'two_factor_state' => [
            'off' => 'Aus',
            'setup' => 'Wird eingerichtet',
            'on' => 'An',
        ],
        'two_factor_intro' => 'Optional: Nach dem Passwort geben Sie zusätzlich einen Code aus einer Authenticator-App auf Ihrem Telefon ein (zum Beispiel Google Authenticator, Microsoft Authenticator oder 1Password).',
        'scan' => 'Scannen Sie diesen QR-Code mit Ihrer Authenticator-App und geben Sie dann den angezeigten 6-stelligen Code ein.',
        'qr_label' => 'QR-Code für Ihre Authenticator-App',
        'secret' => 'Scannen nicht möglich? Geben Sie diesen Schlüssel in der App ein:',
        'confirm' => 'Bestätigen und einschalten',
        'cancel' => 'Abbrechen',
        'recovery_title' => 'Speichern Sie Ihre Wiederherstellungscodes',
        'recovery_text' => 'Wenn Sie Ihr Telefon verlieren, können Sie sich mit jedem dieser Codes einmal anmelden. Bewahren Sie sie sicher auf: Sie werden nicht noch einmal angezeigt.',
        'turn_on' => 'Anmeldung in zwei Schritten einschalten',
        'turn_off' => 'Anmeldung in zwei Schritten ausschalten',
        'new_codes' => 'Neue Wiederherstellungscodes erstellen',
    ],

    'data' => [
        'title' => 'Meine Daten',
        'intro' => 'Erhalten Sie eine Kopie aller Daten, die wir über Sie speichern, oder löschen Sie Ihr Konto.',
        'download_title' => 'Meine Daten herunterladen',
        'download_text' => 'Eine ZIP-Datei mit Ihrem Profil, Ihren Kenntnissen, Einwilligungen, Bewerbungen und deren Verlauf, den E-Mails, die wir Ihnen gesendet haben, und Ihren Lebensläufen (mit früheren Versionen).',
        'download_button' => 'ZIP herunterladen',
        'delete_title' => 'Mein Konto löschen',
        'delete_text' => 'Löscht Ihr Profil, alle Ihre Lebensläufe, Ihre Bewerbungen und Ihre Einwilligungen endgültig und beendet laufende Bewerbungen. Das kann nicht rückgängig gemacht werden.',
        'delete_confirm' => 'Mir ist klar, dass mein Konto und alle meine Daten endgültig gelöscht werden.',
        'delete_confirm_required' => 'Bitte setzen Sie das Häkchen zur Bestätigung.',
        'delete_button' => 'Mein Konto endgültig löschen',
        'more' => 'Wie wir mit Ihren Daten umgehen:',
    ],

];
