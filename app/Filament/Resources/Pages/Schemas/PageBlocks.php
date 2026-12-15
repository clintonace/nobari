<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\MediaAsset;
use App\Support\Content\GermanLessonsSection;
use App\Support\Icons;
use App\Support\LinkTarget;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * The building blocks of a CMS page. Each block type here has a matching
 * view in resources/views/blocks/{type}.blade.php.
 */
final class PageBlocks
{
    /**
     * @return list<Block>
     */
    public static function all(): array
    {
        return [
            self::hero(),
            self::pageHeader(),
            self::text(),
            self::cards(),
            self::steps(),
            self::opportunities(),
            self::faqs(),
            self::cta(),
            self::contact(),
            self::image(),
            self::germanLessons(),
        ];
    }

    private static function block(string $type, Heroicon $icon): Block
    {
        return Block::make($type)
            ->label(function (?array $state) use ($type): string {
                $name = __("admin.blocks.{$type}");
                $title = $state['heading'] ?? $state['label'] ?? null;

                return filled($title) ? "{$name}: ".str($title)->limit(60) : $name;
            })
            ->icon($icon);
    }

    private static function field(string $name): string
    {
        return __("admin.block_fields.{$name}");
    }

    private static function sectionHeading(bool $withIntro = true): array
    {
        return array_values(array_filter([
            Grid::make(2)->schema([
                TextInput::make('label')->label(self::field('label'))->maxLength(60)->helperText(self::field('label_help')),
                TextInput::make('heading')->label(self::field('heading'))->maxLength(160),
            ]),
            $withIntro ? Textarea::make('intro')->label(self::field('intro'))->rows(2)->maxLength(400) : null,
        ]));
    }

    private static function linkTarget(string $name): Select
    {
        return Select::make($name)
            ->label(self::field('link_target'))
            ->options(fn () => LinkTarget::options())
            ->searchable();
    }

    /**
     * A photo of people from the media library (Phase 11 addition). Photos with
     * the background removed (transparent PNG or WebP) stand on the section's
     * bottom edge; others are shown faded at the bottom.
     */
    private static function personImage(string $name = 'image'): Select
    {
        return Select::make($name)
            ->label(self::field($name === 'image' ? 'person_image' : 'person_image_secondary'))
            ->helperText($name === 'image' ? self::field('person_image_help') : null)
            ->options(fn () => MediaAsset::query()->latest()->pluck('title', 'id'))
            ->searchable();
    }

    private static function markdown(string $name): MarkdownEditor
    {
        return MarkdownEditor::make($name)
            ->label(self::field($name))
            ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']])
            ->helperText(self::field('markdown_help'));
    }

    public static function hero(): Block
    {
        return self::block('hero', Heroicon::OutlinedRectangleGroup)->schema([
            TextInput::make('eyebrow')->label(self::field('eyebrow'))->maxLength(80),
            TextInput::make('heading')->label(self::field('h1'))->required()->maxLength(120),
            Textarea::make('text')->label(self::field('text'))->rows(3)->maxLength(400),
            Grid::make(2)->schema([
                TextInput::make('primary_label')->label(self::field('primary_label'))->maxLength(40),
                self::linkTarget('primary_target'),
                TextInput::make('secondary_label')->label(self::field('secondary_label'))->maxLength(40),
                self::linkTarget('secondary_target'),
            ]),
            TextInput::make('note')->label(self::field('note'))->maxLength(160),
            Grid::make(2)->schema([
                self::personImage(),
                self::personImage('image_secondary'),
            ]),
        ]);
    }

    public static function pageHeader(): Block
    {
        return self::block('page_header', Heroicon::OutlinedH1)->schema([
            TextInput::make('label')->label(self::field('label'))->maxLength(60),
            TextInput::make('heading')->label(self::field('h1'))->required()->maxLength(120),
            Textarea::make('lead')->label(self::field('lead'))->rows(2)->maxLength(300),
            self::personImage(),
        ]);
    }

    public static function text(): Block
    {
        return self::block('text', Heroicon::OutlinedDocumentText)->schema([
            ...self::sectionHeading(withIntro: false),
            self::markdown('body'),
            Repeater::make('highlights')
                ->label(self::field('highlights'))
                ->helperText(self::field('highlights_help'))
                ->schema([TextInput::make('text')->hiddenLabel()->required()->maxLength(120)])
                ->addActionLabel(self::field('add_highlight'))
                ->defaultItems(0)
                ->reorderable(),
            Grid::make(2)->schema([
                TextInput::make('link_label')->label(self::field('link_label'))->maxLength(60),
                self::linkTarget('link_target'),
            ]),
            self::personImage(),
        ]);
    }

