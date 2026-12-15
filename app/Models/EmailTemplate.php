<?php

namespace App\Models;

use App\Models\Concerns\HasTranslationReview;
use App\Support\Email\EmailTemplateKey;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * An editable email (subject, body and button text in English and German).
 *
 * The body is Markdown with {placeholders}; see EmailTemplateKey for the ones
 * each email may use, and App\Mail\TemplatedMail for how it is sent. A missing
 * row falls back to the default text in lang/{locale}/email_templates.php.
 *
 * @property EmailTemplateKey $key
 * @property array<string, mixed>|null $translation_reviews
 */
class EmailTemplate extends Model
{
    use HasTranslationReview;
    use HasTranslations;
    use LogsActivity;

    public const FIELDS = ['subject', 'body', 'button_label'];

    protected $fillable = ['key', 'subject', 'body', 'button_label'];

    /** @var list<string> */
    public array $translatable = self::FIELDS;

    protected function casts(): array
    {
        return [
            'key' => EmailTemplateKey::class,
            'translation_reviews' => 'array',
        ];
    }

    public function requiredTranslatableAttributes(): array
    {
        // Emails without a button (Phase 8) have no button text to translate.
        return $this->key instanceof EmailTemplateKey && ! $this->key->hasButton()
            ? array_values(array_diff(self::FIELDS, ['button_label']))
            : self::FIELDS;
    }

    /** The saved template, or an unsaved one with the default text. */
    public static function for(EmailTemplateKey $key): self
    {
        return self::query()->where('key', $key)->first() ?? self::withDefaults($key);
    }

    public static function withDefaults(EmailTemplateKey $key): self
    {
        $template = new self(['key' => $key]);

        foreach (self::FIELDS as $field) {
            foreach (Locales::all() as $locale) {
                // Emails without a button (Phase 8) have no default button text.
                $line = "email_templates.{$key->value}.{$field}";
                $template->setTranslation($field, $locale, trans()->has($line, $locale, false) ? (string) __($line, [], $locale) : '');
            }
        }

        return $template;
    }

    /**
     * A field in $locale, or in English when that language is empty
     * (the same rule as the website: never send an empty email).
     */
    public function text(string $field, string $locale): string
    {
        $value = $this->getTranslation($field, $locale, false);

        return (string) (filled($value) ? $value : $this->getTranslation($field, Locales::source(), false));
    }

    /**
     * Placeholders in $text that this email does not know, e.g. ['{firstname}'].
     *
     * @return list<string>
     */
    public static function unknownPlaceholders(EmailTemplateKey $key, string $text): array
    {
        preg_match_all('/\{\s*([^{}\s]*)\s*\}/u', $text, $matches);

        return collect($matches[1])
            ->reject(fn (string $name) => in_array($name, $key->placeholders(), true))
            ->map(fn (string $name) => '{'.$name.'}')
            ->unique()
            ->values()
            ->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('recruitment')
            ->logOnly(self::FIELDS)
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
