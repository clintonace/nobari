<?php

namespace App\Filament\Support;

use App\Support\Locales;
use App\Support\TranslationStatus;
use Closure;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Model;

/**
 * One tab per language (English | Deutsch) holding every translatable field.
 *
 *   TranslationTabs::make(fn (string $locale, bool $isSource) => [
 *       TextInput::make("title.{$locale}")->required($isSource),
 *   ])
 *
 * Translation tabs show the translation status as a badge and end with an
 * "approved" toggle, handled by App\Filament\Concerns\ManagesTranslationReview.
 */
final class TranslationTabs
{
    /**
     * @param  Closure(string $locale, bool $isSource): array<int, mixed>  $fields
     * @param  bool  $review  false for models without App\Models\Concerns\HasTranslationReview
     */
    public static function make(Closure $fields, bool $review = true): Tabs
    {
        $tabs = [];

        foreach (Locales::all() as $locale) {
            $isSource = $locale === Locales::source();

            $schema = $fields($locale, $isSource);

            if ($review && ! $isSource) {
                $schema[] = Toggle::make("translation_approved.{$locale}")
                    ->label(__('admin.translation.approved', ['language' => Locales::name($locale)]))
                    ->helperText(fn (?Model $record) => $record?->translationStatus($locale) === TranslationStatus::Outdated
                        ? __('admin.translation.outdated_help')
                        : __('admin.translation.approved_help'));
            }

            $tabs[] = Tab::make(Locales::name($locale))
                ->id("lang-{$locale}")
                ->badge(fn (?Model $record) => ! $review || $isSource || ! $record ? null : $record->translationStatus($locale)->label())
                ->badgeColor(fn (?Model $record) => ! $review || $isSource || ! $record ? null : $record->translationStatus($locale)->color())
                ->schema($schema);
        }

        return Tabs::make('translations')
            ->label(__('admin.translation.tabs'))
            ->tabs($tabs)
            ->columnSpanFull();
    }
}
