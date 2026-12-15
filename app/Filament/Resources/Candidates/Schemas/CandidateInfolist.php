<?php

namespace App\Filament\Resources\Candidates\Schemas;

use App\Filament\Recruitment\RecruitmentActions;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Models\CandidateCv;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Models\Tag;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\FillMethod;
use App\Support\Talent\GermanLevel;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;

class CandidateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // A confirmed candidate sent new details that wait for their confirmation.
                Callout::make(__('admin.candidates.pending_update.heading'))
                    ->description(fn (Candidate $record): string => __('admin.candidates.pending_update.text', [
                        'date' => Carbon::parse($record->pending_update['submitted_at'] ?? now())->timezone(config('careers.timezone'))->format('j M Y, H:i'),
                    ]))
                    ->warning()
                    ->visible(fn (Candidate $record): bool => filled($record->pending_update)),

                // Phase 8: the consent ended and the personal data was removed.
                Callout::make(__('admin.candidates.anonymised.heading'))
                    ->description(fn (Candidate $record): string => __('admin.candidates.anonymised.text', [
                        'date' => $record->anonymised_at?->timezone(config('careers.timezone'))->format('j M Y'),
                    ]))
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->visible(fn (Candidate $record): bool => $record->isAnonymised()),

                // Phase 8: the recruiters' own labels.
                Section::make(__('admin.recruitment.fields.tags'))
                    ->key('tags')
                    ->compact()
                    ->hidden(fn (Candidate $record): bool => $record->isAnonymised())
                    ->afterHeader([self::editTagsAction()])
                    ->schema([
                        TextEntry::make('tags.name')
                            ->hiddenLabel()
                            ->badge()
                            ->color('primary')
                            ->placeholder(__('admin.recruitment.tags.none')),
                    ]),

                Section::make(__('admin.candidates.sections.contact'))
                    ->columns(['md' => 2, 'xl' => 3])
                    ->schema([
                        TextEntry::make('name')->label(__('admin.candidates.fields.name')),
                        TextEntry::make('email')->label(__('admin.candidates.fields.email'))->copyable(),
                        TextEntry::make('phone')->label(__('admin.candidates.fields.phone'))->copyable(),
                        TextEntry::make('location')
                            ->label(__('admin.candidates.fields.location'))
                            ->state(fn (Candidate $record): string => trim($record->city.', '.Countries::name($record->country), ', ')),
                        TextEntry::make('preferred_locale')
                            ->label(__('admin.candidates.fields.preferred_locale'))
                            ->formatStateUsing(fn (string $state): string => Locales::name($state)),
                        TextEntry::make('status')
                            ->label(__('admin.candidates.fields.status'))
                            ->badge()
                            ->formatStateUsing(fn (CandidateStatus $state): string => $state->label())
                            ->color(fn (CandidateStatus $state): string => $state->color()),
                        TextEntry::make('email_verified_at')
                            ->label(__('admin.candidates.fields.email_verified_at'))
                            ->dateTime('j M Y, H:i', config('careers.timezone'))
                            ->placeholder(__('admin.candidates.not_confirmed')),
                        TextEntry::make('created_at')
                            ->label(__('admin.candidates.fields.created_at'))
                            ->dateTime('j M Y, H:i', config('careers.timezone')),
                    ]),

                Section::make(__('admin.candidates.sections.experience'))
                    ->columns(['md' => 2, 'xl' => 3])
                    ->schema([
                        TextEntry::make('discipline')
                            ->label(__('admin.candidates.fields.discipline'))
                            ->formatStateUsing(fn ($state): string => $state->label()),
                        TextEntry::make('job_title')->label(__('admin.candidates.fields.job_title')),
                        TextEntry::make('experience_level')
                            ->label(__('admin.candidates.fields.experience_level'))
                            ->formatStateUsing(fn ($state): string => $state->label()),
                        TextEntry::make('preferred_role')
                            ->label(__('admin.candidates.fields.preferred_role'))
                            ->placeholder('—'),
                        // Phase 11: set by the candidate on their dashboard.
                        TextEntry::make('german_level')
                            ->label(__('admin.candidates.fields.german_level'))
                            ->formatStateUsing(fn (?GermanLevel $state): string => $state?->label() ?? '—')
                            ->placeholder('—'),
                        TextEntry::make('work_arrangement')
                            ->label(__('admin.candidates.fields.work_arrangement'))
                            ->formatStateUsing(fn ($state): string => $state->label()),
                        TextEntry::make('availability')
                            ->label(__('admin.candidates.fields.availability'))
                            ->formatStateUsing(fn ($state): string => $state->label()),
                        TextEntry::make('skills.name')
                            ->label(__('admin.candidates.fields.skills'))
                            ->badge()
                            ->color('gray')
                            ->columnSpanFull(),
                        TextEntry::make('linkedin_url')
                            ->label(__('admin.candidates.fields.linkedin_url'))
                            ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true)
                            ->placeholder('—'),
                        TextEntry::make('portfolio_url')
                            ->label(__('admin.candidates.fields.portfolio_url'))
                            ->url(fn (?string $state): ?string => $state, shouldOpenInNewTab: true)
                            ->placeholder('—'),
                        TextEntry::make('statement')
                            ->label(__('admin.candidates.fields.statement'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),

                // Phase 11 addition: steps 4 and 5 of the Talent Network form,
                // or the dashboard's "Education & experience".
                Section::make(__('admin.candidates.sections.educations'))
                    ->collapsible()
                    ->schema([
                        TextEntry::make('no_educations')
                            ->hiddenLabel()
                            ->state(__('admin.candidates.fields.no_educations'))
                            ->color('gray')
                            ->visible(fn (Candidate $record): bool => ! $record->educations()->exists()),
                        RepeatableEntry::make('educations')
                            ->hiddenLabel()
                            ->visible(fn (Candidate $record): bool => $record->educations()->exists())
                            ->columns(['md' => 2, 'xl' => 4])
                            ->schema([
                                TextEntry::make('qualification')
                                    ->label(__('admin.candidates.fields.edu_qualification'))
                                    ->weight('semibold'),
                                TextEntry::make('field_of_study')
                                    ->label(__('admin.candidates.fields.edu_field'))
                                    ->placeholder('—'),
                                TextEntry::make('institution')
                                    ->label(__('admin.candidates.fields.edu_institution'))
                                    ->state(fn (CandidateEducation $record): string => collect([$record->institution, $record->countryName()])->filter()->implode(', ')),
                                TextEntry::make('period')
                                    ->label(__('admin.candidates.fields.period'))
                                    ->state(fn (CandidateEducation $record): ?string => $record->period())
                                    ->placeholder('—'),
                            ]),
                    ]),

                Section::make(__('admin.candidates.sections.experiences'))
                    ->collapsible()
                    ->schema([
                        TextEntry::make('no_experiences')
                            ->hiddenLabel()
                            ->state(__('admin.candidates.fields.no_experiences'))
                            ->color('gray')
                            ->visible(fn (Candidate $record): bool => ! $record->experiences()->exists()),
                        RepeatableEntry::make('experiences')
                            ->hiddenLabel()
                            ->visible(fn (Candidate $record): bool => $record->experiences()->exists())
                            ->columns(['md' => 2, 'xl' => 4])
                            ->schema([
                                TextEntry::make('job_title')
                                    ->label(__('admin.candidates.fields.exp_job_title'))
                                    ->weight('semibold'),
                                TextEntry::make('employer')
                                    ->label(__('admin.candidates.fields.exp_employer')),
                                TextEntry::make('location')
                                    ->label(__('admin.candidates.fields.exp_location'))
                                    ->placeholder('—'),
                                TextEntry::make('period')
                                    ->label(__('admin.candidates.fields.period'))
                                    ->state(fn (CandidateExperience $record): string => $record->period()),
                                TextEntry::make('description')
                                    ->label(__('admin.candidates.fields.exp_description'))
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ]),
                    ]),

                Section::make(__('admin.candidates.sections.cv'))
                    ->columns(['md' => 3])
                    ->schema([
                        TextEntry::make('cv_original_name')
                            ->label(__('admin.candidates.fields.cv_original_name'))
                            ->placeholder(__('admin.candidates.no_cv')),
                        TextEntry::make('cv_size')
                            ->label(__('admin.candidates.fields.cv_size'))
                            ->formatStateUsing(fn (?int $state): string => $state ? Number::fileSize($state, 1) : '—'),
                        TextEntry::make('cv_uploaded_at')
                            ->label(__('admin.candidates.fields.cv_uploaded_at'))
                            ->dateTime('j M Y, H:i', config('careers.timezone'))
                            ->placeholder('—'),
                        // CV autofill (Phase 7), of the latest submission.
                        TextEntry::make('autofill_used')
                            ->label(__('admin.candidates.fields.autofill'))
                            ->state(fn (Candidate $record): string => $record->autofill_used
                                ? trans_choice('admin.candidates.fields.autofill_used', $record->fields_edited_count, ['count' => $record->fields_edited_count])
                                : __('admin.candidates.fields.autofill_not_used')),
                        // How the form was filled in (Phase 9).
                        TextEntry::make('fill_method')
                            ->label(__('admin.candidates.fields.fill_method'))
                            ->formatStateUsing(fn (?FillMethod $state): string => $state?->adminLabel() ?? '—')
                            ->placeholder('—'),
                        TextEntry::make('cv_help')
                            ->hiddenLabel()
                            ->state(__('admin.candidates.cv_help', ['minutes' => (int) config('talent.cv.link_minutes')]))
                            ->color('gray')
                            ->columnSpanFull(),
                        // Phase 11: CVs the candidate replaced (dashboard or a confirmed new form).
                        RepeatableEntry::make('cvVersions')
                            ->label(__('admin.candidates.fields.cv_history'))
                            ->visible(fn (Candidate $record): bool => $record->cvVersions()->exists())
                            ->columnSpanFull()
                            ->columns(3)
                            ->schema([
                                TextEntry::make('original_name')
                                    ->label(__('admin.candidates.fields.cv_original_name'))
                                    ->url(fn (CandidateCv $record): string => CandidateResource::cvDownloadUrl($record->candidate, $record))
                                    ->color('primary')
                                    ->placeholder('—'),
                                TextEntry::make('uploaded_at')
                                    ->label(__('admin.candidates.fields.cv_uploaded_at'))
                                    ->dateTime('j M Y, H:i', config('careers.timezone'))
                                    ->placeholder('—'),
                                TextEntry::make('replaced_at')
                                    ->label(__('admin.candidates.fields.cv_replaced_at'))
                                    ->dateTime('j M Y, H:i', config('careers.timezone')),
                            ]),
                    ]),

                // Phase 11: the candidate dashboard.
                Section::make(__('admin.candidates.sections.account'))
                    ->columns(['md' => 2, 'xl' => 4])
                    ->collapsible()
                    ->schema([
                        TextEntry::make('password_set_at')
                            ->label(__('admin.candidates.fields.account_since'))
                            ->dateTime('j M Y, H:i', config('careers.timezone'))
                            ->placeholder(__('admin.candidates.fields.account_none')),
                        TextEntry::make('last_login_at')
                            ->label(__('admin.candidates.fields.last_login_at'))
                            ->dateTime('j M Y, H:i', config('careers.timezone'))
                            ->placeholder('—'),
                        TextEntry::make('two_factor')
                            ->label(__('admin.candidates.fields.two_factor'))
                            ->state(fn (Candidate $record): string => $record->two_factor_confirmed_at ? __('admin.candidates.fields.yes') : __('admin.candidates.fields.no')),
                        TextEntry::make('job_alerts')
                            ->label(__('admin.candidates.fields.job_alerts'))
                            ->state(fn (Candidate $record): string => $record->job_alerts ? __('admin.candidates.fields.yes') : __('admin.candidates.fields.no')),
                    ]),

                Section::make(__('admin.candidates.sections.source'))
                    ->collapsible()
                    ->collapsed()
                    ->visible(fn (Candidate $record): bool => filled($record->source))
                    ->schema([
                        KeyValueEntry::make('source')
                            ->hiddenLabel()
                            ->keyLabel(__('admin.candidates.fields.source_key'))
                            ->valueLabel(__('admin.candidates.fields.source_value')),
                    ]),
            ]);
    }

    /** Replaces the candidate's tags (new names become new tags). */
    public static function editTagsAction(): Action
    {
        return Action::make('editTags')
            ->label(__('admin.recruitment.tags.edit'))
            ->icon(Heroicon::OutlinedTag)
            ->link()
            ->visible(fn (Candidate $record): bool => RecruitmentActions::canTag() && ! $record->isAnonymised())
            ->fillForm(fn (Candidate $record): array => ['tags' => $record->tags->pluck('name')->all()])
            ->schema([
                TagsInput::make('tags')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->suggestions(fn (): array => RecruitmentActions::tagSuggestions())
                    ->nestedRecursiveRules(['max:'.Tag::MAX_LENGTH]),
            ])
            ->action(function (Candidate $record, array $data) {
                $record->tags()->sync(Tag::idsFor((array) ($data['tags'] ?? [])));
                $record->unsetRelation('tags');
            })
            ->successNotificationTitle(__('admin.recruitment.tags.saved'));
    }
}
