<?php

use App\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Mail\RecruitmentMail;
use App\Mail\TemplatedMail;
use App\Models\EmailTemplate;
use App\Models\JobRole;
use App\Services\Recruitment\RecruitmentMailer;
use App\Services\Recruitment\RecruitmentRefused;
use App\Settings\SiteSettings;
use App\Support\AdminRole;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\ApplicationStatus;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(EmailTemplateSeeder::class));

it('has a template for every recruitment email, in English and German', function (EmailTemplateKey $key) {
    $template = EmailTemplate::query()->where('key', $key)->sole();

    foreach (['en', 'de'] as $locale) {
        expect($template->text('subject', $locale))->not->toBeEmpty()
            ->and($template->text('body', $locale))->toContain('{first_name}');
    }

    if ($key->needsMessage()) {
        expect($template->text('body', 'en'))->toContain('{message}')
            ->and($template->text('body', 'de'))->toContain('{message}');
    }
})->with(fn () => [...EmailTemplateKey::recruitment(), EmailTemplateKey::ConsentReminder]);

it('fills in the name, the role and the message, in the candidate\'s language', function () {
    $role = JobRole::factory()->create(['title' => ['en' => 'Data Analyst', 'de' => 'Datenanalyst:in']]);
    $application = recruitmentApplication(ApplicationStatus::Interview, ['name' => 'Ada Lovelace'], $role);

    $mail = (new RecruitmentMail($application->candidate, $application, EmailTemplateKey::InterviewInvitation, "Tuesday, 10:00\nVideo: https://meet.example.com/abc?x=1&y=2."))->locale('de');
    $html = $mail->render();

    expect($mail->renderedSubject())->toBe('Einladung zum Vorstellungsgespräch: Datenanalyst:in')
        ->and($html)->toContain('Hallo Ada')
        ->and($html)->toContain('Tuesday, 10:00<br>')
        ->and($html)->toContain('<a href="https://meet.example.com/abc?x=1&amp;y=2">https://meet.example.com/abc?x=1&amp;y=2</a>.');
});

it('calls a general application "the NOBARI Talent Network"', function () {
    $application = recruitmentApplication(ApplicationStatus::Shortlisted);

    $mail = (new RecruitmentMail($application->candidate, $application, EmailTemplateKey::Shortlisted))->locale('en');

    expect($mail->renderedSubject())->toBe('Good news about your application for the NOBARI Talent Network');
});

it('treats the recruiter\'s message as text: no HTML, no Markdown', function () {
    $application = recruitmentApplication(ApplicationStatus::Interview);

    $html = (new RecruitmentMail($application->candidate, $application, EmailTemplateKey::InterviewInvitation, '<script>alert(1)</script> **bold** [x](javascript:alert(1)) <a href="https://evil.example">hi</a>'))
        ->locale('en')
        ->render();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;')
        ->and($html)->toContain('**bold**')
        ->and($html)->not->toContain('href="javascript')
        ->and($html)->not->toContain('<a href="https://evil.example">');
});

it('makes only http and https addresses clickable', function () {
    expect(TemplatedMail::richHtml('see http://a.example/x, ftp://b.example and https://c.example/(y)'))
        ->toBe('see <a href="http://a.example/x">http://a.example/x</a>, ftp://b.example and <a href="https://c.example/(y">https://c.example/(y</a>)');
});

it('sends replies to the Talent Network address', function () {
    $settings = app(SiteSettings::class);
    $settings->routing_emails = array_merge($settings->routing_emails ?? [], ['talent_network' => 'talent@nobari.example']);
    $settings->save();
    $application = recruitmentApplication(ApplicationStatus::Shortlisted);

    $mail = new RecruitmentMail($application->candidate, $application, EmailTemplateKey::Shortlisted);

    expect($mail->hasReplyTo('talent@nobari.example'))->toBeTrue();
});

it('has a button only for "kept in the Talent Network"', function () {
    $pool = recruitmentApplication(ApplicationStatus::TalentPool);
    $selected = recruitmentApplication(ApplicationStatus::Selected);

    $poolHtml = (new RecruitmentMail($pool->candidate, $pool, EmailTemplateKey::OutcomeTalentPool))->locale('en')->render();
    $selectedHtml = (new RecruitmentMail($selected->candidate, $selected, EmailTemplateKey::OutcomeSelected))->locale('en')->render();

    expect($poolHtml)->toContain('See open roles')->toContain('/en/careers')
        ->and($selectedHtml)->not->toContain('class="button');
});

describe('the mailer', function () {
    beforeEach(fn () => Mail::fake());

    it('queues the email through the email log', function () {
        $application = recruitmentApplication(ApplicationStatus::Shortlisted, ['preferred_locale' => 'de']);

        $log = app(RecruitmentMailer::class)->send($application, EmailTemplateKey::Shortlisted);

        expect($log)->template->toBe('shortlisted')->locale->toBe('de')->candidate_id->toBe($application->candidate_id);
        Mail::assertQueued(RecruitmentMail::class);
        Mail::assertNothingSent();
    });

    it('skips unconfirmed and anonymised candidates', function () {
        $unconfirmed = recruitmentApplication(ApplicationStatus::New, ['email_verified_at' => null]);
        $anonymised = recruitmentApplication(ApplicationStatus::TalentPool, ['anonymised_at' => now()]);

        expect(app(RecruitmentMailer::class)->send($unconfirmed, EmailTemplateKey::Shortlisted))->toBeNull()
            ->and(app(RecruitmentMailer::class)->send($anonymised, EmailTemplateKey::Shortlisted))->toBeNull();
        Mail::assertNothingQueued();
    });

    it('refuses an invitation without a message, and emails that are not for recruitment', function () {
        $application = recruitmentApplication(ApplicationStatus::Interview);

        expect(fn () => app(RecruitmentMailer::class)->send($application, EmailTemplateKey::InterviewInvitation, '  '))
            ->toThrow(RecruitmentRefused::class)
            ->and(fn () => app(RecruitmentMailer::class)->send($application, EmailTemplateKey::CandidateAcknowledgement))
            ->toThrow(RecruitmentRefused::class);
    });
});

describe('editing the templates', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('keeps {message} in the invitations', function () {
        $template = EmailTemplate::query()->where('key', EmailTemplateKey::InterviewInvitation)->sole();

        Livewire::test(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
            ->fillForm(['body.en' => 'Hello {first_name}, see you soon.'])
            ->call('save')
            ->assertHasFormErrors(['body.en']);
    });

    it('asks for no button text where there is no button', function () {
        $shortlisted = EmailTemplate::query()->where('key', EmailTemplateKey::Shortlisted)->sole();
        $reminder = EmailTemplate::query()->where('key', EmailTemplateKey::ConsentReminder)->sole();

        Livewire::test(EditEmailTemplate::class, ['record' => $shortlisted->getRouteKey()])
            ->assertFormFieldHidden('button_label.en')
            ->fillForm(['subject.en' => 'Shortlisted for {role_title}'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditEmailTemplate::class, ['record' => $reminder->getRouteKey()])
            ->assertFormFieldVisible('button_label.en');
    });
});
