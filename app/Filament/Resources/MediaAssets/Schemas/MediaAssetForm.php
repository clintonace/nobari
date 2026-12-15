<?php

namespace App\Filament\Resources\MediaAssets\Schemas;

use App\Filament\Support\TranslationTabs;
use App\Models\MediaAsset;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MediaAssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make(__('admin.media.sections.file'))
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('image')
                            ->label(__('admin.media.fields.image'))
                            ->helperText(__('admin.media.fields.image_help'))
                            ->collection(MediaAsset::COLLECTION)
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif'])
                            ->maxSize(10240)
                            ->imagePreviewHeight('240')
                            ->required(),
                    ]),

                Section::make(__('admin.media.sections.details'))
                    ->schema([
                        TextInput::make('title')
                            ->label(__('admin.media.fields.title'))
                            ->helperText(__('admin.media.fields.title_help'))
                            ->required()
                            ->maxLength(120),
                        TranslationTabs::make(fn (string $locale, bool $isSource) => [
                            TextInput::make("alt.{$locale}")
                                ->label(__('admin.media.fields.alt'))
                                ->helperText(__('admin.media.fields.alt_help'))
                                ->maxLength(200),
                        ], review: false),
                    ]),
            ]);
    }
}
