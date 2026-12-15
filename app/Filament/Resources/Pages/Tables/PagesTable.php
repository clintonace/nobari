<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Models\Page;
use App\Support\Locales;
use App\Support\PageStatus;
use App\Support\TranslationStatus;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.pages.fields.title'))
                    ->description(fn (Page $record) => '/'.Locales::source().($record->key === 'home' ? '' : '/'.trans("routes.{$record->key}", [], Locales::source())))
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('status')
                    ->label(__('admin.pages.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (PageStatus $state) => $state->label())
                    ->color(fn (PageStatus $state) => $state->color()),
                self::translationColumn(),
                TextColumn::make('published_at')
                    ->label(__('admin.pages.fields.published_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label(__('admin.common.updated_at'))
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('id')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.pages.fields.status'))
                    ->options(PageStatus::options()),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label(__('admin.pages.actions.preview'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(fn (Page $record) => $record->publicUrl(Locales::source()))
                    ->openUrlInNewTab(),
                EditAction::make(),
            ]);
    }

    /** "DE · Missing" badges: the translation-missing flag. */
    public static function translationColumn(): TextColumn
    {
        return TextColumn::make('translation_status')
            ->label(__('admin.translation.column'))
            ->state(fn ($record) => collect($record->translationStatuses())
                ->map(fn (TranslationStatus $status, string $locale) => strtoupper($locale).' · '.$status->label())
                ->values()
                ->all())
            ->badge()
            ->color(function (string $state, $record) {
                foreach ($record->translationStatuses() as $locale => $status) {
                    if (str_starts_with($state, strtoupper($locale).' ·')) {
                        return $status->color();
                    }
                }

                return 'gray';
            });
    }
}
