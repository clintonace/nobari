<?php

namespace App\Mail;

use App\Mail\Concerns\LogsDelivery;
use App\Mail\Contracts\HasInboxCopy;
use App\Models\EmailTemplate;
use App\Support\Email\EmailTemplateKey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * An email whose text comes from an editable EmailTemplate.
 *
 * Text is taken from the template when the email is sent (so edits apply to
 * emails still in the queue), in the mail's language: ->locale(), set by
 * App\Services\EmailOutbox.
 *
 * Placeholders are safe to fill with anything a candidate typed:
 * the body is turned into HTML with each {placeholder} swapped for a plain
 * token, and the tokens are replaced afterwards: escaped in the HTML part,
 * as typed in the plain-text part. A name can therefore never add a link,
 * an image or formatting.
 *
 * A "rich" placeholder (richPlaceholders(), such as the recruiter's {message})
 * keeps its line breaks, and its web addresses become links: added after
 * escaping, so the text itself still cannot add HTML.
 *
 * replyTo(): where a reply goes (for example the recruitment team).
 *
 * inboxCopy() (Phase 11 addition): the same text for the candidate's dashboard
 * inbox, with the same escaping; not for sign-in emails (EmailTemplateKey::showsInInbox()).
 */
abstract class TemplatedMail extends Mailable implements HasInboxCopy, ShouldQueue
{
    use LogsDelivery;
    use Queueable;
    use SerializesModels;

    abstract public function templateKey(): EmailTemplateKey;

    /** @return array<string, string> Values for the template's placeholders. */
    abstract protected function placeholderValues(): array;

    /** Where the button goes; no button when null. */
    abstract protected function buttonUrl(): ?string;

    /** @return list<string> Placeholders that keep line breaks and get clickable links. */
    protected function richPlaceholders(): array
    {
        return [];
    }

    /** Where replies go; the site's default sender when null. */
    protected function replyToAddress(): ?string
    {
        return null;
    }

    public function envelope(): Envelope
    {
        $replyTo = $this->replyToAddress();

        return new Envelope(
            subject: $this->renderedSubject(),
            replyTo: filled($replyTo) ? [new Address($replyTo, (string) config('mail.from.name'))] : [],
        );
    }

    public function content(): Content
    {
        $template = $this->template();
        $locale = $this->mailLocale();

        return new Content(
            markdown: 'mail.template',
            with: [
                'templateBody' => $this->tokenised($this->withLineBreaks($template->text('body', $locale))),
                'buttonLabel' => $template->text('button_label', $locale),
                'buttonUrl' => $this->buttonUrl(),
            ],
        );
    }

    public function inboxCopy(string $locale): ?array
    {
        if (! $this->templateKey()->showsInInbox()) {
            return null;
        }

        $this->locale($locale);
        $template = $this->template();

        $html = Str::markdown($this->tokenised($this->withLineBreaks($template->text('body', $locale))), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);

        $label = $template->text('button_label', $locale);
        $url = $this->buttonUrl();
        $hasButton = $this->templateKey()->hasButton() && filled($label) && filled($url);

        $copy = [
            'kind' => $this->templateKey()->value,
            'subject' => $this->renderedSubject(),
            'body' => strtr($html, $this->tokenValues(escape: true)),
            'button_label' => $hasButton ? $label : null,
            'button_url' => $hasButton ? $url : null,
        ];

        // The email itself fills its placeholders again when it is sent.
        $this->resolvedValues = null;

        return $copy;
    }

    /** The subject with placeholders filled in (plain text, one line). */
    public function renderedSubject(): string
    {
        $subject = strtr($this->template()->text('subject', $this->mailLocale()), $this->bracedValues());

        return Str::limit(trim(preg_replace('/\s+/u', ' ', $subject)), 200, '…');
    }

    protected function buildMarkdownHtml($viewData)
    {
        $render = parent::buildMarkdownHtml($viewData);

        return fn ($data) => new HtmlString(strtr((string) $render($data), $this->tokenValues(escape: true)));
    }

    protected function buildMarkdownText($viewData)
    {
        $render = parent::buildMarkdownText($viewData);

        return fn ($data) => new HtmlString(strtr((string) $render($data), $this->tokenValues(escape: false)));
    }

    /** @var array<string, string>|null Filled in at send time, once. */
    private ?array $resolvedValues = null;

    /** @return array<string, string> */
    private function values(): array
    {
        return $this->resolvedValues ??= $this->placeholderValues();
    }

    protected function template(): EmailTemplate
    {
        return EmailTemplate::for($this->templateKey());
    }

    protected function mailLocale(): string
    {
        return $this->locale ?? app()->getLocale();
    }

    /** One line break in the editor is one line break in the email. */
    private function withLineBreaks(string $markdown): string
    {
        return preg_replace('/(?<!\n)[ \t]*\n(?!\n)/', "  \n", str_replace("\r\n", "\n", $markdown));
    }

    private function tokenised(string $text): string
    {
        return strtr($text, collect($this->placeholderNames())
            ->mapWithKeys(fn (string $name) => ['{'.$name.'}' => $this->token($name)])
            ->all());
    }

    /** @return array<string, string> */
    private function tokenValues(bool $escape): array
    {
        return collect($this->placeholderNames())
            ->mapWithKeys(function (string $name) use ($escape) {
                $value = (string) ($this->values()[$name] ?? '');

                return [$this->token($name) => match (true) {
                    ! $escape => $value,
                    in_array($name, $this->richPlaceholders(), true) => self::richHtml($value),
                    default => e($value),
                }];
            })
            ->all();
    }

    /**
     * Escaped text with line breaks and links to http(s) addresses. Escaping
     * happens first, so only the <br> and <a> tags added here are HTML.
     */
    public static function richHtml(string $text): string
    {
        $html = e(trim(str_replace(["\r\n", "\r"], "\n", $text)));

        $html = preg_replace_callback('~\bhttps?://[^\s<]+~iu', function (array $match) {
            $url = $match[0];
            $trailing = '';

            // Punctuation at the end belongs to the sentence, not the address.
            if (preg_match('/(?:[.,;:!?)\]]|&quot;|&#039;)+$/u', $url, $end)) {
                $trailing = $end[0];
                $url = substr($url, 0, -strlen($trailing));
            }

            return '<a href="'.$url.'">'.$url.'</a>'.$trailing;
        }, $html);

        return nl2br((string) $html, false);
    }

    /** @return array<string, string> */
    private function bracedValues(): array
    {
        return collect($this->placeholderNames())
            ->mapWithKeys(fn (string $name) => ['{'.$name.'}' => (string) ($this->values()[$name] ?? '')])
            ->all();
    }

    /** @return list<string> */
    private function placeholderNames(): array
    {
        return $this->templateKey()->placeholders();
    }

    /** Letters and digits only, so Markdown and the CSS inliner leave it alone. */
    private function token(string $name): string
    {
        return 'NBPH'.strtoupper(substr(md5($name), 0, 12)).'X';
    }
}