    public static function cards(): Block
    {
        return self::block('cards', Heroicon::OutlinedSquares2x2)->schema([
            ...self::sectionHeading(),
            Repeater::make('items')
                ->label(self::field('cards'))
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('title')->label(self::field('title'))->required()->maxLength(80)->columnSpan(2),
                        Select::make('icon')->label(self::field('icon'))->options(fn () => Icons::options()),
                    ]),
                    Textarea::make('text')->label(self::field('text'))->rows(2)->maxLength(240),
                ])
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel(self::field('add_card'))
                ->collapsible()
                ->minItems(1)
                ->maxItems(8),
            Grid::make(2)->schema([
                TextInput::make('link_label')->label(self::field('link_label'))->maxLength(60),
                self::linkTarget('link_target'),
            ]),
            self::personImage(),
        ]);
    }

    public static function steps(): Block
    {
        return self::block('steps', Heroicon::OutlinedListBullet)->schema([
            ...self::sectionHeading(),
            Repeater::make('items')
                ->label(self::field('steps'))
                ->schema([
                    TextInput::make('title')->label(self::field('title'))->required()->maxLength(60),
                    Textarea::make('text')->label(self::field('text'))->rows(2)->maxLength(200),
                ])
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel(self::field('add_step'))
                ->collapsible()
                ->minItems(1)
                ->maxItems(6),
            TextInput::make('note')->label(self::field('note'))->maxLength(200),
        ]);
    }

    public static function opportunities(): Block
    {
        return self::block('opportunities', Heroicon::OutlinedBriefcase)->schema([
            ...self::sectionHeading(),
            Grid::make(2)->schema([
                TextInput::make('link_label')->label(self::field('link_label'))->maxLength(60),
                TextInput::make('limit')->label(self::field('limit'))->numeric()->minValue(1)->maxValue(6)->default(3),
            ]),
            TextInput::make('empty_heading')->label(self::field('empty_heading'))->helperText(self::field('empty_help'))->maxLength(120),
            Textarea::make('empty_text')->label(self::field('empty_text'))->rows(2)->maxLength(300),
            TextInput::make('empty_button_label')->label(self::field('empty_button_label'))->maxLength(60),
        ]);
    }

    public static function faqs(): Block
    {
        return self::block('faqs', Heroicon::OutlinedQuestionMarkCircle)->schema([
            ...self::sectionHeading(),
            Grid::make(2)->schema([
                TextInput::make('limit')->label(self::field('faq_limit'))->helperText(self::field('faq_limit_help'))->numeric()->minValue(0)->maxValue(50)->default(0),
                TextInput::make('link_label')->label(self::field('link_label'))->maxLength(60),
            ]),
        ]);
    }

    public static function cta(): Block
    {
        return self::block('cta', Heroicon::OutlinedCursorArrowRays)->schema([
            TextInput::make('heading')->label(self::field('heading'))->maxLength(120),
            Textarea::make('text')->label(self::field('text'))->rows(2)->maxLength(300),
            Grid::make(2)->schema([
                TextInput::make('button_label')->label(self::field('button_label'))->maxLength(40),
                self::linkTarget('button_target'),
            ]),
            self::personImage(),
        ]);
    }

    public static function contact(): Block
    {
        return self::block('contact', Heroicon::OutlinedEnvelope)->schema([
            ...self::sectionHeading(),
            TextInput::make('form_heading')->label(self::field('form_heading'))->maxLength(80),
        ]);
    }

    public static function image(): Block
    {
        return self::block('image', Heroicon::OutlinedPhoto)->schema([
            Select::make('image')
                ->label(self::field('image'))
                ->options(fn () => MediaAsset::query()->latest()->pluck('title', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('caption')->label(self::field('caption'))->maxLength(200),
            Select::make('width')
                ->label(self::field('width'))
                ->options(['wide' => self::field('width_wide'), 'text' => self::field('width_text')])
                ->default('wide')
                ->selectablePlaceholder(false),
        ]);
    }

    /** Homepage German lessons section (Phase 11 addition): chat or photo, illustrated points and phrase cards. */
    public static function germanLessons(): Block
    {
        return self::block('german_lessons', Heroicon::OutlinedLanguage)->schema([
            ...self::sectionHeading(withIntro: false),
            self::markdown('body'),
            Grid::make(2)->schema([
                Select::make('image')
                    ->label(self::field('lesson_image'))
                    ->helperText(self::field('lesson_image_help'))
                    ->options(fn () => MediaAsset::query()->latest()->pluck('title', 'id'))
                    ->searchable(),
                Select::make('image_style')
                    ->label(self::field('lesson_image_style'))
                    ->options([
                        'people' => self::field('lesson_image_people'),
                        'photo' => self::field('lesson_image_photo'),
                    ])
                    ->default('people')
                    ->selectablePlaceholder(false),
            ]),
            Repeater::make('highlights')
                ->label(self::field('lesson_points'))
                ->schema([
                    Grid::make(3)->schema([
                        TextInput::make('title')->label(self::field('title'))->required()->maxLength(60)->columnSpan(2),
                        Select::make('illustration')
                            ->label(self::field('illustration'))
                            ->options(fn () => collect(GermanLessonsSection::ILLUSTRATIONS)
                                ->mapWithKeys(fn (string $name) => [$name => self::field("illustrations.{$name}")])
                                ->all())
                            ->default('talk')
                            ->selectablePlaceholder(false),
                    ]),
                    Textarea::make('text')->label(self::field('text'))->rows(2)->maxLength(200),
                ])
                ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                ->addActionLabel(self::field('add_point'))
                ->collapsible()
                ->defaultItems(0)
                ->maxItems(4),
            TextInput::make('phrases_heading')->label(self::field('phrases_heading'))->maxLength(120),
            Repeater::make('phrases')
                ->label(self::field('phrases'))
                ->helperText(self::field('phrases_help'))
                ->schema([
                    TextInput::make('phrase')->label(self::field('phrase'))->required()->maxLength(80),
                    TextInput::make('meaning')->label(self::field('meaning'))->required()->maxLength(160),
                ])
                ->itemLabel(fn (array $state): ?string => $state['phrase'] ?? null)
                ->addActionLabel(self::field('add_phrase'))
                ->collapsible()
                ->defaultItems(0)
                ->maxItems(8),
            Grid::make(2)->schema([
                TextInput::make('button_label')->label(self::field('button_label'))->maxLength(40),
                self::linkTarget('button_target'),
            ]),
            TextInput::make('note')->label(self::field('note'))->maxLength(200),
        ]);
    }
}
