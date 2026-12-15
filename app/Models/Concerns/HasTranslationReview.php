<?php

namespace App\Models\Concerns;

use App\Support\Locales;
use App\Support\TranslationStatus;

/**
 * Tracks whether each translation of a translatable model (spatie/laravel-translatable)
 * has been checked by a person against the current English text.
 *
 * Stored in the `translation_reviews` JSON column:
 *   {"de": {"approved_at": "...", "approved_by": 1, "source_hash": "sha256 of the English values"}}
 *
 * A translation is "missing" until someone approves it, and "outdated" when the
 * English text changes after approval. Until then the site shows English.
 */
trait HasTranslationReview
{
    /**
     * Translatable attributes that must have a value in every language.
     *
     * @return list<string>
     */
    abstract public function requiredTranslatableAttributes(): array;

    public function translationStatus(string $locale): TranslationStatus
    {
        if ($locale === Locales::source()) {
            return TranslationStatus::Complete;
        }

        foreach ($this->requiredTranslatableAttributes() as $attribute) {
            if (blank($this->getTranslation($attribute, $locale, false))) {
                return TranslationStatus::Missing;
            }
        }

        $review = ($this->translation_reviews ?? [])[$locale] ?? null;

        if (! is_array($review) || ! isset($review['source_hash'])) {
            return TranslationStatus::Missing;
        }

        return hash_equals($review['source_hash'], $this->sourceHash())
            ? TranslationStatus::Complete
            : TranslationStatus::Outdated;
    }

    /**
     * Status of every translation, e.g. ['de' => TranslationStatus::Missing].
     *
     * @return array<string, TranslationStatus>
     */
    public function translationStatuses(): array
    {
        return collect(Locales::translations())
            ->mapWithKeys(fn (string $locale) => [$locale => $this->translationStatus($locale)])
            ->all();
    }

    public function hasTranslationGaps(): bool
    {
        return collect($this->translationStatuses())->contains(fn (TranslationStatus $status) => $status !== TranslationStatus::Complete);
    }

    public function sourceHash(): string
    {
        return $this->localeHash(Locales::source());
    }

    /** Fingerprint of every translatable value in one language. */
    public function localeHash(string $locale): string
    {
        $values = collect($this->getTranslatableAttributes())
            ->mapWithKeys(fn (string $attribute) => [$attribute => $this->getTranslation($attribute, $locale, false)])
            ->all();

        return hash('sha256', json_encode(self::canonical($values), JSON_UNESCAPED_UNICODE));
    }

    public function approveTranslation(string $locale): void
    {
        $reviews = $this->translation_reviews ?? [];
        $reviews[$locale] = [
            'approved_at' => now()->toIso8601String(),
            'approved_by' => auth()->id(),
            'source_hash' => $this->sourceHash(),
        ];

        $this->translation_reviews = $reviews;
        $this->saveQuietly();
    }

    public function withdrawTranslationApproval(string $locale): void
    {
        $reviews = $this->translation_reviews ?? [];

        if (! array_key_exists($locale, $reviews)) {
            return;
        }

        unset($reviews[$locale]);
        $this->translation_reviews = $reviews;
        $this->saveQuietly();
    }

    /**
     * Sort keys recursively: MySQL JSON columns reorder object keys, and the
     * fingerprint must not change just because a record was reloaded.
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::canonical(...), $value);
    }
}
