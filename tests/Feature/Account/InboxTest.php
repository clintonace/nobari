<?php

use App\Mail\BroadcastMail;
use App\Mail\Concerns\LogsDelivery;
use App\Mail\Contracts\HasInboxCopy;
use App\Mail\RecruitmentMail;
use App\Models\Candidate;
use App\Models\CandidateMessage;
use App\Models\EmailLog;
use App\Services\EmailOutbox;
use App\Services\Messages\BroadcastAudience;
use App\Services\Messages\BroadcastSender;
use App\Services\Recruitment\Anonymiser;
use App\Services\Recruitment\CandidateDataExport;
use App\Services\Recruitment\RecruitmentMailer;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\ApplicationStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/*
| The candidate's inbox (Phase 11 addition): a copy of each email the site
| sends them, in the dashboard, while the email itself still goes out.
*/

beforeEach(function () {
    Mail::fake();
    $this->useLocale('en');
});

function inboxMessage(Candidate $candidate, array $attributes = []): CandidateMessage
{
    return $candidate->messages()->create($attributes + [
        'kind' => CandidateMessage::BROADCAST,
        'subject' => 'Welcome to the network',
        'body' => '<p>Hello there.</p>',
    ]);
}

describe('copies', function () {
    it('copies a recruitment email into the inbox and still sends it', function () {
        $application = recruitmentApplication(ApplicationStatus::Interview, ['name' => 'Ada Lovelace']);
        $candidate = $application->candidate;

        app(RecruitmentMailer::class)->send($application, EmailTemplateKey::InterviewInvitation, "Tuesday 10:00\n<b>Room 2</b> https://meet.example.com/abc");

        $message = $candidate->messages()->sole();

        expect($message->kind)->toBe('interview_invitation')
            ->and($message->email_log_id)->toBe(EmailLog::sole()->id)
            ->and($message->subject)->toBe((new RecruitmentMail($candidate, $application, EmailTemplateKey::InterviewInvitation))->locale('en')->renderedSubject())
            ->and($message->body)->toContain('Hello Ada')
            ->and($message->body)->toContain('Tuesday 10:00<br>')
            ->and($message->body)->toContain('&lt;b&gt;Room 2&lt;/b&gt;')
            ->and($message->body)->toContain('<a href="https://meet.example.com/abc">')
            ->and($message->isRead())->toBeFalse();

        Mail::assertQueued(RecruitmentMail::class, fn ($mail) => $mail->hasTo($candidate->email));
    });

    it('does not copy sign-in emails', function () {
        expect(collect(EmailTemplateKey::cases())->reject->showsInInbox()->values()->all())->toBe([
            EmailTemplateKey::TalentVerificationNew,
            EmailTemplateKey::TalentVerificationExisting,
            EmailTemplateKey::RecruiterAlert,
            EmailTemplateKey::AccountPassword,
        ]);

        $candidate = accountCandidate();
        $candidate->sendPasswordResetNotification('token');

        expect(EmailLog::count())->toBe(1)
            ->and($candidate->messages()->count())->toBe(0);
    });

    it('still sends the email when the copy fails', function () {
        $candidate = accountCandidate();
        $mail = new class extends Mailable implements HasInboxCopy, ShouldQueue
        {
            use LogsDelivery;

            public function inboxCopy(string $locale): ?array
            {
                throw new RuntimeException('Copy failed');
            }
        };

        app(EmailOutbox::class)->queue($mail, $candidate->email, 'en', $candidate, 'test');

        expect($candidate->messages()->count())->toBe(0);
        Mail::assertQueued($mail::class);
    });
});

