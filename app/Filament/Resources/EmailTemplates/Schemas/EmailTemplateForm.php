<?php

namespace App\Filament\Resources\EmailTemplates\Schemas;

use App\Filament\Support\TranslationTabs;
use App\Models\EmailTemplate;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class EmailTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(fn (?EmailTemplate $record): string => $record?->key->label() ?? '')
                    ->description(fn (?EmailTemplate $record): string => $record?->key->description() ?? '')
                    ->schema([
                        Text::make(fn (?EmailTemplate $record): string => __('admin.email_templates.placeholders_help', [
                            'placeholders' => collect($record?->key->placeholders() ?? [])->map(fn (string $name) => '{'.$name.'}')->implode('  '),
                        ])),
                        Text::make(__('admin.email_templates.markdown_help'))->color('neutral'),
                    ]),

                TranslationTabs::make(fn (string $locale, bool $isSource) => [
                    TextInput::make("subject.{$locale}")
                        ->label(__('admin.email_templates.fields.subject'))
                        ->required($isSource)
                        ->maxLength(200)
                        ->rule(self::knownPlaceholders()),
                    Textarea::make("body.{$locale}")
                        ->label(__('admin.email_templates.fields.body'))
                        ->required($isSource)
                        ->rows(14)
                        ->maxLength(5000)
                        ->rule(self::knownPlaceholders())
                        ->rule(self::requiredPlaceholders()),
                    // Phase 8: some recruitment emails have no button.
                    TextInput::make("button_label.{$locale}")
                        ->label(__('admin.email_templates.fields.button_label'))
                        ->helperText(__('admin.email_templates.fields.button_label_help'))
                        ->visible(fn (?EmailTemplate $record): bool => $record?->key->hasButton() ?? true)
                        ->required($isSource)
                        ->maxLength(60),
                ]),
            ]);
    }

    /** The invitations must keep {message} (Phase 8). An empty translation falls back to English. */
    private static function requiredPlaceholders(): Closure
    {
        return fn (?EmailTemplate $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
            if ($record === null || blank($value)) {
                return;
            }

            $missing = collect($record->key->requiredPlaceholders())
                ->reject(fn (string $name) => preg_match('/\{\s*'.preg_quote($name, '/').'\s*\}/u', (string) $value) === 1)
                ->map(fn (string $name) => '{'.$name.'}');

            if ($missing->isNotEmpty()) {
                $fail(__('admin.email_templates.errors.missing_placeholders', ['placeholders' => $missing->implode(', ')]));
            }
        };
    }

    /** Rejects placeholders the email does not have, e.g. a typo like {firstname}. */
    private static function knownPlaceholders(): Closure
    {
        return fn (?EmailTemplate $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
            if ($record === null) {
                return;
            }

            $unknown = EmailTemplate::unknownPlaceholders($record->key, (string) $value);

            if ($unknown !== []) {
                $fail(__('admin.email_templates.errors.unknown_placeholders', [
                    'placeholders' => implode(', ', $unknown),
                    'allowed' => collect($record->key->placeholders())->map(fn (string $name) => '{'.$name.'}')->implode(', '),
                ]));
            }
        };
    }
}
