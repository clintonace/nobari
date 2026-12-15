<?php

use App\Filament\Resources\EmailLogs\EmailLogResource;
use App\Filament\Resources\EmailLogs\Pages\ListEmailLogs;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Mail\EmailTemplateTestMail;
use App\Models\EmailLog;
use App\Models\EmailTemplate;
use App\Support\AdminRole;
use App\Support\Email\EmailStatus;
use App\Support\Email\EmailTemplateKey;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(fn () => $this->seed(EmailTemplateSeeder::class));

function template(EmailTemplateKey $key = EmailTemplateKey::CandidateAcknowledgement): EmailTemplate
{
    return EmailTemplate::where('key', $key)->sole();
}

describe('access', function () {
    it('lets recruiters and super admins manage email templates and see the log', function (AdminRole $role) {
        $this->actingAs(staffUser($role));

        $this->get(EmailTemplateResource::getUrl('index'))->assertOk()->assertSee(EmailTemplateKey::RecruiterAlert->label());
        $this->get(EmailTemplateResource::getUrl('edit', ['record' => template()]))->assertOk();
        $this->get(EmailLogResource::getUrl('index'))->assertOk();
    })->with([AdminRole::Recruiter, AdminRole::SuperAdmin]);

    it('keeps content editors out', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        $this->get(EmailTemplateResource::getUrl('index'))->assertForbidden();
        $this->get(EmailTemplateResource::getUrl('edit', ['record' => template()]))->assertForbidden();
        $this->get(EmailLogResource::getUrl('index'))->assertForbidden();
    });

    it('has one template per email: none to create or delete', function () {
        expect(EmailTemplateResource::hasPage('create'))->toBeFalse()
            ->and(EmailTemplate::count())->toBe(count(EmailTemplateKey::cases()));
    });
});

describe('editing a template', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::Recruiter)));

    it('saves both languages', function () {
        Livewire::test(EditEmailTemplate::class, ['record' => template()->id])
            ->fillForm([
                'subject.en' => 'Thanks, {first_name}',
                'subject.de' => 'Danke, {first_name}',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(template()->text('subject', 'en'))->toBe('Thanks, {first_name}')
            ->and(template()->text('subject', 'de'))->toBe('Danke, {first_name}');
    });

    it('rejects placeholders the email does not have', function () {
        Livewire::test(EditEmailTemplate::class, ['record' => template()->id])
            ->fillForm(['body.de' => 'Hallo {firstname}, hier: {verify_link}'])
            ->call('save')
            ->assertHasFormErrors(['body.de']);

        expect(template()->text('body', 'de'))->not->toContain('{firstname}');
    });

    it('needs the English text', function () {
        Livewire::test(EditEmailTemplate::class, ['record' => template()->id])
            ->fillForm(['subject.en' => '', 'body.en' => ''])
            ->call('save')
            ->assertHasFormErrors(['subject.en' => 'required', 'body.en' => 'required']);
    });

    it('sends a test of the saved version to the signed-in user', function () {
        Mail::fake();
        $user = auth()->user();

        Livewire::test(EditEmailTemplate::class, ['record' => template(EmailTemplateKey::RecruiterAlert)->id])
            ->callAction('sendTest', data: ['locale' => 'de'])
            ->assertNotified();

        Mail::assertQueued(EmailTemplateTestMail::class, fn ($mail) => $mail->hasTo($user->email)
            && $mail->locale === 'de'
            && $mail->key === EmailTemplateKey::RecruiterAlert);
        Mail::assertNothingSent();
    });

    it('fills a test email with example values', function () {
        (new EmailTemplateTestMail(EmailTemplateKey::RecruiterAlert))->locale('en')
            ->assertHasSubject('New submission: Ada Lovelace for Data Analyst');
    });
});

describe('the email log', function () {
    it('lists emails with their status, newest first', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));
        $sent = EmailLog::create(['template' => 'candidate_acknowledgement', 'mailable' => 'X', 'recipient' => 'ada@example.com', 'locale' => 'de', 'status' => EmailStatus::Sent]);
        $failed = EmailLog::create(['template' => 'contact_message', 'mailable' => 'X', 'recipient' => 'team@nobari.example', 'locale' => 'en', 'status' => EmailStatus::Failed, 'error' => 'SMTP down']);

        Livewire::test(ListEmailLogs::class)
            ->assertCanSeeTableRecords([$failed, $sent], inOrder: true)
            ->assertSee(__('admin.email_logs.templates.contact_message'))
            ->filterTable('status', [EmailStatus::Failed->value])
            ->assertCanSeeTableRecords([$failed])
            ->assertCanNotSeeTableRecords([$sent]);

        expect(EmailLogResource::getNavigationBadge())->toBe('1');
    });
});

it('seeds the templates once, keeping edits', function () {
    // The German defaults are ours, so they start approved.
    expect(template()->translationStatus('de')->value)->toBe('complete');

    $template = template();
    $template->setTranslation('subject', 'en', 'Edited')->save();

    $this->seed(EmailTemplateSeeder::class);

    expect(template()->text('subject', 'en'))->toBe('Edited');
});
