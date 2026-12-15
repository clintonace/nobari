<?php

namespace App\Filament\Resources\Candidates\Tables;

use App\Filament\Recruitment\MessageActions;
use App\Filament\Recruitment\RecruitmentActions;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\Tag;
use App\Support\Countries;
use App\Support\Talent\ApplicationStatus;
use App\Support\Talent\CandidateCsvExport;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The candidates list. Phase 8: the search box is a full-text search across
 * the profile and the CV text (Candidate::scopeMatching); tags column, filter
 * and bulk action.
 */
class CandidatesTable
{
    /** Filter value for candidates who applied for no specific role. */
    public const NO_ROLE = 'none';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['skills', 'tags', 'applications']))
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder(__('admin.recruitment.search_placeholder'))
            // The full-text search splits the words itself ("Power BI" stays one phrase).
            ->splitSearchTerms(false)
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.candidates.fields.name'))
                    ->description(fn (Candidate $record): string => $record->email)
                    ->weight('semibold')
                    ->sortable()
                    ->searchable(query: fn (Builder $query, string $search) => $query->matching($search)),
                TextColumn::make('job_title')
                    ->label(__('admin.candidates.fields.job_title'))
                    ->description(fn (Candidate $record): string => $record->experience_level->label())
                    ->toggleable(),
                TextColumn::make('location')
                    ->label(__('admin.candidates.fields.location'))
                    ->state(fn (Candidate $record): string => trim($record->city.', '.Countries::name($record->country), ', '))
                    ->toggleable(),
                TextColumn::make('skills.name')
                    ->label(__('admin.candidates.fields.skills'))
                    ->badge()
                    ->color('gray')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->toggleable(),
                TextColumn::make('tags.name')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->badge()
                    ->color('primary')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->toggleable(),
                TextColumn::make('applied_for')
                    ->label(__('admin.candidates.fields.applied_for'))
                    ->state(fn (Candidate $record): array => $record->applications
                        ->reject(fn (Application $application) => $application->is_general)
                        ->map(fn (Application $application) => $application->role_title)
                        ->values()
                        ->all())
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->placeholder(__('admin.candidates.no_role'))
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('admin.candidates.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (CandidateStatus $state): string => $state->label())
                    ->color(fn (CandidateStatus $state): string => $state->color()),
                TextColumn::make('created_at')
                    ->label(__('admin.candidates.fields.created_at'))
                    ->date('j M Y')
                    ->sortable()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(__('admin.candidates.filters.role'))
                    ->options(fn (): array => [self::NO_ROLE => __('admin.candidates.no_role')]
                        + JobRole::query()->orderByDesc('published_at')->get()
                            ->mapWithKeys(fn (JobRole $role) => [$role->id => (string) $role->translated('title')])
                            ->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => match (true) {
                        blank($data['value'] ?? null) => $query,
                        $data['value'] === self::NO_ROLE => $query->whereDoesntHave('applications', fn (Builder $applications) => $applications->where('is_general', false)),
                        default => $query->whereHas('applications', fn (Builder $applications) => $applications->where('job_role_id', $data['value'])),
                    }),
                // Candidates with ALL the chosen skills.
                SelectFilter::make('skills')
                    ->label(__('admin.candidates.filters.skills'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Skill::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data) {
                        foreach ((array) ($data['values'] ?? []) as $skillId) {
                            $query->whereHas('skills', fn (Builder $skills) => $skills->whereKey($skillId));
                        }

                        return $query;
                    }),
                SelectFilter::make('tags')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Tag::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data) {
                        foreach ((array) ($data['values'] ?? []) as $tagId) {
                            $query->whereHas('tags', fn (Builder $tags) => $tags->whereKey($tagId));
                        }

                        return $query;
                    }),
                SelectFilter::make('experience_level')
                    ->label(__('admin.candidates.filters.experience'))
                    ->multiple()
                    ->options(ExperienceLevel::options()),
                SelectFilter::make('discipline')
                    ->label(__('admin.candidates.filters.discipline'))
                    ->multiple()
                    ->options(Discipline::options()),
                SelectFilter::make('application_status')
                    ->label(__('admin.candidates.filters.application_status'))
                    ->multiple()
                    ->options(ApplicationStatus::options())
                    ->query(fn (Builder $query, array $data) => filled($data['values'] ?? null)
                        ? $query->whereHas('applications', fn (Builder $applications) => $applications->whereIn('status', $data['values']))
                        : $query),
                SelectFilter::make('status')
                    ->label(__('admin.candidates.filters.status'))
                    ->options(CandidateStatus::options()),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make(),
                Action::make('downloadCv')
                    ->label(__('admin.candidates.actions.download_cv'))
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->iconButton()
                    ->tooltip(__('admin.candidates.actions.download_cv'))
                    ->visible(fn (Candidate $record): bool => filled($record->cv_path) && (bool) auth()->user()?->can('view', $record))
                    ->action(fn (Candidate $record, $livewire) => $livewire->redirect(CandidateResource::cvDownloadUrl($record))),
            ])
            ->toolbarActions([
                RecruitmentActions::addTagBulk(),
                // Phase 11 addition: a message by email and in the dashboard inbox.
                MessageActions::bulk(),
                BulkAction::make('export')
                    ->label(__('admin.candidates.actions.export_selected'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('export', Candidate::class))
                    ->action(fn (Collection $records) => CandidateCsvExport::download(
                        Candidate::query()->whereKey($records->modelKeys())->orderByDesc('created_at'),
                    )),
            ]);
    }
}
