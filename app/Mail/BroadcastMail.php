<?php

namespace App\Mail;

use App\Mail\Concerns\LogsDelivery;
use App\Mail\Contracts\HasInboxCopy;
use App\Models\Broadcast;
use App\Models\Candidate;
use App\Models\CandidateMessage;
use App\Settings\SiteSettings;
use App\Support\Account\AccountUrls;
use App\Support\ContactTopic;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * A message staff wrote in the admin (App\Models\Broadcast, Phase 11
 * addition), to one candidate, in their language (German falls back to
 * English).
 *
 * The text comes from the admin's rich text editor (HTML). It is rendered by
 * Filament's RichContentRenderer, which removes anything unsafe (scripts,
 * javascript: links…), and the "First name" merge tag (or a typed
 * {first_name}) is filled in with the candidate's first name as text, so a
 * name can never add a link or formatting. The plain-text part of the email
 * gets the same text without HTML. Ends with a button to the candidate's
 * inbox; replies go to the Talent Network address.
 */
class BroadcastMail extends Mailable implements HasInboxCopy, ShouldQueue
{
    use LogsDelivery;
    use Queueable;
    use SerializesModels;

    /** The merge tag staff can insert (and the {first_name} they can type). */
    public const MERGE_TAG = 'first_name';

    public function __construct(
        public Broadcast $broadcast,
        public Candidate $candidate,
    ) {}

    public function envelope(): Envelope
    {
        $replyTo = app(SiteSettings::class)->routingEmailFor(ContactTopic::TalentNetwork);

        return new Envelope(
            subject: $this->renderedSubject(),
            replyTo: filled($replyTo) ? [new Address($replyTo, (string) config('mail.from.name'))] : [],
        );
    }

    public function content(): Content
    {
        $locale = $this->mailLocale();

        return new Content(
            markdown: 'mail.template',
            with: [
                'templateBody' => $this->bodyHtml($locale),
                'buttonLabel' => __('account.inbox.email_button', [], $locale),
                'buttonUrl' => AccountUrls::to('account_inbox', [], $locale),
            ],
        );
    }

    public function inboxCopy(string $locale): ?array
    {
        return [
            'kind' => CandidateMessage::BROADCAST,
            'subject' => $this->renderedSubject($locale),
            'body' => $this->bodyHtml($locale),
            'button_label' => null,
            'button_url' => null,
            'broadcast_id' => $this->broadcast->getKey(),
        ];
    }

    public function renderedSubject(?string $locale = null): string
    {
        $subject = $this->withFirstName($this->broadcast->text('subject', $locale ?? $this->mailLocale()), escape: false);

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $subject)), 200, '…');
    }

    /** The text as safe HTML, on one line (so the email's Markdown leaves it as it is). */
    public function bodyHtml(string $locale): string
    {
        // The merge tag's wrapper is only for the editor: keep the (escaped) name.
        $html = (string) preg_replace('~<span data-type="mergeTag"[^>]*>(.*?)</span>~su', '$1', $this->renderer($locale)->toHtml());

        return trim((string) preg_replace('/\s*\n\s*/u', ' ', $this->withFirstName($html, escape: true)));
    }

    public function bodyText(string $locale): string
    {
        return trim($this->withFirstName($this->renderer($locale)->toText(), escape: false));
    }

    /** The plain-text part: the same text without HTML. */
    protected function buildMarkdownText($viewData)
    {
        $viewData['templateBody'] = $this->bodyText($this->mailLocale());

        return parent::buildMarkdownText($viewData);
    }

    private function renderer(string $locale): RichContentRenderer
    {
        return RichContentRenderer::make($this->broadcast->text('body', $locale))
            ->mergeTags([self::MERGE_TAG => $this->candidate->firstName()]);
    }

    private function withFirstName(string $text, bool $escape): string
    {
        $name = $this->candidate->firstName();

        return (string) preg_replace_callback('/\{\s*first_name\s*\}/u', fn () => $escape ? e($name) : $name, $text);
    }

    private function mailLocale(): string
    {
        return $this->locale ?? app()->getLocale();
    }
}
