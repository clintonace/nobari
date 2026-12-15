<?php

/*
| Default text of the editable emails (Admin → Recruitment → Email templates).
| The EmailTemplateSeeder copies these into the database once; after that the
| admin's version is used. If a template row is missing, these are used.
|
| Placeholders in {curly braces} are filled in when the email is sent.
*/

return [

    'talent_verification_new' => [
        'subject' => 'Confirm your email for the NOBARI Talent Network',
        'body' => "Hello {first_name},\n\nThank you for your interest in NOBARI Pro Services. Please confirm your email address so we can activate your profile and review your details. After confirming, you can set a password for your NOBARI candidate account, where you can update your profile and CV, follow your applications and apply to new roles with one click.\n\nThis link works for {link_days} days. If you did not fill in our form, you can ignore this email: nothing is activated without your confirmation.\n\nIf the button does not work, copy this address into your browser:\n[{verify_link}]({verify_link})\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'Confirm my email',
    ],

    'talent_verification_existing' => [
        'subject' => 'Confirm the update to your NOBARI profile',
        'body' => "Hello {first_name},\n\nThis email address is already registered with us, so we have not created a second profile. Confirm with the button below and we will update your existing profile with the details you just sent.\n\nThis link works for {link_days} days. If you did not fill in our form, you can ignore this email: nothing is changed without your confirmation.\n\nIf the button does not work, copy this address into your browser:\n[{verify_link}]({verify_link})\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'Confirm and update my profile',
    ],

    'candidate_acknowledgement' => [
        'subject' => 'We have received your details',
        'body' => "Hello {first_name},\n\nThank you for confirming your email address. We have received your profile and CV for {role_title}.\n\nOur team reviews every submission personally. When a role matches your skills and experience, we will contact you. You do not need to do anything else for now.\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'See open roles',
    ],

    'recruiter_alert' => [
        'subject' => 'New submission: {candidate_name} for {role_title}',
        'body' => "A candidate has confirmed their email address.\n\n**Name:** {candidate_name}\n**Email:** {candidate_email}\n**For:** {role_title}\n\nOpen the profile in the admin to see their details and CV.",
        'button_label' => 'Open in the admin',
    ],

    // Recruitment (Phase 8). {message} is what the recruiter writes when sending.
    'shortlisted' => [
        'subject' => 'Good news about your application for {role_title}',
        'body' => "Hello {first_name},\n\nthank you for your interest in {role_title}. We have reviewed your profile and are pleased to tell you that you are on our shortlist.\n\n{message}\n\nWe will be in touch about the next steps. If you have any questions, simply reply to this email.\n\nKind regards,\nNOBARI Pro Services Ltd.",
    ],

    'assessment_invitation' => [
        'subject' => 'Invitation to an assessment: {role_title}',
        'body' => "Hello {first_name},\n\nas the next step for {role_title}, we would like to invite you to a short assessment.\n\n{message}\n\nPlease reply to this email to confirm, or to suggest another time if this one does not suit you.\n\nKind regards,\nNOBARI Pro Services Ltd.",
    ],

    'interview_invitation' => [
        'subject' => 'Invitation to an interview: {role_title}',
        'body' => "Hello {first_name},\n\nwe would like to get to know you better and invite you to an interview for {role_title}.\n\n{message}\n\nPlease reply to this email to confirm, or to suggest another time if this one does not suit you.\n\nKind regards,\nNOBARI Pro Services Ltd.",
    ],

    'outcome_selected' => [
        'subject' => 'Your application for {role_title}',
        'body' => "Hello {first_name},\n\nwe are delighted to tell you that we have selected you for {role_title}. Congratulations!\n\n{message}\n\nKind regards,\nNOBARI Pro Services Ltd.",
    ],

    'outcome_not_selected' => [
        'subject' => 'Your application for {role_title}',
        'body' => "Hello {first_name},\n\nthank you for your interest in {role_title} and for the time you have given us. After careful consideration we have decided not to take your application further for this role.\n\n{message}\n\nThis decision is about this role only. We wish you every success.\n\nKind regards,\nNOBARI Pro Services Ltd.",
    ],

    'outcome_talent_pool' => [
        'subject' => 'Your profile in the NOBARI Talent Network',
        'body' => "Hello {first_name},\n\nthank you for your interest in {role_title}. This time we have not been able to offer you the role, but your profile impressed us and we would like to keep it in the NOBARI Talent Network for future roles.\n\n{message}\n\nWe will contact you when a suitable opportunity comes up.\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'See open roles',
    ],

    'consent_reminder' => [
        'subject' => 'Do you want to stay in the NOBARI Talent Network?',
        'body' => "Hello {first_name},\n\nyou agreed that we keep your profile in the NOBARI Talent Network. This consent ends on {expiry_date}. After that we remove your personal details and CV.\n\nIf you would like us to keep your profile for another {months} months and contact you about suitable opportunities, click the button below and confirm on the page that opens. If you do nothing, your data is removed after {expiry_date}.\n\nIf the button does not work, copy this address into your browser:\n[{renew_link}]({renew_link})\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'Keep my profile',
    ],

    // Candidate dashboard (Phase 11). Sent when a candidate asks to set or reset their password.
    'account_password' => [
        'subject' => 'Set your password for your NOBARI account',
        'body' => "Hello {first_name},\n\nwe received a request to set or reset the password for your NOBARI candidate account. Click the button below to choose a password. The link works for {link_minutes} minutes.\n\nIf you did not ask for this, you can ignore this email: your password stays as it is.\n\nIf the button does not work, copy this address into your browser:\n[{password_link}]({password_link})\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'Set my password',
    ],

    // Sent by `talent:job-alerts` to candidates who switched on job alerts. {roles} lists the new roles.
    'job_alert' => [
        'subject' => 'New roles that match your profile',
        'body' => "Hello {first_name},\n\nwe have published new roles that match your field or skills:\n\n{roles}\n\nIf one interests you, log in to your account and apply with your saved profile in one click.\n\nYou receive these emails because you switched on job alerts. You can change this in your account ({alerts_link}) or stop them here: {unsubscribe_link}\n\nKind regards,\nNOBARI Pro Services Ltd.",
        'button_label' => 'See all open roles',
    ],

    // {role_title} when the candidate did not apply for a specific role.
    'no_role' => 'the NOBARI Talent Network',

];
