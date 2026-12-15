<?php

/*
|--------------------------------------------------------------------------
| Candidate dashboard (Phase 11)
|--------------------------------------------------------------------------
|
| Login, set/reset password, two-factor login and the dashboard pages under
| /en/account. The emails are in email_templates.php.
|
*/

return [

    'title' => 'My account',
    'header_link' => 'My account',

    'brand' => 'NOBARI Account',
    'brand_short' => 'NOBARI',

    'nav' => [
        'label' => 'Account menu',
        'overview' => 'Overview',
        'inbox' => 'Inbox',
        'profile' => 'Profile',
        'background' => 'Education & experience',
        'cv' => 'CV',
        'applications' => 'Applications',
        'alerts' => 'Job alerts',
        'roles' => 'Open roles',
        'security' => 'Security',
        'data' => 'My data',
        'website' => 'NOBARI website',
        'groups' => [
            'profile' => 'Your profile',
            'jobs' => 'Jobs',
            'account' => 'Account',
        ],
    ],

    'menu' => [
        'open' => 'Open the menu',
        'user' => 'Your account menu',
    ],

    'fields' => [
        'email' => 'Email address',
        'password' => 'Password',
        'current_password' => 'Current password',
        'new_password' => 'New password',
        'password_confirmation' => 'Repeat the password',
        'german_level' => 'Your German',
    ],

    'password_help' => 'At least 10 characters, with letters and numbers.',

    'german_levels' => [
        'none' => 'No German yet',
        'a1' => 'A1 – Beginner',
        'a2' => 'A2 – Elementary',
        'b1' => 'B1 – Intermediate',
        'b2' => 'B2 – Upper intermediate',
        'c1' => 'C1 – Advanced',
        'c2' => 'C2 – Proficient',
        'native' => 'Native speaker',
    ],

    // On the "email confirmed" page, for candidates without a password yet.
    'claim' => [
        'heading' => 'Set up your account',
        'text' => 'Choose a password to open your NOBARI account: update your profile and CV, follow your applications and apply to new roles with one click. This button works for :minutes minutes; after that, use "Set or reset password" on the login page.',
        'button' => 'Set my password',
    ],

    'login' => [
        'title' => 'Log in to your account',
        'intro' => 'For candidates in the NOBARI Talent Network.',
        'forgot' => 'Forgot your password?',
        'remember' => 'Keep me logged in on this device',
        'button' => 'Log in',
        'first_time' => 'Joined the Talent Network but have no password yet?',
        'set_password' => 'Set your password',
        'not_joined' => 'Not in the Talent Network yet?',
        // Phase 11 addition: the show/hide button in the password field.
        'show_password' => 'Show password',
        'hide_password' => 'Hide password',
    ],

    // Phase 11 addition: the panel beside the sign-in forms (partials/auth-showcase).
    'showcase' => [
        'label' => 'Your NOBARI account',
        'back' => 'Back to the website',
        'points' => [
            'profile' => 'Keep your profile and CV up to date',
            'applications' => 'Follow each application, step by step',
            'alerts' => 'Get alerts for roles that fit you',
        ],
    ],

    'logout' => [
        'button' => 'Log out',
        'done' => 'You are logged out.',
    ],

    'two_factor' => [
        'title' => 'Enter your code',
        'intro' => 'Open your authenticator app and type the 6-digit code for NOBARI.',
        'code' => 'Code from the app',
        'recovery_code' => 'Or a recovery code',
        'recovery_help' => 'No access to your app? Type one of the recovery codes you saved. Each one works once.',
        'button' => 'Continue',
        'back' => 'Back to the login',
        'invalid_code' => 'This code is not right. Check the time on your phone and try the newest code.',
        'invalid_recovery_code' => 'This recovery code is not right, or it has been used.',
    ],

    'forgot' => [
        'title' => 'Set or reset your password',
        'intro' => 'Type the email address you joined the Talent Network with. If it has a confirmed profile, we will email you a link to choose a password.',
        'button' => 'Email me a link',
        'back' => 'Back to the login',
        'sent' => 'If this address has a confirmed profile with us, a link is on its way. It works for 60 minutes. Please check your spam folder too.',
    ],

    'reset' => [
        'title' => 'Choose your password',
        'intro' => 'You will use it with your email address to log in to your account.',
        'button' => 'Save password',
        'done' => 'Your password is saved. You can log in now.',
    ],

    'deleted' => [
        'title' => 'Your account is deleted',
        'text' => 'We have deleted your profile, your CVs, your applications and your consents for good. Thank you for your interest in NOBARI. You are welcome to join again at any time.',
    ],

    // "Stop job alerts", from the link in a job alert email.
    'alerts_off' => [
        'title' => 'Stop job alerts',
        'ready' => 'Click the button to stop emails about new roles. Your profile stays in the Talent Network.',
        'stopped' => 'Done: you will not get job alert emails any more. You can switch them on again in your account.',
        'already' => 'Job alerts are already off for your profile.',
        'invalid' => 'This link is not valid. Log in to your account to change your job alerts.',
        'button' => 'Stop job alerts',
    ],

    'overview' => [
        'title' => 'Hello :name',
        'intro' => 'Your profile, CV and applications in one place.',
        'recent' => 'Latest applications',
        'all_applications' => 'All applications',
        'matches' => 'Open roles for you',
        'matches_intro' => 'Roles that match your main field or skills.',
        'no_matches' => 'No open role matches your profile right now. Switch on job alerts and we will email you when one does.',
        'stats' => [
            'applications' => 'Applications in progress',
            'applications_total' => '{0} No applications yet|{1} 1 application in total|[2,*] :count applications in total',
            'cv' => 'Your CV',
            'cv_on_file' => 'On file',
            'cv_missing' => 'Missing',
            'cv_updated' => 'Updated :date',
            'german' => 'German level',
            'not_set' => 'Not set',
            'german_hint' => 'Add it to your profile',
            'alerts' => 'Job alerts',
            'alerts_on_note' => 'We email you about new matching roles',
            'alerts_off_note' => 'Switch on to hear about new roles',
        ],
    ],

    'alerts' => [
        'title' => 'Job alerts',
        'intro' => 'Get an email when we publish a role that matches your main field or your skills.',
        'on' => 'On',
        'off' => 'Off',
        'state_on' => 'Job alerts are on',
        'state_off' => 'Job alerts are off',
        'since' => 'Since :date',
        'turn_on' => 'Switch on job alerts',
        'turn_off' => 'Switch off job alerts',
        'how' => 'We email you when a new role is in your main field (:field) or asks for one of your skills. At most one email per hour, never for roles you have applied for.',
        'improve' => 'Better matches come from an up-to-date profile:',
        'saved_on' => 'Job alerts are on. We will email you about new roles that match.',
        'saved_off' => 'Job alerts are off.',
    ],

    // Phase 11 addition: copies of the emails we send the candidate.
    'inbox' => [
        'title' => 'Inbox',
        'intro' => 'Every email we send you also appears here, so you can read it while you are signed in. The emails still go to your email address too.',
        'empty' => 'No messages yet. Emails we send you will appear here.',
        'unread' => '(unread)',
        'unread_count' => '{0} no unread messages|{1} 1 unread message|[2,*] :count unread messages',
        'back' => 'All messages',
        'from' => 'From :name',
        'also_emailed' => 'We also sent this message to :email.',
        'email_button' => 'Open your inbox',
    ],

    'applications' => [
        'title' => 'My applications',
        'intro' => 'Where each application stands. We update it as soon as something changes.',
        'empty' => 'You have no applications yet.',
        'general' => 'NOBARI Talent Network',
        'applied_on' => 'Sent :date',
        'track' => 'Progress',
        'step_done' => '(reached)',
        'step_open' => '(not yet)',
        'step_current' => '(where it is now)',
        'step_skipped' => '(not reached)',
        'decision' => 'Decision',
        'history' => 'How your application moved',
        'moves' => '{1} 1 step|[2,*] :count steps',
    ],

    // What candidates see instead of the recruiters' internal statuses.
    'progress' => [
        'received' => [
            'label' => 'Received',
            'text' => 'We have your application. Our team reviews every profile personally.',
        ],
        'in_review' => [
            'label' => 'In review',
            'text' => 'Our team is looking at your profile and CV for this role.',
        ],
        'shortlisted' => [
            'label' => 'Shortlisted',
            'text' => 'Good news: you are on our shortlist. We will contact you about the next steps.',
        ],
        'assessment' => [
            'label' => 'Assessment',
            'text' => 'You are invited to an assessment. Please check your email for the details.',
        ],
        'interview' => [
            'label' => 'Interview',
            'text' => 'You are at the interview stage. Please check your email for the details.',
        ],
        'offer' => [
            'label' => 'Successful',
            'text' => 'Congratulations: we have selected you for this role. We will be in touch by email.',
        ],
        'closed' => [
            'label' => 'Not taken further',
            'text' => 'We did not take this application further. This is about this role only: your profile stays in our Talent Network.',
        ],
        'talent_pool' => [
            'label' => 'In the Talent Network',
            'text' => 'Not this role, but we keep your profile for future roles that match.',
        ],
        'withdrawn' => [
            'label' => 'Withdrawn',
            'text' => 'This application was withdrawn.',
        ],
    ],

    'apply' => [
        'quick' => 'Quick apply with my profile',
        'quick_note' => 'Already in the Talent Network? Log in and apply with your saved profile and CV.',
        'title' => 'Apply: :title',
        'what_we_send' => 'We will send your saved profile',
        'check_profile' => 'Is everything up to date? Check before you apply:',
        'consent' => 'I agree that NOBARI Pro Services uses my profile and CV to consider me for :title, as described in the',
        'consent_required' => 'Please agree so we can consider you for this role.',
        'button' => 'Send my application',
        'done' => 'Your application for :title is sent. We have emailed you a confirmation.',
        'about_role' => 'About the role',
        'see_role' => 'Read the full role',
        'state' => [
            'applied' => [
                'heading' => 'You have already applied',
                'text' => 'Your application for this role is with us. You can follow it under My applications.',
            ],
            'closed' => [
                'heading' => 'This role is closed',
                'text' => 'Applications for this role are no longer open. Have a look at our other open roles.',
            ],
            'no_cv' => [
                'heading' => 'Add your CV first',
                'text' => 'Quick apply sends your CV with your profile. Upload a CV, then come back to this role.',
            ],
        ],
    ],

    'profile' => [
        'title' => 'My profile',
        'intro' => 'The details recruiters see. Changes are saved straight away.',
        'email_note' => 'Your login. To change it, please contact us.',
        'german_help' => 'On the European scale (A1 to C2). Many of our roles in Germany ask for German.',
        'save' => 'Save changes',
        'saved' => 'Your profile is saved.',
    ],

    'background' => [
        'title' => 'Education & experience',
        'intro' => 'Your qualifications and work history, as recruiters see them. Add, change or remove entries, then save.',
        'save' => 'Save changes',
        'saved' => 'Your education and experience are saved.',
        'scan_pending' => 'Getting your CV ready to copy from. It appears beside the form in a moment.',
        'scan_failed' => 'We could not prepare your CV to copy from. You can still fill in the form yourself.',
        'scan_ready' => 'Your CV is beside the form: click a field, then click a part of your CV to fill it in.',
    ],

    'cv' => [
        'title' => 'My CV',
        'intro' => 'Recruiters always see your newest CV. Earlier versions are kept in your history.',
        'current' => 'Current CV',
        'uploaded' => 'Uploaded :date',
        'download' => 'Download',
        'none' => 'You have no CV on file.',
        'replace' => 'Replace with a new CV',
        'upload' => 'Upload your CV',
        'help' => 'PDF only, up to :size MB.',
        'uploading' => 'Uploading…',
        'save' => 'Save new CV',
        'saved' => 'Your new CV is saved. Recruiters now see this one.',
        'history' => 'Earlier versions',
        'history_intro' => 'CVs you replaced. We keep them with your profile until you delete your account.',
        'history_empty' => 'No earlier versions yet.',
        'unnamed' => 'CV',
        'replaced_on' => 'Replaced :date',
    ],

    'security' => [
        'title' => 'Security',
        'intro' => 'Your password and, if you like, a second step when you log in.',
        'password_title' => 'Change your password',
        'password_button' => 'Change password',
        'password_changed' => 'Your password is changed. Other devices have been logged out.',
        'two_factor_title' => 'Two-step login',
        'two_factor_state' => [
            'off' => 'Off',
            'setup' => 'Setting up',
            'on' => 'On',
        ],
        'two_factor_intro' => 'Optional: after your password, also type a code from an authenticator app on your phone (such as Google Authenticator, Microsoft Authenticator or 1Password).',
        'scan' => 'Scan this QR code with your authenticator app, then type the 6-digit code it shows.',
        'qr_label' => 'QR code for your authenticator app',
        'secret' => 'Cannot scan? Enter this key in the app:',
        'confirm' => 'Confirm and switch on',
        'cancel' => 'Cancel',
        'recovery_title' => 'Save your recovery codes',
        'recovery_text' => 'If you lose your phone, each of these codes lets you log in once. Keep them somewhere safe: they are not shown again.',
        'turn_on' => 'Switch on two-step login',
        'turn_off' => 'Switch off two-step login',
        'new_codes' => 'Make new recovery codes',
    ],

    'data' => [
        'title' => 'My data',
        'intro' => 'Get a copy of everything we hold about you, or delete your account.',
        'download_title' => 'Download my data',
        'download_text' => 'A ZIP file with your profile, skills, consents, applications and their progress, the emails we sent you, and your CVs (with earlier versions).',
        'download_button' => 'Download ZIP',
        'delete_title' => 'Delete my account',
        'delete_text' => 'Deletes your profile, all your CVs, your applications and your consents for good, and ends any application in progress. This cannot be undone.',
        'delete_confirm' => 'I understand that my account and all my data will be deleted for good.',
        'delete_confirm_required' => 'Please tick the box to confirm.',
        'delete_button' => 'Delete my account for good',
        'more' => 'How we handle your data:',
    ],

];
