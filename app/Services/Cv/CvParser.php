<?php

namespace App\Services\Cv;

use App\Models\Skill;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Reads the facts of a CV with Ollama: POST {OLLAMA_URL}/api/chat with
 * stream false and format json, then checks every value before it is used.
 *
 * - The answer must be a JSON object with the keys of FIELDS; anything else is
 *   CvParseFailed::INVALID. A single bad value only becomes null.
 * - Small models sometimes make up contact details, so the email, phone and
 *   LinkedIn values must appear in the CV text. If they do not, or the model
 *   found none, they are taken from the text directly (contactDetails()).
 * - The result always has every key: strings or null, numbers or null, and
 *   lists (empty when nothing was found).
 */
class CvParser
{
    /** The keys asked for, in this order. */
    public const FIELDS = [
        'name', 'email', 'phone', 'country', 'city', 'job_title', 'years_experience',
        'skills', 'education', 'languages', 'linkedin_url', 'portfolio_url',
    ];

    public const LIST_FIELDS = ['skills', 'education', 'languages'];

    private const MAX_LIST_ITEMS = ['skills' => 25, 'education' => 10, 'languages' => 10];

    private const SYSTEM_PROMPT = <<<'PROMPT'
        You read CVs (résumés) and return the facts in them as JSON. The CV may be in English or German.
        Reply with one JSON object that has exactly these keys:
        - "name": the candidate's full name
        - "email": the candidate's email address
        - "phone": the candidate's phone number, as written
        - "country": the country the candidate lives in, in English
        - "city": the city the candidate lives in
        - "job_title": the candidate's current or most recent job title
        - "years_experience": total years of professional work experience, as a number
        - "skills": a list of up to 20 short skill names, for example ["SQL", "Power BI"]
        - "education": a list of degrees, for example ["MSc Computer Science, TU Berlin, 2019"]
        - "languages": a list of spoken languages with level, for example ["German (C1)", "English (native)"]
        - "linkedin_url": the candidate's LinkedIn profile URL
        - "portfolio_url": the candidate's own website, portfolio or GitHub URL (not LinkedIn)
        Use null for anything not found in the CV. Never guess or invent a value. Reply with the JSON object only.
        PROMPT;

    /**
     * @return array{
     *     name: ?string, email: ?string, phone: ?string, country: ?string, city: ?string,
     *     job_title: ?string, years_experience: int|float|null, skills: list<string>,
     *     education: list<string>, languages: list<string>, linkedin_url: ?string, portfolio_url: ?string
     * }
     *
     * @throws CvParseFailed
     */
    public function parse(string $text): array
    {
        $text = Str::limit($text, (int) config('talent.autofill.max_characters'), '');

        return $this->validate($this->decode($this->ask($text)), $text);
    }

    /**
     * Email, phone and LinkedIn read straight from the text with patterns:
     * reliable for these three, and available when the model is not.
     *
     * @return array{email: ?string, phone: ?string, linkedin_url: ?string}
     */
    public static function contactDetails(string $text): array
    {
        preg_match('/[A-Z0-9][A-Z0-9._%+\-]*@[A-Z0-9](?:[A-Z0-9\-]*[A-Z0-9])?(?:\.[A-Z0-9](?:[A-Z0-9\-]*[A-Z0-9])?)*\.[A-Z]{2,}/i', $text, $email);
        preg_match('#(?:https?://)?(?:[a-z]{2,3}\.)?linkedin\.com/in/[A-Za-z0-9\-_%.]+#i', $text, $linkedin);

        return [
            'email' => isset($email[0]) ? mb_strtolower($email[0]) : null,
            'phone' => self::phoneIn($text),
            'linkedin_url' => isset($linkedin[0]) ? self::linkedinUrl($linkedin[0]) : null,
        ];
    }

