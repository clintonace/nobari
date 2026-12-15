<?php

namespace App\Filament\Resources\Faqs\Tables;

use App\Filament\Resources\Pages\Tables\PagesTable;
use App\Support\PageCache;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FaqsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Drag the handle to reorder. The order is saved with a bulk update
            // (no model events), so clear the page cache afterwards.
            ->reorderable('sort_order')
            ->afterReordering(fn () => PageCache::flush())
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->width('3rem')
                    ->color('gray'),
                TextColumn::make('question')
                    ->label(__('admin.faqs.fields.question'))
                    ->searchable()
                    ->wrap()
                    ->weight('semibold'),
                PagesTable::translationColumn(),
                ToggleColumn::make('is_published')
                    ->label(__('admin.faqs.fields.is_published')),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label(__('admin.faqs.fields.is_published')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
