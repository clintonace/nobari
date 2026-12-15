<?php

/*
| Interface text shared by every public page: header, navigation, footer,
| language and theme controls.
*/

return [

    'brand' => [
        'name' => 'NOBARI',
        'descriptor' => 'Pro Services',
        'legal_name' => 'NOBARI Pro Services Ltd.',
        'home_link' => 'NOBARI Pro Services, home page',
    ],

    'skip_link' => 'Skip to main content',

    'nav' => [
        'label' => 'Main navigation',
        'home' => 'Home',
        'about' => 'About',
        'what_we_do' => 'What We Do',
        'why_nobari' => 'Why NOBARI',
        'careers' => 'Careers',
        'faqs' => 'FAQs',
        'contact' => 'Contact',
        'join' => 'Join the Talent Network',
    ],

    'menu' => [
        'toggle' => 'Menu',
        'label' => 'Mobile navigation',
    ],

    'language' => [
        'label' => 'Language',
        // Shown on the link to this language, written in this language.
        'switch' => 'Read in English',
    ],

    // Shown on another language's page to suggest this language. Written in this language.
    'language_suggestion' => [
        'label' => 'Language suggestion',
        'message' => 'This page is also available in English.',
        'action' => 'Switch to English',
        'dismiss' => 'No thanks',
    ],

    'theme' => [
        'toggle' => 'Dark mode',
    ],

    'cta' => [
        'join' => 'Join the Talent Network',
        'join_short' => 'Join',
        'explore' => 'Explore Opportunities',
    ],

    'legal' => [
        'imprint' => 'Imprint',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms of Use',
    ],

    'footer' => [
        'tagline' => 'Built by people. Made for tomorrow.',
        'contact_heading' => 'Contact',
        'email' => 'Email',
        'phone' => 'Phone',
        'whatsapp' => 'WhatsApp',
        'social_label' => 'NOBARI on social media',
        'cta_label' => 'Work with NOBARI',
        'cta_title' => 'Find your next role in data and digital work.',
        'company_heading' => 'Company',
        'opportunities_heading' => 'Opportunities',
        'legal_heading' => 'Legal',
        'copyright' => '© :year NOBARI Pro Services Ltd. All rights reserved.',
        // Phase 11 addition: the slowly scrolling strip under "Work with NOBARI".
        'ticker' => [
            'Data processing',
            'Data analysis',
            'Digital solutions',
            'AI-supported processes',
            'Talent Network',
            'Africa ↔ Germany',
            'German lessons',
        ],
    ],

    // Phase 11 addition: the opening of the inner pages (blocks/page_header).
    'page' => [
        'on_this_page' => 'On this page',
    ],

    // Phase 11 addition: beside the full list of questions on the FAQs page (blocks/faqs).
    'faqs' => [
        'count' => '{1} question answered|[2,*] questions answered',
        'ask' => 'Can’t find your answer?',
        'ask_link' => 'Ask the NOBARI team',
    ],

    // Phase 11 addition: the closing call-to-action panel (blocks/cta).
    'closing' => [
        'label' => 'Next step',
        'direct' => 'Or reach us directly',
        'faqs_hint' => 'Answers to the most common questions',
    ],

    'placeholder' => [
        'title' => 'Content in progress',
        'body' => 'The full content for this page will be managed in the NOBARI admin dashboard.',
    ],

    'preview' => [
        'label' => 'Preview',
        'text' => 'This page is not published. Only signed-in staff can see it.',
        'edit' => 'Edit in admin',
    ],

    // Photos of people (Phase 11 addition): floating chips and the sign-in photo panel.
    'people' => [
        'chips' => [
            'network' => 'Talent Network',
            'bridge' => 'Africa ↔ Germany',
            'fields' => 'Data · AI · Digital',
        ],
        'tagline' => 'Grow with us. Shape what comes next.',
        'auth_label' => 'NOBARI talents',
    ],

];
