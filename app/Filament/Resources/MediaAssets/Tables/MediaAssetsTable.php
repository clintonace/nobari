<?php

namespace App\Filament\Resources\MediaAssets\Tables;

use App\Models\MediaAsset;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class MediaAssetsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->contentGrid(['md' => 2, 'xl' => 4])
            ->defaultSort('created_at', 'desc')
            ->columns([
                Stack::make([
                    SpatieMediaLibraryImageColumn::make('image')
                        ->collection(MediaAsset::COLLECTION)
                        ->conversion('thumb')
                        ->height(150)
                        ->width('100%')
                        ->extraImgAttributes(['class' => 'rounded-lg object-cover w-full', 'loading' => 'lazy']),
                    TextColumn::make('title')
                        ->searchable()
                        ->weight('semibold'),
                    TextColumn::make('details')
                        ->state(function (MediaAsset $record): ?string {
                            $media = $record->image();

                            if (! $media) {
                                return null;
                            }

                            return collect([
                                $record->width() && $record->height() ? "{$record->width()} × {$record->height()}" : null,
                                Number::fileSize($media->size),
                            ])->filter()->implode(' · ');
                        })
                        ->color('gray')
                        ->size('sm'),
                ])->space(2),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