    /** The JSON text of Ollama's answer. */
    private function ask(string $text): string
    {
        $url = rtrim((string) config('services.ollama.url'), '/');

        if ($url === '') {
            throw new CvParseFailed(CvParseFailed::DISABLED);
        }

        try {
            $response = Http::timeout((int) config('services.ollama.timeout'))
                ->connectTimeout((int) config('services.ollama.connect_timeout'))
                ->acceptJson()
                ->post($url.'/api/chat', [
                    'model' => (string) config('services.ollama.model'),
                    'stream' => false,
                    'format' => 'json',
                    'keep_alive' => config('services.ollama.keep_alive'),
                    'options' => [
                        'temperature' => 0,
                        'num_ctx' => (int) config('services.ollama.context'),
                    ],
                    'messages' => [
                        ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                        ['role' => 'user', 'content' => "The CV text is between the lines.\n-----\n{$text}\n-----"],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new CvParseFailed(CvParseFailed::UNREACHABLE, 'Ollama unreachable: '.Str::limit($exception->getMessage(), 160));
        }

        if (! $response->successful()) {
            throw new CvParseFailed(CvParseFailed::ERROR, 'Ollama answered HTTP '.$response->status().': '.Str::limit((string) $response->json('error'), 160));
        }

        $content = $response->json('message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new CvParseFailed(CvParseFailed::INVALID, 'Ollama answer has no message content');
        }

        return $content;
    }

    /** @return array<string, mixed> */
    private function decode(string $content): array
    {
        // Tolerate a ```json fence or words around the object.
        $content = trim((string) preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($content)));
        $data = json_decode($content, true);

        if (! is_array($data) && preg_match('/\{.*\}/s', $content, $object)) {
            $data = json_decode($object[0], true);
        }

        if (! is_array($data) || array_is_list($data) || array_intersect(array_keys($data), self::FIELDS) === []) {
            throw new CvParseFailed(CvParseFailed::INVALID, 'Ollama answer is not the expected JSON object');
        }

        return $data;
    }

    /** @param  array<string, mixed>  $data */
    private function validate(array $data, string $text): array
    {
        $contact = self::contactDetails($text);

        $email = self::string($data['email'] ?? null, 190);
        $email = $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) && Str::contains($text, $email, true)
            ? mb_strtolower($email)
            : $contact['email'];

        $phone = self::string($data['phone'] ?? null, 40);
        $phone = $phone !== null && self::phoneAppearsIn($phone, $text) ? $phone : $contact['phone'];

        $linkedin = $contact['linkedin_url'] ?? self::linkedinFromModel($data['linkedin_url'] ?? null, $text);

        return [
            'name' => self::name($data['name'] ?? null),
            'email' => $email,
            'phone' => $phone,
            'country' => self::string($data['country'] ?? null, 80),
            'city' => self::string($data['city'] ?? null, 80),
            'job_title' => self::string($data['job_title'] ?? null, 120),
            'years_experience' => self::years($data['years_experience'] ?? null),
            'skills' => self::skills($data['skills'] ?? null),
            'education' => self::list($data['education'] ?? null, 'education', 200),
            'languages' => self::list($data['languages'] ?? null, 'languages', 60),
            'linkedin_url' => $linkedin,
            'portfolio_url' => self::portfolio($data['portfolio_url'] ?? null, $text),
        ];
    }

    /** A trimmed single-line string, or null (also for "null", "n/a", "-" and the like). */
    private static function string(mixed $value, int $max): ?string
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/u', ' ', (string) $value), " \t\n\r\0\x0B,;");

        if ($value === '' || mb_strlen($value) > $max || in_array(mb_strtolower($value), ['null', 'none', 'n/a', 'na', '-', 'unknown', 'not found', 'nicht angegeben'], true)) {
            return null;
        }

        return $value;
    }

    private static function name(mixed $value): ?string
    {
        $name = self::string($value, 120);

        // A name has letters, no digits or @, and not too many words.
        if ($name === null || preg_match('/[\d@]/', $name) || ! preg_match('/\p{L}{2}/u', $name) || count(explode(' ', $name)) > 6) {
            return null;
        }

        // "ADA LOVELACE" → "Ada Lovelace"; mixed case is kept as written.
        return $name === mb_strtoupper($name) ? mb_convert_case(mb_strtolower($name), MB_CASE_TITLE) : $name;
    }

