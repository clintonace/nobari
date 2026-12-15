<?php

namespace App\Filament\Resources\JobRoles\Schemas;

use App\Filament\Support\TranslationTabs;
use App\Models\JobRole;
use App\Support\Careers\EngagementType;
use App\Support\Careers\JobStatus;
use App\Support\Careers\SalaryPeriod;
use App\Support\Careers\WorkArrangement;
use App\Support\Careers\Workstream;
use App\Support\Countries;
use App\Support\Locales;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class JobRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        // One column: every section spans the full width, with its fields side by side.
        // Publishing comes first: the status, its date (when scheduled) and the deadline.
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.job_roles.sections.publishing'))
                    ->columns(['md' => 3])
                    ->schema([
                        Select::make('status')
                            ->label(__('admin.job_roles.fields.status'))
                            ->options(fn (?JobRole $record) => JobRolePublishing::options($record))
                            ->default(JobStatus::Draft->value)
                            ->required()
                            ->live()
                            ->selectablePlaceholder(false),
                        // Only for "Schedule": draft and "Publish immediately" have no date to pick.
                        DateTimePicker::make('published_at')
                            ->label(__('admin.job_roles.fields.published_at'))
                            ->helperText(__('admin.job_roles.fields.published_at_help', ['timezone' => config('careers.timezone')]))
                            ->visible(fn (Get $get) => $get('status') === JobRolePublishing::SCHEDULED)
                            ->required()
                            ->after('now')
                            ->validationMessages(['after' => __('admin.job_roles.fields.published_at_future')])
                            ->timezone(config('careers.timezone'))
                            ->native(false)
                            ->displayFormat('j M Y, H:i')
                            ->seconds(false),
                        DatePicker::make('deadline')
                            ->label(__('admin.job_roles.fields.deadline'))
                            ->helperText(__('admin.job_roles.fields.deadline_help', ['timezone' => config('careers.timezone')]))
                            ->native(false)
                            ->displayFormat('j M Y')
                            // A published role must still be open: closing is done with the status.
                            ->afterOrEqual(fn (Get $get) => in_array($get('status'), [JobStatus::Published->value, JobRolePublishing::SCHEDULED], true) ? JobRole::today() : null)
                            ->validationMessages(['after_or_equal' => __('admin.job_roles.fields.deadline_past')]),
                    ]),

                TranslationTabs::make(fn (string $locale, bool $isSource) => [
                    TextInput::make("title.{$locale}")
                        ->label(__('admin.job_roles.fields.title'))
                        ->helperText($isSource ? __('admin.job_roles.fields.title_help') : null)
                        ->required($isSource)
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Set $set, Get $get, ?string $state, string $operation) use ($isSource) {
                            // New roles: suggest the URL from the English title until it is edited by hand.
                            if ($isSource && $operation === 'create' && blank($get('slug'))) {
                                $set('slug', Str::slug((string) $state));
                            }
                        }),
                    Textarea::make("summary.{$locale}")
                        ->label(__('admin.job_roles.fields.summary'))
                        ->helperText(__('admin.job_roles.fields.summary_help'))
                        ->required($isSource)
                        ->rows(5)
                        ->maxLength(3000),
                    Textarea::make("responsibilities.{$locale}")
                        ->label(__('admin.job_roles.fields.responsibilities'))
                        ->helperText(__('admin.job_roles.fields.list_help'))
                        ->required($isSource)
                        ->rows(6)
                        ->maxLength(4000),
                    TagsInput::make("required_skills.{$locale}")
                        ->label(__('admin.job_roles.fields.required_skills'))
                        ->helperText(__('admin.job_roles.fields.skills_help'))
                        ->required($isSource)
                        ->reorderable(),
                    TagsInput::make("preferred_skills.{$locale}")
                        ->label(__('admin.job_roles.fields.preferred_skills'))
                        ->helperText(__('admin.job_roles.fields.skills_help'))
                        ->reorderable(),
                ]),

                Section::make(__('admin.job_roles.sections.details'))
                    ->columns(['md' => 2, 'xl' => 3])
                    ->schema([
                        TextInput::make('slug')
                            ->label(__('admin.job_roles.fields.slug'))
                            ->helperText(fn (?string $state) => __('admin.job_roles.fields.slug_help', [
                                'url' => '/'.Locales::source().'/'.str_replace('{slug}', $state ?: '…', trans('routes.role', [], Locales::source())),
                            ]))
                            ->required()
                            ->maxLength(120)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->validationMessages(['regex' => __('admin.job_roles.fields.slug_format')])
                            ->unique(ignoreRecord: true)
                            ->live(onBlur: true),
                        Select::make('workstream')
                            ->label(__('admin.job_roles.fields.workstream'))
                            ->options(Workstream::options())
                            ->required(),
                        Select::make('work_arrangement')
                            ->label(__('admin.job_roles.fields.work_arrangement'))
                            ->options(WorkArrangement::options())
                            ->required(),
                        Select::make('engagement_type')
                            ->label(__('admin.job_roles.fields.engagement_type'))
                            ->options(EngagementType::options())
                            ->required(),
                        TextInput::make('city')
                            ->label(__('admin.job_roles.fields.city'))
                            ->helperText(__('admin.job_roles.fields.city_help'))
                            ->maxLength(80),
                        Select::make('country')
                            ->label(__('admin.job_roles.fields.country'))
                            ->helperText(__('admin.job_roles.fields.country_help'))
                            ->options(fn () => Countries::options())
                            ->default('DE')
                            ->searchable()
                            ->required(),
                    ]),

                Section::make(__('admin.job_roles.sections.salary'))
                    ->description(__('admin.job_roles.sections.salary_help'))
                    ->collapsible()
                    ->columns(['md' => 2, 'xl' => 4])
                    ->schema([
                        TextInput::make('salary_min')
                            ->label(__('admin.job_roles.fields.salary_min'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10_000_000),
                        TextInput::make('salary_max')
                            ->label(__('admin.job_roles.fields.salary_max'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(10_000_000)
                            ->gte('salary_min'),
                        Select::make('salary_currency')
                            ->label(__('admin.job_roles.fields.salary_currency'))
                            ->options(array_combine(config('careers.currencies'), config('careers.currencies')))
                            ->default('EUR')
                            ->requiredWith('salary_min,salary_max'),
                        Select::make('salary_period')
                            ->label(__('admin.job_roles.fields.salary_period'))
                            ->options(SalaryPeriod::options())
                            ->default(SalaryPeriod::Year->value)
                            ->requiredWith('salary_min,salary_max'),
                    ]),

                Section::make(__('admin.job_roles.sections.sharing'))
                    ->columns(['md' => 2])
                    ->schema([
                        Select::make('share_image_id')
                            ->label(__('admin.job_roles.fields.share_image'))
                            ->helperText(__('admin.job_roles.fields.share_image_help'))
                            ->relationship('shareImage', 'title')
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }
}
