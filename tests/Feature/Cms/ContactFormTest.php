<?php

use App\Http\Controllers\ContactController;
use App\Mail\ContactMessageMail;
use App\Services\Turnstile;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    Mail::fake();
    RateLimiter::clear('contact-form:127.0.0.1');

    $settings = app(SiteSettings::class);
    $settings->contact_email = 'info@nobari.test';
    $settings->routing_emails = array_merge(array_fill_keys(ContactTopic::values(), null), [
        'german_lessons' => 'lessons@nobari.test',
        'data_protection' => 'privacy@nobari.test',
    ]);
    $settings->save();
});

function contactData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ada Okafor',
        'email' => 'ada@example.com',
        'topic' => 'german_lessons',
        'message' => 'I would like to know when the next German course starts.',
        'website' => '',
    ], $overrides);
}

function sendContact(array $data, string $locale = 'en')
{
    return test()->useLocale($locale)->post(localizedPath('contact', $locale), $data);
}

it('shows the form with every topic and contact details from Settings', function () {
    $response = $this->useLocale('en')->get('/en/contact')
        ->assertOk()
        ->assertSee('action="'.url('/en/contact').'"', false)
        ->assertSee('name="_token"', false)
        ->assertSee('info@nobari.test');

    foreach (ContactTopic::cases() as $topic) {
        $response->assertSee('value="'.$topic->value.'"', false);
    }
});

it('posts the German form to the German URL', function () {
    $this->useLocale('de')->get('/de/kontakt')
        ->assertOk()
        ->assertSee('action="'.url('/de/kontakt').'"', false)
        ->assertSee(__('contact.submit', [], 'de'));
});

it('preselects the topic from the link', function () {
    $this->useLocale('en')->get('/en/contact?topic=german_lessons')
        ->assertSee('<option value="german_lessons" selected', false);
});

it('ignores an unknown topic in the link', function () {
    $this->useLocale('en')->get('/en/contact?topic=nonsense')
        ->assertOk()
        ->assertSee('<option value="" disabled selected>', false)
        ->assertDontSee('value="nonsense"', false);
});

it('is never cached: the form carries a CSRF token', function () {
    $this->useLocale('en')->get('/en/contact')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertHeaderMissing('X-Page-Cache');
});

it('sends the message to the inbox set for the topic', function () {
    sendContact(contactData())
        ->assertRedirect(url('/en/contact').'#contact-form')
        ->assertSessionHas('contact_sent');

    Mail::assertQueued(ContactMessageMail::class, function (ContactMessageMail $mail) {
        return $mail->hasTo('lessons@nobari.test')
            && $mail->hasReplyTo('ada@example.com')
            && $mail->topic === ContactTopic::GermanLessons;
    });
    Mail::assertQueuedCount(1);
});

it('routes each topic to its own inbox', function (string $topic, string $inbox) {
    sendContact(contactData(['topic' => $topic]));

    Mail::assertQueued(ContactMessageMail::class, fn (ContactMessageMail $mail) => $mail->hasTo($inbox));
})->with([
    'routed topic' => ['data_protection', 'privacy@nobari.test'],
    'topic without a routing email falls back to the contact email' => ['general', 'info@nobari.test'],
]);

it('queues the email rather than sending it during the request', function () {
    expect(new ContactMessageMail('A', 'a@example.com', ContactTopic::General, 'Hello there, a question.', 'en'))
        ->toBeInstanceOf(ShouldQueue::class);
});

it('validates the form', function (array $overrides, string $field) {
    sendContact(contactData($overrides))
        ->assertRedirect(url('/en/contact').'#contact-form')
        ->assertSessionHasErrors($field);

    Mail::assertNothingQueued();
})->with([
    'name missing' => [['name' => ''], 'name'],
    'name too long' => [['name' => str_repeat('a', 121)], 'name'],
    'email missing' => [['email' => ''], 'email'],
    'email invalid' => [['email' => 'not-an-email'], 'email'],
    'topic missing' => [['topic' => ''], 'topic'],
    'topic unknown' => [['topic' => 'sales'], 'topic'],
    'message missing' => [['message' => ''], 'message'],
    'message too short' => [['message' => 'Hi'], 'message'],
    'message too long' => [['message' => str_repeat('a', 5001)], 'message'],
]);

it('writes validation errors in the visitor\'s language', function () {
    sendContact(contactData(['name' => '']), 'de')
        ->assertSessionHasErrors(['name' => 'Ihr Name muss ausgefüllt werden.']);
});

