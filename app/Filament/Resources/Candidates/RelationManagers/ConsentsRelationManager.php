<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Models\Consent;
use App\Support\Talent\ConsentType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** What the candidate agreed to, with the wording version and dates (read-only). */
class ConsentsRelationManager extends RelationManager
{
    protected static string $relationship = 'consents';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.candidates.tabs.consents');
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('jobRole'))
            ->defaultSort('granted_at', 'desc')
            ->columns([
                TextColumn::make('type')
                    ->label(__('admin.candidates.consents.type'))
                    ->badge()
                    ->formatStateUsing(fn (ConsentType $state): string => $state->label())
                    ->description(fn (Consent $record): ?string => $record->jobRole?->translated('title')),
                TextColumn::make('wording_version')
                    ->label(__('admin.candidates.consents.version'))
                    ->fontFamily('mono'),
                TextColumn::make('locale')
                    ->label(__('admin.candidates.consents.locale'))
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),
                TextColumn::make('granted_at')
                    ->label(__('admin.candidates.consents.granted_at'))
                    ->dateTime('j M Y, H:i', config('careers.timezone')),
                TextColumn::make('expires_at')
                    ->label(__('admin.candidates.consents.expires_at'))
                    ->date('j M Y'),
                TextColumn::make('withdrawn_at')
                    ->label(__('admin.candidates.consents.withdrawn_at'))
                    ->date('j M Y')
                    ->placeholder('—'),
            ]);
    }
}