describe('the inbox page', function () {
    it('lists the messages, newest first, with the unread ones marked', function (string $locale) {
        $candidate = accountCandidate();
        $this->travel(-2)->days();
        inboxMessage($candidate, ['subject' => 'Older and read', 'read_at' => now()]);
        $this->travelBack();
        inboxMessage($candidate, ['subject' => 'Newest and unread', 'body' => '<p>Interview on <strong>Tuesday</strong>.</p>']);

        $html = $this->useLocale($locale)->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_inbox', $locale))
            ->assertOk()
            ->assertSee(__('account.inbox.title', [], $locale))
            ->assertSeeInOrder(['Newest and unread', 'Interview on Tuesday.', 'Older and read'])
            ->getContent();

        expect(substr_count($html, 'data-unread'))->toBe(1)
            ->and($html)->toContain('class="dash-inbox-count" aria-hidden="true">1</span>')
            ->and($html)->toContain(trans_choice('account.inbox.unread_count', 1, ['count' => 1], $locale));
    })->with('locales');

    it('says when there is nothing yet', function () {
        $this->actingAs(accountCandidate(), 'candidate')
            ->get(accountUrl('account_inbox'))
            ->assertOk()
            ->assertSee(__('account.inbox.empty'))
            ->assertDontSee('dash-inbox-count');
    });

    it('opens a message and marks it read', function () {
        $candidate = accountCandidate();
        $message = inboxMessage($candidate, ['body' => '<p>See <a href="https://nobari.example">our roles</a>.</p>', 'button_label' => 'Open roles', 'button_url' => 'https://nobari.example/careers']);

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_inbox_message', 'en', ['message' => $message->id]))
            ->assertOk()
            ->assertSee('Welcome to the network')
            ->assertSee('<a href="https://nobari.example">our roles</a>', false)
            ->assertSee('href="https://nobari.example/careers"', false)
            ->assertSee(__('account.inbox.also_emailed', ['email' => $candidate->email]))
            ->assertDontSee('dash-inbox-count');

        expect($message->refresh()->isRead())->toBeTrue();
    });

    it('only links the button to web addresses', function () {
        $candidate = accountCandidate();
        $message = inboxMessage($candidate, ['button_label' => 'Click', 'button_url' => 'javascript:alert(1)']);

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_inbox_message', 'en', ['message' => $message->id]))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false);
    });

    it('never shows another candidate\'s message', function () {
        $message = inboxMessage(accountCandidate());

        $this->actingAs(accountCandidate(), 'candidate')
            ->get(accountUrl('account_inbox_message', 'en', ['message' => $message->id]))
            ->assertNotFound();

        expect($message->refresh()->isRead())->toBeFalse();
    });

    it('sends guests to the login', function () {
        $this->get(accountUrl('account_inbox'))->assertRedirect(accountUrl('account_login'));
    });

    it('shows a message from staff straight away, before the email is delivered', function () {
        $candidate = accountCandidate(['name' => 'Ada Lovelace']);
        app(BroadcastSender::class)->send(['en' => 'Open day in Lagos'], ['en' => 'Hello {first_name}, join us.'], BroadcastAudience::from(['mode' => 'candidates', 'candidates' => [$candidate->id]]));

        expect(EmailLog::sole()->status->value)->toBe('queued');
        Mail::assertQueued(BroadcastMail::class);

        $this->actingAs($candidate, 'candidate')
            ->get(accountUrl('account_inbox'))
            ->assertSee('Open day in Lagos')
            ->assertSee('Hello Ada, join us.');
    });
});

describe('privacy', function () {
    it('removes the inbox when the profile is anonymised', function () {
        $candidate = accountCandidate();
        inboxMessage($candidate);

        app(Anonymiser::class)->anonymise($candidate);

        expect(CandidateMessage::count())->toBe(0);
    });

    it('includes the inbox in the candidate\'s data download', function () {
        $candidate = accountCandidate();
        inboxMessage($candidate, ['subject' => 'Your interview']);

        $data = app(CandidateDataExport::class)->data($candidate);

        expect($data['inbox'])->toHaveCount(1)
            ->and($data['inbox'][0]['subject'])->toBe('Your interview')
            ->and($data['inbox'][0]['read_at'])->toBeNull();
    });
});