it('shows validation errors next to the field', function () {
    // No session assertion first: it would swap the stored errors for an object
    // that the in-memory test session drops on the next request.
    sendContact(contactData(['name' => '']), 'de');

    $this->useLocale('de')->get('/de/kontakt')
        ->assertSee('aria-invalid="true" aria-describedby="contact-name-error"', false)
        ->assertSee('Ihr Name muss ausgefüllt werden.');
});

it('keeps what the visitor typed after a validation error', function () {
    sendContact(contactData(['email' => 'bad']));

    $this->useLocale('en')->get('/en/contact')->assertSee('value="Ada Okafor"', false);
});

it('quietly drops messages that fill the honeypot', function () {
    sendContact(contactData(['website' => 'https://spam.example']))
        ->assertSessionHas('contact_sent');

    Mail::assertNothingQueued();
});

it('blocks the sixth quick submission from the same address', function () {
    for ($i = 1; $i <= ContactController::MAX_ATTEMPTS; $i++) {
        sendContact(contactData())->assertSessionHas('contact_sent');
    }

    sendContact(contactData())
        ->assertSessionHasErrors('form')
        ->assertSessionMissing('contact_sent');

    Mail::assertQueuedCount(ContactController::MAX_ATTEMPTS);
});

it('counts invalid submissions towards the limit too', function () {
    for ($i = 1; $i <= ContactController::MAX_ATTEMPTS; $i++) {
        sendContact(contactData(['email' => 'bad']));
    }

    sendContact(contactData())->assertSessionHasErrors('form');

    Mail::assertNothingQueued();
});

it('allows messages again once the limit window has passed', function () {
    for ($i = 1; $i <= ContactController::MAX_ATTEMPTS + 1; $i++) {
        sendContact(contactData());
    }

    $this->travel(ContactController::DECAY_SECONDS + 1)->seconds();

    sendContact(contactData())->assertSessionHas('contact_sent');
});

describe('with Cloudflare Turnstile switched on', function () {
    beforeEach(function () {
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'test-secret',
        ]);
    });

    it('loads the Turnstile widget on the contact page only', function () {
        $this->useLocale('en')->get('/en/contact')
            ->assertSee(Turnstile::SCRIPT_URL, false)
            ->assertSee('data-sitekey="1x00000000000000000000AA"', false);

        $this->useLocale('en')->get('/en/about')->assertDontSee(Turnstile::SCRIPT_URL, false);
    });

    it('sends the message when Turnstile confirms a person', function () {
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => true])]);

        sendContact(contactData([Turnstile::FIELD => 'token-from-widget']))->assertSessionHas('contact_sent');

        Mail::assertQueuedCount(1);
        Http::assertSent(fn ($request) => $request['secret'] === 'test-secret' && $request['response'] === 'token-from-widget');
    });

    it('rejects the message when Turnstile fails', function () {
        Http::fake([Turnstile::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        sendContact(contactData([Turnstile::FIELD => 'bad-token']))->assertSessionHasErrors('turnstile');

        Mail::assertNothingQueued();
    });

    it('rejects the message when the Turnstile token is missing', function () {
        Http::fake();

        sendContact(contactData())->assertSessionHasErrors('turnstile');

        Http::assertNothingSent();
        Mail::assertNothingQueued();
    });

    it('fails closed when Cloudflare cannot be reached', function () {
        Http::fake([Turnstile::VERIFY_URL => Http::response(null, 500)]);

        sendContact(contactData([Turnstile::FIELD => 'token']))->assertSessionHasErrors('turnstile');

        Mail::assertNothingQueued();
    });
});

it('writes the staff email in English with the visitor\'s text escaped', function () {
    $mail = new ContactMessageMail(
        senderName: 'Ada',
        senderEmail: 'ada@example.com',
        topic: ContactTopic::GermanLessons,
        body: "Click [here](https://evil.example) <b>now</b>\nSecond line",
        siteLocale: 'de',
    );

    $mail->assertHasSubject(__('mail.contact.subject', ['topic' => ContactTopic::GermanLessons->label(), 'name' => 'Ada'], 'en'));
    $mail->assertSeeInHtml('Second line');
    $mail->assertDontSeeInHtml('href="https://evil.example"', false);
    $mail->assertDontSeeInHtml('<b>now</b>', false);
    $mail->assertSeeInHtml('DE');
});
