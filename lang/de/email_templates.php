<?php

/*
| Standardtexte der bearbeitbaren E-Mails (Admin → Recruiting → E-Mail-Vorlagen).
| Der EmailTemplateSeeder überträgt sie einmal in die Datenbank; danach gilt
| die Version aus dem Admin. Fehlt eine Vorlage, werden diese Texte verwendet.
|
| Platzhalter in {geschweiften Klammern} werden beim Versand ersetzt.
*/

return [

    'talent_verification_new' => [
        'subject' => 'Bestätigen Sie Ihre E-Mail-Adresse für das NOBARI Talent-Netzwerk',
        'body' => "Hallo {first_name},\n\nvielen Dank für Ihr Interesse an NOBARI Pro Services. Bitte bestätigen Sie Ihre E-Mail-Adresse, damit wir Ihr Profil aktivieren und Ihre Angaben prüfen können. Nach der Bestätigung können Sie ein Passwort für Ihr NOBARI-Kandidatenkonto festlegen. Dort können Sie Ihr Profil und Ihren Lebenslauf aktualisieren, Ihre Bewerbungen verfolgen und sich mit einem Klick auf neue Stellen bewerben.\n\nDieser Link gilt {link_days} Tage. Wenn Sie unser Formular nicht ausgefüllt haben, können Sie diese E-Mail ignorieren: Ohne Ihre Bestätigung wird nichts aktiviert.\n\nFalls die Schaltfläche nicht funktioniert, kopieren Sie diese Adresse in Ihren Browser:\n[{verify_link}]({verify_link})\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'E-Mail-Adresse bestätigen',
    ],

    'talent_verification_existing' => [
        'subject' => 'Bestätigen Sie die Aktualisierung Ihres NOBARI-Profils',
        'body' => "Hallo {first_name},\n\ndiese E-Mail-Adresse ist bei uns bereits registriert, daher haben wir kein zweites Profil angelegt. Bestätigen Sie über die Schaltfläche unten, und wir aktualisieren Ihr bestehendes Profil mit den gerade gesendeten Angaben.\n\nDieser Link gilt {link_days} Tage. Wenn Sie unser Formular nicht ausgefüllt haben, können Sie diese E-Mail ignorieren: Ohne Ihre Bestätigung wird nichts geändert.\n\nFalls die Schaltfläche nicht funktioniert, kopieren Sie diese Adresse in Ihren Browser:\n[{verify_link}]({verify_link})\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Bestätigen und Profil aktualisieren',
    ],

    'candidate_acknowledgement' => [
        'subject' => 'Wir haben Ihre Angaben erhalten',
        'body' => "Hallo {first_name},\n\nvielen Dank für die Bestätigung Ihrer E-Mail-Adresse. Wir haben Ihr Profil und Ihren Lebenslauf für {role_title} erhalten.\n\nUnser Team prüft jede Einsendung persönlich. Sobald eine Stelle zu Ihren Fähigkeiten und Ihrer Erfahrung passt, melden wir uns bei Ihnen. Sie müssen derzeit nichts weiter tun.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Offene Stellen ansehen',
    ],

    'recruiter_alert' => [
        'subject' => 'Neue Einsendung: {candidate_name} für {role_title}',
        'body' => "Eine Person hat ihre E-Mail-Adresse bestätigt.\n\n**Name:** {candidate_name}\n**E-Mail:** {candidate_email}\n**Für:** {role_title}\n\nÖffnen Sie das Profil im Admin, um Angaben und Lebenslauf zu sehen.",
        'button_label' => 'Im Admin öffnen',
    ],

    // Recruiting (Phase 8). {message} ist der Text, den das Team beim Senden schreibt.
    'shortlisted' => [
        'subject' => 'Gute Neuigkeiten zu Ihrer Bewerbung für {role_title}',
        'body' => "Hallo {first_name},\n\nvielen Dank für Ihre Bewerbung für {role_title}. Wir haben Ihr Profil geprüft und freuen uns, Ihnen mitzuteilen, dass Sie in der engeren Wahl sind.\n\n{message}\n\nWir melden uns zu den nächsten Schritten. Bei Fragen antworten Sie einfach auf diese E-Mail.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
    ],

    'assessment_invitation' => [
        'subject' => 'Einladung zum Eignungstest: {role_title}',
        'body' => "Hallo {first_name},\n\nals nächsten Schritt für {role_title} möchten wir Sie zu einem kurzen Eignungstest einladen.\n\n{message}\n\nBitte bestätigen Sie den Termin mit einer Antwort auf diese E-Mail oder schlagen Sie eine andere Zeit vor, falls er Ihnen nicht passt.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
    ],

    'interview_invitation' => [
        'subject' => 'Einladung zum Vorstellungsgespräch: {role_title}',
        'body' => "Hallo {first_name},\n\nwir möchten Sie gern näher kennenlernen und laden Sie zu einem Vorstellungsgespräch für {role_title} ein.\n\n{message}\n\nBitte bestätigen Sie den Termin mit einer Antwort auf diese E-Mail oder schlagen Sie eine andere Zeit vor, falls er Ihnen nicht passt.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
    ],

    'outcome_selected' => [
        'subject' => 'Ihre Bewerbung für {role_title}',
        'body' => "Hallo {first_name},\n\nwir freuen uns sehr, Ihnen mitzuteilen, dass wir Sie für {role_title} ausgewählt haben. Herzlichen Glückwunsch!\n\n{message}\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
    ],

    'outcome_not_selected' => [
        'subject' => 'Ihre Bewerbung für {role_title}',
        'body' => "Hallo {first_name},\n\nvielen Dank für Ihre Bewerbung für {role_title} und die Zeit, die Sie sich genommen haben. Nach sorgfältiger Prüfung haben wir entschieden, Ihre Bewerbung für diese Stelle nicht weiterzuverfolgen.\n\n{message}\n\nDiese Entscheidung betrifft nur diese Stelle. Wir wünschen Ihnen viel Erfolg.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
    ],

    'outcome_talent_pool' => [
        'subject' => 'Ihr Profil im NOBARI Talent-Netzwerk',
        'body' => "Hallo {first_name},\n\nvielen Dank für Ihre Bewerbung für {role_title}. Diesmal können wir Ihnen die Stelle leider nicht anbieten, aber Ihr Profil hat uns überzeugt und wir möchten es für künftige Stellen im NOBARI Talent-Netzwerk behalten.\n\n{message}\n\nWir melden uns, sobald sich eine passende Möglichkeit ergibt.\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Offene Stellen ansehen',
    ],

    'consent_reminder' => [
        'subject' => 'Möchten Sie im NOBARI Talent-Netzwerk bleiben?',
        'body' => "Hallo {first_name},\n\nSie haben zugestimmt, dass wir Ihr Profil im NOBARI Talent-Netzwerk speichern. Diese Einwilligung endet am {expiry_date}. Danach entfernen wir Ihre persönlichen Angaben und Ihren Lebenslauf.\n\nWenn wir Ihr Profil weitere {months} Monate behalten und Sie zu passenden Möglichkeiten kontaktieren sollen, klicken Sie auf die Schaltfläche unten und bestätigen Sie auf der folgenden Seite. Wenn Sie nichts tun, werden Ihre Daten nach dem {expiry_date} entfernt.\n\nFalls die Schaltfläche nicht funktioniert, kopieren Sie diese Adresse in Ihren Browser:\n[{renew_link}]({renew_link})\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Mein Profil behalten',
    ],

    // Kandidatenkonto (Phase 11).
    'account_password' => [
        'subject' => 'Legen Sie Ihr Passwort für Ihr NOBARI-Konto fest',
        'body' => "Hallo {first_name},\n\nwir haben eine Anfrage erhalten, das Passwort für Ihr NOBARI-Kandidatenkonto festzulegen oder zurückzusetzen. Klicken Sie auf die Schaltfläche unten, um ein Passwort zu wählen. Der Link gilt {link_minutes} Minuten.\n\nWenn Sie das nicht angefordert haben, können Sie diese E-Mail ignorieren: Ihr Passwort bleibt unverändert.\n\nFalls die Schaltfläche nicht funktioniert, kopieren Sie diese Adresse in Ihren Browser:\n[{password_link}]({password_link})\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Passwort festlegen',
    ],

    'job_alert' => [
        'subject' => 'Neue Stellen, die zu Ihrem Profil passen',
        'body' => "Hallo {first_name},\n\nwir haben neue Stellen veröffentlicht, die zu Ihrem Fachgebiet oder Ihren Kenntnissen passen:\n\n{roles}\n\nWenn eine davon Sie interessiert, melden Sie sich in Ihrem Konto an und bewerben Sie sich mit einem Klick mit Ihrem gespeicherten Profil.\n\nSie erhalten diese E-Mails, weil Sie den Jobalarm eingeschaltet haben. Sie können das in Ihrem Konto ändern ({alerts_link}) oder den Jobalarm hier beenden: {unsubscribe_link}\n\nMit freundlichen Grüßen\nNOBARI Pro Services Ltd.",
        'button_label' => 'Alle offenen Stellen ansehen',
    ],

    'no_role' => 'das NOBARI Talent-Netzwerk',

];
