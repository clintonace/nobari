<?php

namespace App\Filament\Concerns;

use App\Support\Locales;
use App\Support\TranslationStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * For Create/Edit pages of models using App\Models\Concerns\HasTranslationReview.
 * Turns the "German version approved" toggles (TranslationTabs) into reviews:
 *
 * - toggled on: the translation is approved against the current English text;
 * - toggled off after being approved: the approval is withdrawn;
 * - English changed but the translation was left untouched: the approval is
 *   kept, so the record shows as "outdated" until someone checks it.
 */
trait ManagesTranslationReview
{
    /** @var array<string, bool> */
    protected array $translationApproval = [];

    /** @var array<string, string> */
    protected array $localeHashesBeforeSave = [];

    /** @var array<string, bool> */
    protected array $completeBeforeSave = [];

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if (! $record) {
            return $data;
        }

        $data['translation_approved'] = collect(Locales::translations())
            ->mapWithKeys(fn (string $locale) => [$locale => $record->translationStatus($locale) === TranslationStatus::Complete])
            ->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $record = $this->getRecord();

        foreach (Locales::translations() as $locale) {
            $this->localeHashesBeforeSave[$locale] = $record->localeHash($locale);
            $this->completeBeforeSave[$locale] = $record->translationStatus($locale) === TranslationStatus::Complete;
        }

        return $this->pullTranslationApproval($data);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->pullTranslationApproval($data);
    }

    protected function afterSave(): void
    {
        $this->applyTranslationApproval($this->getRecord());
    }

    protected function afterCreate(): void
    {
        $this->applyTranslationApproval($this->getRecord());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function pullTranslationApproval(array $data): array
    {
        $this->translationApproval = array_map('boolval', (array) ($data['translation_approved'] ?? []));
        unset($data['translation_approved']);

        return $data;
    }

    private function applyTranslationApproval(Model $record): void
    {
        foreach (Locales::translations() as $locale) {
            $approved = $this->translationApproval[$locale] ?? false;
            $wasComplete = $this->completeBeforeSave[$locale] ?? false;
            $translationChanged = isset($this->localeHashesBeforeSave[$locale])
                && $record->localeHash($locale) !== $this->localeHashesBeforeSave[$locale];

            if (! $approved) {
                if ($wasComplete) {
                    $record->withdrawTranslationApproval($locale);
                }

                continue;
            }

            // Unchanged and still approved, or English edited without touching
            // the translation (it becomes "outdated"): keep the existing review.
            if ($wasComplete && ! $translationChanged) {
                continue;
            }

            $record->approveTranslation($locale);
        }

        // Show the result straight away (an English edit turns the toggle off), so
        // saving again can't approve an outdated translation by accident.
        if (property_exists($this, 'data') && is_array($this->data)) {
            foreach (Locales::translations() as $locale) {
                $this->data['translation_approved'][$locale] = $record->translationStatus($locale) === TranslationStatus::Complete;
            }
        }
    }
}
