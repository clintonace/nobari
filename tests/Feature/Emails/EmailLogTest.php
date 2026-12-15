<?php

use App\Mail\CandidateAcknowledgementMail;
use App\Models\Candidate;
use App\Models\EmailLog;
use App\Services\EmailOutbox;
use App\Support\Email\EmailStatus;
use App\Support\Email\EmailTemplateKey;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Mail;

it('logs an email as queued, with whom and which template', function () {
    Mail::fake();
    $candidate = Candidate::factory()->create(['preferred_locale' => 'de']);

    app(EmailOutbox::class)->queue(new CandidateAcknowledgementMail($candidate), $candidate->email, 'de', $candidate);

    $log = EmailLog::sole();

    expect($log->candidate_id)->toBe($candidate->id)
        ->and($log->template)->toBe(EmailTemplateKey::CandidateAcknowledgement->value)
        ->and($log->mailable)->toBe('CandidateAcknowledgementMail')
        ->and($log->recipient)->toBe($candidate->email)
        ->and($log->locale)->toBe('de')
        ->and($log->status)->toBe(EmailStatus::Queued)
        ->and($log->sent_at)->toBeNull();

    Mail::assertQueued(CandidateAcknowledgementMail::class, fn ($mail) => $mail->emailLogId === $log->id);
});

it('marks it sent when the mail server accepts it', function () {
    $this->freezeSecond();
    $candidate = Candidate::factory()->create();

    app(EmailOutbox::class)->queue(new CandidateAcknowledgementMail($candidate), $candidate->email, 'en', $candidate);

    $log = EmailLog::sole();

    expect($log->status)->toBe(EmailStatus::Sent)
        ->and($log->sent_at->equalTo(now()))->toBeTrue()
        ->and($log->subject)->toBe('We have received your details')
        ->and($log->message_id)->not->toBeEmpty()
        ->and($log->error)->toBeNull();
});

it('marks it failed with the error once the queue gives up', function () {
    Mail::fake();
    $candidate = Candidate::factory()->create();
    $mail = new CandidateAcknowledgementMail($candidate);
    app(EmailOutbox::class)->queue($mail, $candidate->email, 'en', $candidate);

    (new SendQueuedMailable($mail))->failed(new RuntimeException('Connection to mail server refused'));

    expect(EmailLog::sole())
        ->status->toBe(EmailStatus::Failed)
        ->error->toBe('Connection to mail server refused')
        ->failed_at->not->toBeNull();
});

it('retries a failing email before giving up', function () {
    $job = new SendQueuedMailable(new CandidateAcknowledgementMail(Candidate::factory()->create()));

    expect($job->tries)->toBe(3)
        ->and($job->backoff())->toBe([60, 300]);
});

it('records a bounce', function () {
    $log = EmailLog::create(['template' => 'x', 'mailable' => 'X', 'recipient' => 'a@b.c', 'locale' => 'en']);

    $log->markBounced('550 mailbox unavailable');

    expect($log->refresh())->status->toBe(EmailStatus::Bounced)->error->toBe('550 mailbox unavailable');
});

it('is deleted with the candidate', function () {
    Mail::fake();
    $candidate = Candidate::factory()->create();
    app(EmailOutbox::class)->queue(new CandidateAcknowledgementMail($candidate), $candidate->email, 'en', $candidate);

    $candidate->delete();

    expect(EmailLog::count())->toBe(0);
});

it('refuses mail that would bypass the queue or the log', function () {
    app(EmailOutbox::class)->queue(new Mailable, 'a@b.c', 'en');
})->throws(InvalidArgumentException::class);
