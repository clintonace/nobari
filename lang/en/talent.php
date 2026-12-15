<?php

/*
| Talent Network: the 3-step registration form, its pages and labels.
| Consent wording: when you change consent.* here, change the version in
| config/talent.php too (every consent record stores the version agreed to).
*/

return [

    'steps' => [
        'about' => 'About you',
        'experience' => 'Experience & skills',
        'submit' => 'CV, consent & submit',
        'education' => 'Education',
        'work' => 'Work experience',
    ],
    'step_counter' => 'Step :current / :total',
    'progress_label' => 'Form progress',
    'draft_note' => 'Your answers are saved on this device until you submit.',

    'fields' => [
        'role' => 'Role you are applying for',
        'name' => 'Full name',
        'email' => 'Email address',
        'phoneCountry' => 'Country calling code',
        'phone' => 'Phone number',
        'country' => 'Country you live in',
        'city' => 'City',
        'preferredLocale' => 'Language for our emails',
        'discipline' => 'Main field',
        'jobTitle' => 'Current or most recent job title',
        'experience' => 'Experience',
        'skills' => 'Skills',
        'skill' => 'skill',
        'preferredRole' => 'Role you are looking for',
        'arrangement' => 'Preferred way of working',
        'availability' => 'Available to start',
        'linkedin' => 'LinkedIn profile',
        'portfolio' => 'Portfolio or website',
        'statement' => 'Anything else we should know?',
        'cv' => 'Your CV',
        'consentApplication' => 'consent to assess your application',
        'consentTalentPool' => 'consent to join the Talent Network',
    ],

    'optional' => 'optional',
    'choose' => 'Please choose',
    'no_role' => 'No specific role: join the Talent Network',
    'applying_for' => 'You are applying for: :role',
    'phone_placeholder' => '151 23456789',
    'phone_help' => 'Choose the country code, then type your number. You can also type it with + and the country code.',
    'preferred_role_placeholder' => 'For example: Data Analyst',
    'skills_help' => 'Type to see suggestions. Press Enter to add a skill. Up to :max skills.',
    'skills_placeholder' => 'For example: SQL, Power BI, Python',
    'skills_chosen' => 'Your skills',
    'skills_suggestions' => 'Suggested skills',
    'add_skill' => 'Add skill',
    'remove_skill' => 'Remove :skill',
    'statement_placeholder' => 'Your motivation, notice period, visa status or anything else that helps us.',

    'cv_drop' => 'Choose your CV or drop it here',
    'cv_replace' => 'choose another file to replace it',
    'cv_help' => 'PDF only, max :size MB. Stored privately, never public.',
    'cv_uploading' => 'Uploading your CV',

    // CV autofill (Phase 7), at the top of step 1.
    'autofill' => [
        'title' => 'Upload your CV to fill this form automatically, or fill it in manually.',
        'help' => 'PDF only, max :size MB. Your CV is read automatically and only kept if you submit the form.',
        'uploading' => 'Uploading your CV',
        'progress_label' => 'Reading your CV',
        'stages' => [
            'queued' => 'Getting ready to read your CV…',
            'reading' => 'Reading your CV…',
            'analysing' => 'Filling in the form from your CV…',
        ],
        'wait' => 'This takes up to :seconds seconds. You can keep filling in the form in the meantime.',
        'still_reading' => 'We are still reading your CV. Empty fields will be filled in when it is done.',
        'done' => '{0} We could not find details to fill in. Please fill in the form yourself.|{1} We filled in 1 field from your CV. Please check it.|[2,*] We filled in :count fields from your CV. Please check them.',
        'partial' => 'We read your contact details, but not the rest of your CV. Please fill in the other fields yourself.',
        'failures' => [
            'no_text' => 'Your CV looks like a scanned image, so we could not read it. Please fill in the form yourself.',
            'unreadable' => 'We could not open your CV to read it. Please fill in the form yourself.',
            'timeout' => 'Reading your CV is taking longer than usual. Please fill in the form yourself.',
            'busy' => 'Automatic reading is paused for a few minutes. Please fill in the form yourself.',
            'failed' => 'Automatic reading is not available right now. Please fill in the form yourself.',
        ],
        'missing' => 'Still to fill in on this step: :fields.',
        'kept' => 'Your CV (:name) is attached to your application. You do not need to upload it again.',
        'replace' => 'Use another CV',
        'remove' => 'Remove CV',
        'from_start' => 'uploaded at the start of the form · choose another file to replace it',
    ],

    // How the form is filled in (Phase 9), at the top of step 1.
    'fill' => [
        'legend' => 'How would you like to fill in the form?',
        'methods' => [
            'ai' => [
                'title' => 'Fill with AI',
                'help' => 'Upload your CV and we fill in the form for you. You check the answers.',
            ],
            'scanner' => [
                'title' => 'Scan my CV and copy',
                'help' => 'See your CV next to the form and copy parts of it into the fields.',
            ],
            'manual' => [
                'title' => 'Fill in manually',
                'help' => 'Type your answers yourself. You add your CV at the end.',
            ],
        ],
        'switch_note' => 'You can switch at any time. Your answers stay.',
    ],

    // CV scanner and copy panel (Phase 9).
    'scanner' => [
        'title' => 'Upload your CV to see it next to the form and copy from it.',
        'help' => 'PDF only, max :size MB. Your CV is only kept if you submit the form.',
        'scanning' => 'Scanning your CV…',
        'scanning_wait' => 'This usually takes a few seconds. A scanned paper CV takes a little longer.',
        'ready' => 'Your CV is ready. Copy from it into the form.',
        'failures' => [
            'password_protected' => 'Your CV is protected with a password, so we cannot show it. Save it without a password and upload it again, or choose another way to fill in the form.',
            'unreadable' => 'We could not open your CV to show it.',
            'timeout' => 'Scanning your CV is taking longer than usual.',
            'busy' => 'Scanning is paused for a few minutes.',
            'failed' => 'Scanning is not available right now.',
        ],
        'failure_help' => 'Your CV is still attached to your application. You can try again, fill with AI or fill in the form yourself.',
        'try_again' => 'Try again',
        'panel_title' => 'Your CV',
        'view_cv' => 'View CV',
        'close' => 'Close',
        'views' => 'Show your CV as',
        'page_view' => 'Page view',
        'text_view' => 'Text view',
        'hint' => 'Click a field in the form, then click a part of your CV to fill it in. With no field selected, clicking a part copies it.',
        'target' => 'Filling in: :field',
        'ocr_note' => 'Your CV is a scanned image, so its text was read automatically. Please check what you copy.',
        'detected' => 'Found in your CV',
        'use' => [
            'email' => 'Use :value as your email address',
            'phone' => 'Use :value as your phone number',
            'linkedin' => 'Use :value as your LinkedIn profile',
        ],
        'copy' => 'Copy',
        'copy_label' => 'Copy: :text',
        'copy_section' => 'Copy section',
        'copy_section_label' => 'Copy the section :section',
        'copied' => 'Copied',
        'filled' => 'Filled in: :field',
        'page_alt' => 'Page :number of :total of your CV',
        'no_section' => 'Top of your CV',
        'empty' => 'We found no text in your CV, but you can still look at it here.',
    ],

    'consent' => [
        'legend' => 'Your consent',
        'application' => 'I agree that NOBARI Pro Services Ltd. processes my details and CV to assess my application for :role. My data is deleted :months months after the process ends. See the :privacy.',
        'talent_pool' => 'Keep my profile in the NOBARI Talent Network for :months months and contact me about suitable opportunities. I can withdraw this at any time. See the :privacy.',
    ],

    'back' => 'Back',
    // Phase 11 addition: steps 1-3 register; two ways to submit on step 3.
    'register_note' => 'Only steps 1 to 3 are needed to register. Steps 4 and 5 (education and work experience) are optional: fill them in now, or later in your account.',
    'submit_continue' => 'Submit and continue',
    'submit_later' => 'Submit and finish later',
    'submit_choice' => 'Both buttons register you. Continue to add your education and work experience now, or finish and add them later in your account.',
    'continue' => 'Continue',
    'submit' => 'Submit',
    'working' => 'One moment…',

    'errors' => [
        'cv_required' => 'Please choose your CV.',
        'cv_type' => 'Please upload your CV as a PDF file (PDF only, max :size MB).',
        'cv_size' => 'Your CV is too large: PDF only, max :size MB.',
        'cv_virus' => 'We could not accept this file: our virus check found something harmful in it. Please upload a clean copy of your CV.',
        'cv_unchecked' => 'We cannot check files for viruses right now. Please try again in a few minutes.',
        'phone' => 'Please enter a valid phone number for the chosen country.',
        'country' => 'Please choose a country from the list.',
        'linkedin' => 'Please enter a link to linkedin.com.',
        'skills_max' => 'You can add up to :max skills.',
        'throttled' => 'Too many submissions from your connection. Please try again in :minutes minutes.',
        'turnstile' => 'We could not confirm you are human. Please try again.',
    ],

    'next' => [
        'heading' => 'What happens next',
        'confirm' => 'Confirm your email address with the link we send you.',
        'review' => 'Our team reviews your profile and CV.',
        'contact' => 'We contact you when a role matches your skills.',
    ],

    // Education and work experience (Phase 11 addition): optional steps 4 and 5
    // after Submit, and the dashboard's "Education & experience" page.
    'background' => [
        'scan_pending' => 'Getting your CV ready to copy from. It appears beside the form in a moment.',
        'registered_title' => 'You are registered. Please check your email to confirm your address.',
        'registered_text' => 'Want to tell recruiters more? Add your qualifications and work experience below. Both steps are optional and you can change them later in your account.',
        'optional_note' => 'Optional: add as much or as little as you like.',
        'skip' => 'Skip this step',
        'skip_finish' => 'Skip and finish',
        'save_continue' => 'Save and continue',
        'finish' => 'Save and finish',
        'remove' => 'Remove',
        'present' => 'today',
        'max' => 'You can add up to :max entries.',
        'educations' => [
            'title' => 'Education',
            'intro' => 'Your degrees, diplomas and other qualifications, newest first.',
            'item' => 'Qualification :number',
            'add' => 'Add a qualification',
            'empty' => 'No qualifications added.',
        ],
        'experiences' => [
            'title' => 'Work experience',
            'intro' => 'The jobs you have had, newest first.',
            'item' => 'Job :number',
            'add' => 'Add a job',
            'empty' => 'No work experience added.',
        ],
        'fields' => [
            'qualification' => 'Qualification',
            'field' => 'Field of study',
            'institution' => 'School or university',
            'country' => 'Country',
            'startYear' => 'Start year',
            'endYear' => 'Year finished (or expected)',
            'jobTitle' => 'Job title',
            'employer' => 'Employer',
            'location' => 'Location',
            'start' => 'Started',
            'end' => 'Ended',
            'current' => 'I work here now',
            'description' => 'What you did',
        ],
        'placeholders' => [
            'qualification' => 'For example: BSc, Master\'s degree, IHK certificate',
            'field' => 'For example: Computer Science',
            'institution' => 'For example: TU Berlin',
            'location' => 'City, country',
            'description' => 'Your main tasks and results, in a few lines.',
        ],
        'errors' => [
            'end_before_start' => 'The end cannot be before the start.',
            'end_required' => 'Please add when this job ended, or tick “I work here now”.',
            'future' => 'This date cannot be in the future.',
        ],
    ],

    'thanks' => [
        'sent' => 'We have sent an email with a confirmation link. Open it within :days days to confirm your address: your profile is only active after that.',
        'missing' => 'No email after a few minutes? Check your spam folder, or fill in the form again to get a new link.',
        'missing_resend' => 'No email after a few minutes? Check your spam folder, or send it again.',
        'resend' => 'Resend the email',
        'resend_sent' => 'Done. If your address still needs confirming, a new email is on its way. It can take a few minutes.',
        'resend_wait' => '{1} You can ask again in :seconds second.|[2,*] You can ask again in :seconds seconds.',
        'resend_limit' => '{1} You have asked for the email several times. Try again in :minutes minute.|[2,*] You have asked for the email several times. Try again in :minutes minutes.',
        'later' => 'You can add or change your education and work experience at any time in your account.',
        'roles' => 'See open roles',
        'home' => 'Back to the homepage',
    ],

    'confirmed' => [
        'activated' => [
            'heading' => 'Your email is confirmed',
            'text' => 'Thank you. Your profile is now active and our team can review it. We will contact you when a role matches your skills.',
        ],
        'updated' => [
            'heading' => 'Your profile is updated',
            'text' => 'Thank you. We have applied the details you sent us to your existing profile.',
        ],
        'already' => [
            'heading' => 'Already confirmed',
            'text' => 'This email address was already confirmed. There is nothing else to do.',
        ],
        'invalid' => [
            'heading' => 'This link is not valid',
            'text' => 'The link has expired (links work for :days days) or is incomplete. Fill in the form again with the same email address and we will send you a new link: your details are not duplicated.',
        ],
        'form' => 'Go to the form',
    ],

    'disciplines' => [
        'data_management' => 'Data Processing & Management',
        'data_analysis' => 'Data Analysis',
        'digital_solutions' => 'Digital Solutions',
        'ai' => 'Artificial Intelligence',
        'other' => 'Something else',
    ],

    'experience_levels' => [
        'student' => 'Student or trainee',
        'entry' => 'Less than 1 year',
        'junior' => '1–3 years',
        'mid' => '3–5 years',
        'senior' => '5–10 years',
        'lead' => 'More than 10 years',
    ],

    'availability_options' => [
        'immediately' => 'Immediately',
        'two_weeks' => 'Within 2 weeks',
        'one_month' => 'Within 1 month',
        'three_months' => 'Within 3 months',
        'later' => 'Later than 3 months',
    ],

    'work_preferences' => [
        'remote' => 'Remote',
        'hybrid' => 'Hybrid',
        'on_site' => 'On-site',
        'any' => 'Open to any',
    ],

    // "Keep my profile" page, from the consent reminder email (Phase 8).
    'renew' => [
        'ready' => [
            'heading' => 'Keep your profile in the NOBARI Talent Network',
            'text' => 'Your consent for us to keep your profile ends on :date. After that we remove your personal details and CV.',
            'consent' => 'By clicking the button you agree that we keep your profile for another :months months and contact you about suitable opportunities. You can withdraw this at any time. See our',
        ],
        'renewed' => [
            'heading' => 'Thank you, your profile stays with us',
            'text' => 'We keep your profile until :date. You do not need to do anything else.',
        ],
        'invalid' => [
            'heading' => 'This link is not valid',
            'text' => 'The link has expired, was already used, or is incomplete. If you want to stay in the Talent Network, fill in our form again or write to us.',
        ],
        'button' => 'Keep my profile for :months months',
        'not_now' => 'Not now',
        'privacy' => 'privacy policy',
    ],

    'candidate_status' => [
        'pending' => 'Awaiting email confirmation',
        'active' => 'Active',
        'anonymised' => 'Anonymised',
    ],

    'application_status' => [
        'new' => 'New',
        'received' => 'Received',
        'under_review' => 'Under review',
        'shortlisted' => 'Shortlisted',
        'assessment' => 'Assessment',
        'interview' => 'Interview',
        'selected' => 'Selected',
        'not_selected' => 'Not selected',
        'talent_pool' => 'Talent pool',
        'withdrawn' => 'Withdrawn',
    ],

];
