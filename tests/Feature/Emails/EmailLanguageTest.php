<?php

use App\Mail\CandidateAcknowledgementMail;
use App\Mail\CandidateVerificationMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Candidate;
use App\Models\EmailTemplate;
use App\Models\JobRole;
use App\Services\TalentRegistrar;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\RegistrationOutcome;
use Database\Seeders\EmailTemplateSeeder;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => $this->seed(EmailTemplateSeeder::class));

it('writes to the candidate in the language they chose', function (string $locale) {
    Mail::fake();
    $candidate = Candidate::factory()->create(['name' => 'Ada Lovelace', 'preferred_locale' => $locale]);

    app(TalentRegistrar::class)->confirm($candidate);

    Mail::assertQueued(CandidateAcknowledgementMail::class, function (CandidateAcknowledgementMail $mail) use ($locale) {
        $mail->locale($locale);
        $mail->assertHasSubject(__('email_templates.candidate_acknowledgement.subject', [], $locale));
        $mail->assertSeeInHtml(__('email_templates.candidate_acknowledgement.button_label', [], $locale));
        $mail->assertSeeInHtml('/'.$locale.'/'.trans('routes.careers', [], $locale));

        return $mail->locale === $locale;
    });
})->with('locales');

it('sends the confirmation email in the chosen language', function () {
    $mail = (new CandidateVerificationMail(Candidate::factory()->create(['name' => 'Ada']), RegistrationOutcome::Created))->locale('de');

    $mail->assertHasSubject('Bestätigen Sie Ihre E-Mail-Adresse für das NOBARI Talent-Netzwerk');
    $mail->assertSeeInHtml('Hallo Ada,');
    $mail->assertSeeInText('Dieser Link gilt 7 Tage.');
    $mail->assertDontSeeInHtml('Thank you');
});

it('names the role in the candidate\'s language', function () {
    $role = JobRole::factory()->create(['title' => ['en' => 'Data Analyst', 'de' => 'Datenanalyst:in']]);
    $candidate = Candidate::factory()->create(['preferred_locale' => 'de']);
    $candidate->applications()->create(['job_role_id' => $role->id, 'role_title' => 'Data Analyst', 'status' => 'received', 'applied_at' => now()]);

    (new CandidateAcknowledgementMail($candidate))->locale('de')->assertSeeInHtml('für Datenanalyst:in erhalten');
    (new CandidateAcknowledgementMail($candidate))->locale('en')->assertSeeInHtml('for Data Analyst.');
});

it('says "Talent Network" when no role was chosen', function () {
    $candidate = Candidate::factory()->create();

    (new CandidateAcknowledgementMail($candidate))->locale('de')->assertSeeInHtml('für das NOBARI Talent-Netzwerk erhalten');
});

it('writes to the team in English', function () {
    Mail::fake();

    app(TalentRegistrar::class)->confirm(Candidate::factory()->create(['name' => 'Ada Lovelace', 'preferred_locale' => 'de']));

    Mail::assertQueued(RecruiterAlertMail::class, function (RecruiterAlertMail $mail) {
        $mail->assertHasSubject('New submission: Ada Lovelace for the NOBARI Talent Network');
        $mail->assertSeeInHtml('/admin/candidates/');

        return $mail->locale === 'en';
    });
});

it('uses the text edited in the admin', function () {
    $template = EmailTemplate::where('key', EmailTemplateKey::CandidateAcknowledgement)->sole();
    $template->setTranslation('subject', 'de', 'Danke, {first_name}!')->save();

    (new CandidateAcknowledgementMail(Candidate::factory()->create(['name' => 'Ada King'])))->locale('de')
        ->assertHasSubject('Danke, Ada!');
});

it('falls back to English when the German text is empty', function () {
    $template = EmailTemplate::where('key', EmailTemplateKey::CandidateAcknowledgement)->sole();
    $template->forgetTranslation('subject', 'de')->save();

    (new CandidateAcknowledgementMail(Candidate::factory()->create()))->locale('de')
        ->assertHasSubject('We have received your details');
});

it('falls back to the default text when a template is missing', function () {
    EmailTemplate::query()->delete();

    (new CandidateAcknowledgementMail(Candidate::factory()->create()))->locale('de')
        ->assertHasSubject(__('email_templates.candidate_acknowledgement.subject', [], 'de'));
});
