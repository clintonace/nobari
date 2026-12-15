<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageMail;
use App\Models\EmailLog;
use App\Services\EmailOutbox;
use App\Services\Turnstile;
use App\Settings\SiteSettings;
use App\Support\ContactTopic;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * The public contact form. Messages are routed to the inbox set in Settings
 * for the chosen topic (falling back to the contact email) and queued.
 *
 * Spam protection: 5 submissions per 10 minutes per IP address, a honeypot
 * field, and Cloudflare Turnstile.
 */
class ContactController extends Controller
{
    public const MAX_ATTEMPTS = 5;

    public const DECAY_SECONDS = 600;

    public function store(Request $request, SiteSettings $settings, Turnstile $turnstile, EmailOutbox $outbox): RedirectResponse
    {
        $limiterKey = 'contact-form:'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
            return $this->backToForm()
                ->withInput($request->only(['name', 'email', 'topic', 'message']))
                ->withErrors(['form' => __('contact.errors.throttled', [
                    'minutes' => (int) ceil(RateLimiter::availableIn($limiterKey) / 60),
                ])]);
        }

        RateLimiter::hit($limiterKey, self::DECAY_SECONDS);

        // Honeypot filled in: a bot. Pretend it worked and send nothing.
        if (filled($request->input('website'))) {
            return $this->sent();
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'topic' => ['required', Rule::enum(ContactTopic::class)],
            'message' => ['required', 'string', 'min:20', 'max:5000'],
        ], [], [
            'name' => __('contact.fields.name'),
            'email' => __('contact.fields.email'),
            'topic' => __('contact.fields.topic'),
            'message' => __('contact.fields.message'),
        ]);

        if ($validator->fails()) {
            return $this->backToForm()
                ->withErrors($validator)
                ->withInput($request->only(['name', 'email', 'topic', 'message']));
        }

        if (! $turnstile->verify($request->input(Turnstile::FIELD), $request->ip())) {
            return $this->backToForm()
                ->withErrors(['turnstile' => __('contact.errors.turnstile')])
                ->withInput($request->only(['name', 'email', 'topic', 'message']));
        }

        $data = $validator->validated();
        $topic = ContactTopic::from($data['topic']);

        $outbox->queue(
            new ContactMessageMail(
                senderName: $data['name'],
                senderEmail: $data['email'],
                topic: $topic,
                body: $data['message'],
                siteLocale: app()->getLocale(),
            ),
            $settings->routingEmailFor($topic),
            Locales::source(),
            template: EmailLog::CONTACT,
        );

        return $this->sent();
    }

    private function sent(): RedirectResponse
    {
        return $this->backToForm()->with('contact_sent', true);
    }

    private function backToForm(): RedirectResponse
    {
        return redirect()->to(route('contact').'#contact-form');
    }
}