    private static function years(mixed $value): int|float|null
    {
        if (is_string($value) && preg_match('/^\s*(\d+(?:[.,]\d+)?)/', $value, $match)) {
            $value = (float) str_replace(',', '.', $match[1]);
        }

        if (! is_int($value) && ! is_float($value)) {
            return null;
        }

        return $value >= 0 && $value <= 60 ? $value : null;
    }

    /** @return list<string> */
    private static function list(mixed $value, string $field, int $maxLength): array
    {
        if (! is_array($value)) {
            return [];
        }

        $items = [];

        foreach ($value as $item) {
            if (($item = self::string($item, $maxLength)) !== null && ! in_array($item, $items, true)) {
                $items[] = $item;
            }
        }

        return array_slice($items, 0, self::MAX_LIST_ITEMS[$field]);
    }

    /** @return list<string> Distinct skills, cleaned like the ones typed into the form. */
    private static function skills(mixed $value): array
    {
        $skills = [];

        foreach (self::list($value, 'skills', 200) as $skill) {
            $skill = Skill::clean($skill);
            $slug = Skill::slugFor($skill);

            if ($skill !== '' && $slug !== '' && mb_strlen($skill) <= (int) config('talent.skills.max_length') && ! isset($skills[$slug])) {
                $skills[$slug] = $skill;
            }
        }

        return array_values($skills);
    }

    private static function portfolio(mixed $value, string $text): ?string
    {
        $url = self::string($value, 255);

        if ($url === null) {
            return null;
        }

        $url = preg_match('#^https?://#i', $url) ? $url : 'https://'.$url;
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        // A real address that is in the CV, and not LinkedIn (that has its own field).
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_contains($host, '.') || str_ends_with($host, 'linkedin.com')
            || ! Str::contains($text, preg_replace('/^www\./', '', $host), true)) {
            return null;
        }

        return $url;
    }

    private static function linkedinFromModel(mixed $value, string $text): ?string
    {
        $url = self::string($value, 255);

        if ($url === null || ! preg_match('#linkedin\.com/in/([A-Za-z0-9\-_%.]+)#i', $url, $match) || ! Str::contains($text, $match[1], true)) {
            return null;
        }

        return self::linkedinUrl($url);
    }

    private static function linkedinUrl(string $url): string
    {
        preg_match('#linkedin\.com/in/([A-Za-z0-9\-_%.]+)#i', $url, $match);

        return 'https://www.linkedin.com/in/'.rtrim($match[1], '.').'/';
    }

    /**
     * A phone number from the text: an international one (+… or 00…) anywhere,
     * or any number on a line labelled as a phone. Dates and postcodes are skipped.
     */
    private static function phoneIn(string $text): ?string
    {
        $number = '[\d\s().\-\/]{6,22}\d';

        foreach (explode("\n", $text) as $line) {
            if (preg_match("/(?<![\\w+])(?:\\+|00)[1-9]{$number}/", $line, $match) && self::digits($match[0]) >= 8) {
                return trim($match[0]);
            }
        }

        foreach (explode("\n", $text) as $line) {
            if (preg_match('/\b(?:tel|telefon|telephone|phone|mobil|mobile|handy|cell|fon|ph|mob|t|m)\b\.?\s*[:.]?\s*((?:\+|00)?\(?\d'.$number.')/iu', $line, $match)
                && self::digits($match[1]) >= 8) {
                return trim($match[1]);
            }
        }

        return null;
    }

    /**
     * The model's number must be in the CV: its last 8 digits on one line of
     * the text (the model may add a country code the CV leaves out).
     */
    private static function phoneAppearsIn(string $phone, string $text): bool
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        if (strlen($digits) < 7) {
            return false;
        }

        $digits = substr($digits, -8);

        foreach (explode("\n", $text) as $line) {
            if (str_contains((string) preg_replace('/\D/', '', $line), $digits)) {
                return true;
            }
        }

        return false;
    }

    private static function digits(string $value): int
    {
        return strlen((string) preg_replace('/\D/', '', $value));
    }
}
