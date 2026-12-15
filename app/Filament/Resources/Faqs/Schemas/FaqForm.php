<?php

namespace App\Filament\Resources\Faqs\Schemas;

use App\Filament\Support\TranslationTabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TranslationTabs::make(fn (string $locale, bool $isSource) => [
                    TextInput::make("question.{$locale}")
                        ->label(__('admin.faqs.fields.question'))
                        ->required($isSource)
                        ->maxLength(200),
                    Textarea::make("answer.{$locale}")
                        ->label(__('admin.faqs.fields.answer'))
                        ->helperText(__('admin.faqs.fields.answer_help'))
                        ->required($isSource)
                        ->rows(5)
                        ->maxLength(2000),
                ]),

                Toggle::make('is_published')
                    ->label(__('admin.faqs.fields.is_published'))
                    ->default(true),
            ]);
    }
}
