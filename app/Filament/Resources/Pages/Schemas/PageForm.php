<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Support\TranslationTabs;
use App\Models\Page;
use App\Support\PageStatus;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Grid::make(1)
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TranslationTabs::make(fn (string $locale, bool $isSource) => [
                            TextInput::make("title.{$locale}")
                                ->label(__('admin.pages.fields.title'))
                                ->helperText(__('admin.pages.fields.title_help'))
                                ->required($isSource)
                                ->maxLength(120),

                            Builder::make("sections.{$locale}")
                                ->label(__('admin.pages.fields.sections'))
                                ->blocks(PageBlocks::all())
                                ->blockNumbers(false)
                                ->collapsible()
                                ->collapsed()
                                ->cloneable()
                                ->addActionLabel(__('admin.pages.fields.add_block')),

                            Section::make(__('admin.pages.sections.seo'))
                                ->description(__('admin.pages.sections.seo_help'))
                                ->compact()
                                ->schema([
                                    TextInput::make("meta_title.{$locale}")
                                        ->label(__('admin.pages.fields.meta_title'))
                                        ->helperText(fn (?Page $record) => __('admin.pages.fields.meta_title_help', ['max' => self::metaTitleMax($record)]))
                                        ->maxLength(fn (?Page $record) => self::metaTitleMax($record))
                                        ->required($isSource),
                                    Textarea::make("meta_description.{$locale}")
                                        ->label(__('admin.pages.fields.meta_description'))
                                        ->helperText(__('admin.pages.fields.meta_description_help'))
                                        ->rows(2)
                                        ->maxLength(155)
                                        ->required($isSource),
                                ]),
                        ]),
                    ]),

                Grid::make(1)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make(__('admin.pages.sections.publishing'))
                            ->schema([
                                Select::make('status')
                                    ->label(__('admin.pages.fields.status'))
                                    ->options(PageStatus::options())
                                    ->required()
                                    ->selectablePlaceholder(false),
                                DateTimePicker::make('published_at')
                                    ->label(__('admin.pages.fields.published_at'))
                                    ->helperText(__('admin.pages.fields.published_at_help'))
                                    ->seconds(false),
                            ]),

                        Section::make(__('admin.pages.sections.sharing'))
                            ->schema([
                                Select::make('share_image_id')
                                    ->label(__('admin.pages.fields.share_image'))
                                    ->helperText(__('admin.pages.fields.share_image_help'))
                                    ->relationship('shareImage', 'title')
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),
            ]);
    }

    /** The site adds " | NOBARI Pro Services" to every title except the homepage's; 60 characters in all. */
    public static function metaTitleMax(?Page $page): int
    {
        return $page?->key === 'home' ? 60 : 60 - mb_strlen(' | '.config('app.name'));
    }
}
