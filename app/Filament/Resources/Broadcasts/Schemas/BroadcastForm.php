<?php

namespace App\Filament\Resources\Broadcasts\Schemas;

use App\Filament\Support\TranslationTabs;
use App\Mail\BroadcastMail;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\Tag;
use App\Services\Messages\BroadcastAudience;
use App\Services\Messages\BroadcastSender;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\GermanLevel;
use Closure;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

/**
 * "New message" (Phase 11 addition): who gets it (everyone, a category or
 * chosen candidates) with a live count, and the text in English and German.
 * messageFields() is also used by "Send a message" on the candidates list and
 * on a candidate's page, where the recipients are already chosen.
 */
class BroadcastForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.broadcasts.sections.audience'))
                    ->schema(self::audienceFields()),
                Section::make(__('admin.broadcasts.sections.message'))
                    ->description(__('admin.broadcasts.message_help'))
                    ->schema(self::messageFields()),
            ]);
    }

    /** @return list<mixed> */
    public static function audienceFields(): array
    {
        $category = fn (Get $get): bool => $get('mode') === BroadcastAudience::CATEGORY;

        return [
            Radio::make('mode')
                ->label(__('admin.broadcasts.fields.mode'))
                ->options([
                    BroadcastAudience::ALL => __('admin.broadcasts.modes.all'),
                    BroadcastAudience::CATEGORY => __('admin.broadcasts.modes.category'),
                    BroadcastAudience::CANDIDATES => __('admin.broadcasts.modes.candidates'),
                ])
                ->default(BroadcastAudience::CATEGORY)
                ->required()
                ->live(),

            Grid::make(2)
                ->visible($category)
                ->schema([
                    Text::make(__('admin.broadcasts.categories_help'))->color('neutral')->columnSpanFull(),
                    self::multi('disciplines', Discipline::options()),
                    self::multi('experience_levels', ExperienceLevel::options()),
                    self::multi('german_levels', GermanLevel::options()),
                    self::multi('countries', fn (): array => Countries::options()),
                    self::multi('tags', fn (): array => Tag::query()->orderBy('name')->pluck('name', 'id')->all()),
                    self::multi('skills', fn (): array => Skill::query()->orderBy('name')->pluck('name', 'id')->all()),
                    self::multi('roles', fn (): array => JobRole::query()->orderByDesc('published_at')->get()
                        ->mapWithKeys(fn (JobRole $role) => [$role->id => (string) $role->translated('title')])->all()),
                    self::multi('application_statuses', ApplicationStatus::options()),
                ]),

            Select::make('candidates')
                ->label(__('admin.broadcasts.fields.candidates'))
                ->helperText(__('admin.broadcasts.fields.candidates_help'))
                ->visible(fn (Get $get): bool => $get('mode') === BroadcastAudience::CANDIDATES)
                ->required(fn (Get $get): bool => $get('mode') === BroadcastAudience::CANDIDATES)
                ->multiple()
                ->searchable()
                ->live()
                ->getSearchResultsUsing(fn (string $search): array => BroadcastAudience::reachable()
                    ->where(fn ($query) => $query->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))
                    ->orderBy('name')
                    ->limit(50)
                    ->get()
                    ->mapWithKeys(fn (Candidate $candidate) => [$candidate->id => self::candidateLabel($candidate)])
                    ->all())
                ->getOptionLabelsUsing(fn (array $values): array => Candidate::query()->whereKey($values)->get()
                    ->mapWithKeys(fn (Candidate $candidate) => [$candidate->id => self::candidateLabel($candidate)])
                    ->all()),

            Text::make(fn (Get $get): string => self::countLine(BroadcastAudience::from([
                'mode' => $get('mode'),
                'candidates' => $get('candidates'),
                ...collect(BroadcastAudience::CATEGORIES)->mapWithKeys(fn (string $key) => [$key => $get($key)])->all(),
            ])))
                ->weight(FontWeight::SemiBold),
        ];
    }

    /**
     * Subject and text, English required, German optional. The text is written
     * in a rich text editor; its "First name" button inserts the candidate's
     * first name (App\Mail\BroadcastMail fills it in).
     *
     * @return list<mixed>
     */
    public static function messageFields(): array
    {
        return [
            TranslationTabs::make(fn (string $locale, bool $isSource) => [
                TextInput::make("subject.{$locale}")
                    ->label(__('admin.broadcasts.fields.subject'))
                    ->helperText($isSource
                        ? __('admin.broadcasts.subject_help', ['placeholder' => '{first_name}'])
                        : __('admin.broadcasts.fallback_help', ['language' => Locales::name(Locales::source())]))
                    ->required($isSource)
                    ->maxLength(BroadcastSender::MAX_SUBJECT),
                RichEditor::make("body.{$locale}")
                    ->label(__('admin.broadcasts.fields.body'))
                    ->required($isSource)
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList', 'blockquote', 'horizontalRule'],
                        ['mergeTags', 'clearFormatting'],
                        ['undo', 'redo'],
                    ])
                    ->mergeTags([BroadcastMail::MERGE_TAG => __('admin.broadcasts.merge_tags.first_name')])
                    ->fileAttachments(false)
                    ->extraInputAttributes(['style' => 'min-height: 16rem'])
                    ->rule('max:'.BroadcastSender::MAX_BODY),
            ], review: false),
        ];
    }

    public static function countLine(BroadcastAudience $audience): string
    {
        if ($audience->isEmpty()) {
            return __('admin.broadcasts.count_none');
        }

        $count = $audience->count();

        return trans_choice('admin.broadcasts.count', $count, ['count' => $count]);
    }

    private static function multi(string $key, array|Closure $options): Select
    {
        return Select::make($key)
            ->label(__("admin.broadcasts.categories.{$key}"))
            ->multiple()
            ->searchable()
            ->options($options)
            ->live();
    }

    private static function candidateLabel(Candidate $candidate): string
    {
        return $candidate->name.' ('.$candidate->email.')';
    }
}
