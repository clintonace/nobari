<?php

namespace App\Mail;

use App\Mail\Concerns\LogsDelivery;
use App\Support\ContactTopic;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * A contact form message, sent to the NOBARI inbox for its topic.
 * Written in English (the team's working language); replying goes to the sender.
 */
class ContactMessageMail extends Mailable implements ShouldQueue
{
    use LogsDelivery;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public ContactTopic $topic,
        public string $body,
        public string $siteLocale,
    ) {
        $this->locale(config('app.fallback_locale', 'en'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->senderEmail, $this->senderName)],
            subject: __('mail.contact.subject', ['topic' => $this->topic->label(), 'name' => $this->senderName]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.contact-message');
    }
}
