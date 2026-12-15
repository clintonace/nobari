<?php

use App\Mail\CandidateAcknowledgementMail;
use App\Mail\CandidateVerificationMail;
use App\Mail\Concerns\LogsDelivery;
use App\Mail\ContactMessageMail;
use App\Mail\RecruiterAlertMail;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Services\TalentRegistrar;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Email\EmailStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

it('queues every email the site sends and logs its delivery', function (string $class) {
    $reflection = new ReflectionClass($class);

    expect($reflection->implementsInterface(ShouldQueue::class))->toBeTrue()
        ->and(in_array(LogsDelivery::class, class_uses_recursive($class), true))->toBeTrue();
})->with(fn () => collect(glob(dirname(__DIR__, 3).'/app/Mail/*.php'))
    ->map(fn (string $file) => 'App\\Mail\\'.basename($file, '.php'))
    ->reject(fn (string $class) => (new ReflectionClass($class))->isAbstract())
    ->values()
    ->all());

describe('nothing is sent inline', function () {
    beforeEach(function () {
        Storage::fake('cvs');
        Mail::fake();
    });

    it('queues the confirmation email when someone registers', function () {
        filledTalentForm(['preferredLocale' => 'de'])->call('submit')->assertHasNoErrors();

        Mail::assertQueued(CandidateVerificationMail::class, fn ($mail) => $mail->hasTo('ada@example.com') && $mail->locale === 'de');
        Mail::assertQueuedCount(1);
        Mail::assertNothingSent();
    });

    it('queues the acknowledgement and the team alert when the email is confirmed', function () {
        app(SiteSettings::class)->fill(['routing_emails' => [ContactTopic::TalentNetwork->value => 'talent@nobari.example']])->save();
        $candidate = Candidate::factory()->create(['preferred_locale' => 'de']);

        app(TalentRegistrar::class)->confirm($candidate);

        Mail::assertQueued(CandidateAcknowledgementMail::class, fn ($mail) => $mail->hasTo($candidate->email) && $mail->locale === 'de');
        Mail::assertQueued(RecruiterAlertMail::class, fn ($mail) => $mail->hasTo('talent@nobari.example') && $mail->locale === 'en');
        Mail::assertQueuedCount(2);
        Mail::assertNothingSent();
    });

    it('sends the team alert to the contact email when no Talent Network address is set', function () {
        $settings = app(SiteSettings::class);
        $settings->fill(['routing_emails' => []])->save();

        app(TalentRegistrar::class)->confirm(Candidate::factory()->create());

        Mail::assertQueued(RecruiterAlertMail::class, fn ($mail) => $mail->hasTo($settings->contact_email));
    });

    it('sends nothing more when the link is used again', function () {
        $candidate = Candidate::factory()->verified()->create();

        expect(app(TalentRegistrar::class)->confirm($candidate))->toBe('already');

        Mail::assertNothingOutgoing();
    });

    it('queues the contact form message', function () {
        $this->useLocale('en')->post(localizedPath('contact', 'en'), [
            'name' => 'Ada',
            'email' => 'ada@example.com',
            'topic' => ContactTopic::General->value,
            'message' => 'Hello there, I have a question.',
            'website' => '',
        ]);

        Mail::assertQueued(ContactMessageMail::class);
        Mail::assertNothingSent();
        expect(EmailLog::sole())->template->toBe(EmailLog::CONTACT)->candidate_id->toBeNull();
    });
});

it('keeps the email in the queue until a worker sends it', function () {
    // As in production: the database queue. "Stop the queue container" = no worker running.
    config(['queue.default' => 'database']);
    Storage::fake('cvs');

    filledTalentForm()->call('submit')->assertHasNoErrors();

    $log = EmailLog::sole();
    $transport = app('mailer')->getSymfonyTransport();

    // Phase 8: the CV is also read for the admin search, by a second job.
    expect(DB::table('jobs')->where('payload', 'like', '%SendQueuedMailable%')->count())->toBe(1)
        ->and($transport->messages())->toHaveCount(0)
        ->and($log->status)->toBe(EmailStatus::Queued);

    // "Start the queue container again."
    // A generous memory limit: in a full test run this process is already large.
    $this->artisan('queue:work', ['--stop-when-empty' => true, '--memory' => 2048])->assertSuccessful();

    expect(DB::table('jobs')->count())->toBe(0)
        ->and($transport->messages())->toHaveCount(1)
        ->and($log->refresh()->status)->toBe(EmailStatus::Sent);
});
