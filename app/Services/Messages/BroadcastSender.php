<?php

namespace App\Services\Messages;

use App\Mail\BroadcastMail;
use App\Models\Broadcast;
use App\Models\Candidate;
use App\Models\User;
use App\Services\EmailOutbox;
use App\Support\Locales;
use InvalidArgumentException;

/**
 * Sends a message staff wrote (Phase 11 addition): saves it as a Broadcast,
 * then queues one email per candidate in the audience (App\Mail\BroadcastMail,
 * in the candidate's language) through the email log, which also puts a copy
 * in each candidate's dashboard inbox. Nothing is sent inline.
 */
class BroadcastSender
{
    public const MAX_SUBJECT = 200;

    /** Longest text, as HTML from the admin's rich text editor. */
    public const MAX_BODY = 50000;

    /** Email log "template" value of these emails. */
    public const TEMPLATE = 'broadcast';

    public function __construct(private readonly EmailOutbox $outbox) {}

    /**
     * @param  array<string, string|null>  $subject  locale => text (English required)
     * @param  array<string, string|null>  $body  locale => HTML from the rich text editor (English required)
     *
     * @throws InvalidArgumentException when the English text or the audience is missing, or the text is too long
     */
    public function send(array $subject, array $body, BroadcastAudience $audience, ?User $by = null): Broadcast
    {
        $source = Locales::source();
        $subject = collect($this->texts($subject))->map(fn (string $text) => mb_substr($text, 0, self::MAX_SUBJECT))->all();
        $body = $this->texts($body);

        foreach ($body as $text) {
            if (mb_strlen($text) > self::MAX_BODY) {
                throw new InvalidArgumentException('The message text is too long.');
            }
        }

        if (! isset($subject[$source], $body[$source])) {
            throw new InvalidArgumentException('The message needs a subject and text in '.$source.'.');
        }

        if ($audience->isEmpty()) {
            throw new InvalidArgumentException('The message needs recipients.');
        }

        $broadcast = Broadcast::query()->create([
            'subject' => $subject,
            'body' => $body,
            'audience' => $audience->toArray(),
            'sent_by' => $by?->getKey(),
            'sent_at' => now(),
        ]);

        $count = 0;

        $audience->query()->orderBy('id')->chunkById(200, function ($candidates) use ($broadcast, &$count) {
            /** @var Candidate $candidate */
            foreach ($candidates as $candidate) {
                $locale = in_array($candidate->preferred_locale, Locales::all(), true) ? $candidate->preferred_locale : Locales::source();

                $this->outbox->queue(new BroadcastMail($broadcast, $candidate), $candidate->email, $locale, $candidate, self::TEMPLATE);
                $count++;
            }
        });

        $broadcast->update(['recipients_count' => $count]);

        return $broadcast;
    }

    /**
     * The filled-in languages. An editor with nothing typed in it ("<p></p>") counts as empty.
     *
     * @param  array<string, string|null>  $texts
     * @return array<string, string>
     */
    private function texts(array $texts): array
    {
        return collect(Locales::all())
            ->mapWithKeys(fn (string $locale) => [$locale => trim((string) ($texts[$locale] ?? ''))])
            ->filter(fn (string $text) => trim(html_entity_decode(strip_tags($text))) !== '' || str_contains($text, 'data-type="mergeTag"'))
            ->all();
    }
}
