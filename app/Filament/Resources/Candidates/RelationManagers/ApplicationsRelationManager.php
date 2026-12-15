<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Recruitment\RecruitmentActions;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Models\Application;
use App\Models\User;
use App\Services\Recruitment\Pipeline;
use App\Services\Recruitment\RecruitmentRefused;
use App\Support\Talent\ApplicationStatus;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The candidate's applications: the roles they applied for, or their general
 * Talent Network application. Status and reviewer are set right in the table
 * (Update:Application), through the same rules as the board
 * (App\Services\Recruitment\Pipeline); each change is in the activity log.
 * The envelope sends a recruitment email.
 */
class ApplicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'applications';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.candidates.tabs.applications');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->applications()->count();
    }

    /** Status changes are allowed on the view page. */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['candidate', 'jobRole', 'reviewer']))
            ->defaultSort('applied_at', 'desc')
            ->emptyStateHeading(__('admin.candidates.applications.empty'))
            ->emptyStateDescription(__('admin.candidates.applications.empty_help'))
            ->columns([
                TextColumn::make('role_title')
                    ->label(__('admin.candidates.applications.role'))
                    ->state(fn (Application $record): string => $record->displayTitle())
                    ->weight('semibold')
                    ->url(fn (Application $record): ?string => $record->job_role_id && auth()->user()?->can('update', $record->jobRole)
                        ? JobRoleResource::getUrl('edit', ['record' => $record->job_role_id])
                        : null),
                SelectColumn::make('status')
                    ->label(__('admin.candidates.applications.status'))
                    ->options(fn (Application $record): array => $record->status === ApplicationStatus::New
                        ? ApplicationStatus::options()
                        : RecruitmentActions::statusOptions())
                    ->selectablePlaceholder(false)
                    ->disabled(fn (Application $record): bool => ! $this->canChange($record))
                    ->tooltip(fn (Application $record): ?string => $record->status === ApplicationStatus::New ? __('admin.recruitment.board.new_locked') : null)
                    ->updateStateUsing(function (Application $record, ?string $state) {
                        $this->attempt(fn () => app(Pipeline::class)->move($record, ApplicationStatus::from((string) $state)));

                        return $record->refresh()->status->value;
                    }),
                SelectColumn::make('reviewer_id')
                    ->label(__('admin.recruitment.fields.reviewer'))
                    ->options(fn (): array => RecruitmentActions::reviewerOptions())
                    ->placeholder(__('admin.recruitment.no_reviewer'))
                    ->disabled(fn (Application $record): bool => ! $this->canChange($record))
                    ->updateStateUsing(function (Application $record, ?string $state) {
                        $this->attempt(fn () => app(Pipeline::class)->assignReviewer($record, filled($state) ? User::query()->find($state) : null));

                        return $record->refresh()->reviewer_id;
                    }),
                TextColumn::make('status_changed_at')
                    ->label(__('admin.applications.fields.status_changed_at'))
                    ->since(config('careers.timezone'))
                    ->dateTimeTooltip('j M Y, H:i', config('careers.timezone'))
                    ->color('gray'),
                TextColumn::make('applied_at')
                    ->label(__('admin.candidates.applications.applied_at'))
                    ->dateTime('j M Y, H:i', config('careers.timezone'))
                    ->color('gray'),
            ])
            ->recordActions([
                RecruitmentActions::sendEmail(),
            ]);
    }

    private function canChange(Application $record): bool
    {
        return $record->status !== ApplicationStatus::New
            && ! $this->getOwnerRecord()->isAnonymised()
            && (bool) auth()->user()?->can('update', $record);
    }

    private function attempt(callable $change): void
    {
        try {
            $change();
        } catch (RecruitmentRefused $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
        }
    }
}
