<?php

use App\Mail\CandidateVerificationMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Candidate;
use App\Models\EmailTemplate;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\RegistrationOutcome;

it('fills in the placeholders', function () {
    $candidate = Candidate::factory()->create(['name' => 'Ada Lovelace']);
    $mail = (new CandidateVerificationMail($candidate, RegistrationOutcome::Created))->locale('en');
    $html = $mail->render();

    expect($html)->toContain('Hello Ada,')
        ->toContain('This link works for 7 days.')
        ->toContain(e(url('/talent/verify/'.$candidate->id)))
        ->not->toContain('{first_name}')
        ->not->toMatch('/NBPH[A-F0-9]{12}X/');
});

it('treats what a candidate typed as plain text', function () {
    $candidate = Candidate::factory()->create([
        'name' => '<img src=x onerror=alert(1)> [click](https://evil.example) **Eve**',
        'email' => 'eve@example.com',
    ]);
    $mail = (new RecruiterAlertMail($candidate))->locale('en');
    $html = $mail->render();

    expect($html)->not->toContain('<img src=x')
        ->not->toContain('href="https://evil.example"')
        ->not->toContain('<strong>Eve</strong>')
        ->toContain('&lt;img src=x onerror=alert(1)&gt; [click](https://evil.example) **Eve**');

    // The plain-text part shows the name exactly as typed, without escaping.
    $mail->assertSeeInText('<img src=x onerror=alert(1)> [click](https://evil.example) **Eve**', false);
    $mail->assertDontSeeInText('\\[click\\]', false);
});

it('keeps the template\'s own formatting and line breaks', function () {
    $html = (new RecruiterAlertMail(Candidate::factory()->create(['name' => 'Ada'])))->locale('en')->render();

    expect($html)->toContain('<strong')
        ->toMatch('/Name:<\/strong> Ada\s*<br/');
});

it('uses the NOBARI email layout', function () {
    $html = (new CandidateVerificationMail(Candidate::factory()->create(), RegistrationOutcome::Created))->locale('en')->render();

    expect($html)->toContain('NOBARI<span class="tagline"')
        ->toContain('background-color: #0a0f1a')
        ->toContain('#0e7c66')
        ->toContain(e(__('ui.brand.legal_name')))
        ->not->toContain('backdrop-filter');
});

it('finds placeholders the email does not know', function () {
    expect(EmailTemplate::unknownPlaceholders(EmailTemplateKey::CandidateAcknowledgement, 'Hi {first_name}, {firstname} {verify_link}'))
        ->toBe(['{firstname}', '{verify_link}'])
        ->and(EmailTemplate::unknownPlaceholders(EmailTemplateKey::RecruiterAlert, '{candidate_name} {admin_link}'))
        ->toBe([]);
});
