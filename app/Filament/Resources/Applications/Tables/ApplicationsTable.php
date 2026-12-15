<?php

namespace App\Filament\Resources\Applications\Tables;

use App\Filament\Recruitment\RecruitmentActions;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Application;
use App\Models\JobRole;
use App\Models\Tag;
use App\Support\Talent\ApplicationStatus;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The applications list. The search box searches the candidates' profiles
 * and CV text (MySQL full-text, Candidate::scopeMatching), so "Power BI"
 * finds everyone whose CV mentions it.
 */
class ApplicationsTable
{
    /** Filter values. */
    public const GENERAL = 'general';

    public const MINE = 'mine';

    public const UNASSIGNED = 'none';

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->visible()->with(['candidate.tags', 'reviewer', 'jobRole']))
            ->defaultSort('status_changed_at', 'desc')
            ->recordUrl(fn (Application $record): ?string => auth()->user()?->can('view', $record->candidate)
                ? CandidateResource::getUrl('view', ['record' => $record->candidate_id])
                : null)
            ->searchPlaceholder(__('admin.recruitment.search_placeholder'))
            // The full-text search splits the words itself ("Power BI" stays one phrase).
            ->splitSearchTerms(false)
            ->columns([
                TextColumn::make('candidate.name')
                    ->label(__('admin.applications.fields.candidate'))
                    ->description(fn (Application $record): string => $record->candidate->job_title)
                    ->weight('semibold')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas(
                        'candidate',
                        fn (Builder $candidates) => $candidates->matching($search),
                    )),
                TextColumn::make('role_title')
                    ->label(__('admin.applications.fields.role'))
                    ->state(fn (Application $record): string => $record->displayTitle())
                    ->color(fn (Application $record): ?string => $record->is_general ? 'gray' : null)
                    ->wrap(),
                TextColumn::make('status')
                    ->label(__('admin.recruitment.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ApplicationStatus $state): string => $state->label())
                    ->color(fn (ApplicationStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('reviewer.name')
                    ->label(__('admin.recruitment.fields.reviewer'))
                    ->placeholder(__('admin.recruitment.no_reviewer'))
                    ->toggleable(),
                TextColumn::make('candidate.tags.name')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->badge()
                    ->color('primary')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->toggleable(),
                TextColumn::make('status_changed_at')
                    ->label(__('admin.applications.fields.status_changed_at'))
                    ->since(config('careers.timezone'))
                    ->dateTimeTooltip('j M Y, H:i', config('careers.timezone'))
                    ->sortable()
                    ->color('gray'),
                TextColumn::make('applied_at')
                    ->label(__('admin.applications.fields.applied_at'))
                    ->date('j M Y', config('careers.timezone'))
                    ->sortable()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.recruitment.fields.status'))
                    ->multiple()
                    ->options(ApplicationStatus::options()),
                SelectFilter::make('role')
                    ->label(__('admin.applications.fields.role'))
                    ->options(fn (): array => self::roleOptions())
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => $query->forRole($data['value'] ?? null)),
                SelectFilter::make('reviewer')
                    ->label(__('admin.recruitment.fields.reviewer'))
                    ->options(fn (): array => self::reviewerFilterOptions())
                    ->query(fn (Builder $query, array $data) => self::filterReviewer($query, $data['value'] ?? null)),
                SelectFilter::make('tags')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->multiple()
                    ->searchable()
                    ->options(fn (): array => Tag::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(function (Builder $query, array $data) {
                        foreach ((array) ($data['values'] ?? []) as $tagId) {
                            $query->whereHas('candidate.tags', fn (Builder $tags) => $tags->whereKey($tagId));
                        }

                        return $query;
                    }),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                RecruitmentActions::sendEmail(),
                Action::make('open')
                    ->label(__('admin.applications.open_candidate'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->iconButton()
                    ->tooltip(__('admin.applications.open_candidate'))
                    ->visible(fn (Application $record): bool => (bool) auth()->user()?->can('view', $record->candidate))
                    ->url(fn (Application $record): string => CandidateResource::getUrl('view', ['record' => $record->candidate_id])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RecruitmentActions::changeStatusBulk(),
                    RecruitmentActions::assignReviewerBulk(),
                    RecruitmentActions::addTagBulk(),
                    RecruitmentActions::sendEmailBulk(),
                ])->label(__('admin.recruitment.actions.bulk')),
            ]);
    }

    /** @return array<string, string> "Talent Network (general)" and the roles, newest first. */
    public static function roleOptions(): array
    {
        return [self::GENERAL => __('admin.applications.general')]
            + JobRole::query()->orderByDesc('published_at')->get()
                ->mapWithKeys(fn (JobRole $role) => [(string) $role->id => (string) $role->translated('title')])
                ->all();
    }

    /** @return array<string, string> */
    public static function reviewerFilterOptions(): array
    {
        return [
            self::MINE => __('admin.recruitment.filters.mine'),
            self::UNASSIGNED => __('admin.recruitment.no_reviewer'),
        ] + collect(RecruitmentActions::reviewerOptions())->mapWithKeys(fn (string $name, int $id) => [(string) $id => $name])->all();
    }

    /** @param  Builder<Application>  $query */
    public static function filterReviewer(Builder $query, ?string $value): Builder
    {
        return match (true) {
            blank($value) => $query,
            $value === self::MINE => $query->where('reviewer_id', auth()->id()),
            $value === self::UNASSIGNED => $query->whereNull('reviewer_id'),
            default => $query->where('reviewer_id', (int) $value),
        };
    }
}
