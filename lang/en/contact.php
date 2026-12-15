<?php

/*
| Contact form (Phase 3). The page text around the form comes from the CMS.
*/

return [

    'form_heading' => 'Send us a message',
    'required_note' => 'All fields are required.',
    'choose_topic' => 'Choose a topic',
    'submit' => 'Send message',
    'sent' => 'Thank you. Your message has been sent and the NOBARI team will reply by email.',
    'whatsapp_link' => 'Chat on WhatsApp',
    'address' => 'Address',
    'honeypot' => 'Leave this field empty',
    'privacy_note' => 'We use your details only to answer your message. See our :link.',

    'fields' => [
        'name' => 'Your name',
        'email' => 'Email address',
        'topic' => 'Topic',
        'message' => 'Message',
    ],

    'topics' => [
        'general' => 'General question',
        'opportunities' => 'Opportunities and applications',
        'talent_network' => 'Talent Network registration',
        'german_lessons' => 'German lessons',
        'data_protection' => 'Data and privacy request',
    ],

    'errors' => [
        'throttled' => 'Too many messages from your connection. Please try again in :minutes minutes.',
        'turnstile' => 'We could not confirm that you are not a bot. Please try again.',
    ],

];
