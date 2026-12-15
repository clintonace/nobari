<?php

/*
| Placeholder page text (Phase 1). Headings and lead lines follow the NOBARI
| requirements brief. Home, About, What We Do, Why NOBARI, FAQs and Contact
| now come from the CMS (Admin → Pages). German Lessons is a homepage section
| since Phase 11 (its chat text is below).
|
| meta_title: at most 60 characters including " | NOBARI Pro Services"
| meta_description: at most 155 characters
*/

return [

    'careers' => [
        'meta_title' => 'Careers & Opportunities',
        'meta_description' => 'Current, approved opportunities at NOBARI in data, digital solutions and AI. Find a role and apply online.',
        'heading' => 'Careers & Opportunities',
        'lead' => 'Current, approved opportunities at NOBARI. Roles appear here as soon as they are published.',
    ],

    'join' => [
        'meta_title' => 'Join the NOBARI Talent Network',
        'meta_description' => 'Submit your profile and CV to the NOBARI Talent Network and be considered for relevant opportunities, even without a specific vacancy.',
        'heading' => 'Join the NOBARI Talent Network',
        'lead' => 'Submit a general profile, even if you are not applying for a specific role.',
    ],

    'join_thanks' => [
        'meta_title' => 'Thank you: check your email',
        'meta_description' => 'Your details have reached NOBARI Pro Services. Confirm your email address to activate your profile.',
        'heading' => 'Thank you: please check your email',
    ],

    'join_confirmed' => [
        'meta_title' => 'Email confirmation',
        'meta_description' => 'Confirmation of your email address for the NOBARI Talent Network.',
        'heading' => 'Email confirmation',
    ],

    'consent_renew' => [
        'meta_title' => 'Keep your profile',
        'meta_description' => 'Keep your profile in the NOBARI Talent Network.',
        'heading' => 'Keep your profile',
    ],

    'imprint' => [
        'meta_title' => 'Imprint',
        'meta_description' => 'Legal information about NOBARI Pro Services Ltd., the company responsible for this website.',
        'heading' => 'Imprint',
        'lead' => 'Legal information about NOBARI Pro Services Ltd.',
    ],

    'privacy' => [
        'meta_title' => 'Privacy Policy',
        'meta_description' => 'How NOBARI Pro Services Ltd. collects, uses and protects personal data, including candidate information and CVs.',
        'heading' => 'Privacy Policy',
        'lead' => 'How NOBARI collects, uses and protects personal data.',
    ],

    'terms' => [
        'meta_title' => 'Terms of Use',
        'meta_description' => 'The terms that apply when you use the NOBARI Pro Services website.',
        'heading' => 'Terms of Use',
        'lead' => 'The terms that apply when you use this website.',
    ],

    // Homepage German lessons section (Phase 11 addition, blocks/german_lessons).
    // The chat is German in both languages; "gloss" is the translation shown on request.
    'german_lessons' => [
        'chat' => [
            'channel' => '#team-berlin',
            'caption' => 'A team chat in German: a colleague and a new team member agree on a quick stand-up.',
            'colleague' => 'Colleague',
            'colleague_initials' => 'LM',
            'you' => 'You',
            'you_initials' => 'DU',
            'show_english' => 'Show in English',
            'hide_english' => 'Hide English',
            'level_label' => 'Your German',
            'messages' => [
                ['from' => 'colleague', 'de' => 'Guten Morgen! Kurzes Stand-up um 10?', 'gloss' => 'Good morning! Quick stand-up at 10?'],
                ['from' => 'you', 'de' => 'Guten Morgen! Ja, ich bin dabei.', 'gloss' => 'Good morning! Yes, count me in.'],
                ['from' => 'colleague', 'de' => 'Super, bis gleich!', 'gloss' => 'Great, see you soon!'],
            ],
        ],
        'flip_hint' => 'Tap a card to see what it means.',
        'flip' => 'What does it mean?',
    ],

];
