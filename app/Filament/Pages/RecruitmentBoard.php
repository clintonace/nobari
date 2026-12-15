<?php

namespace App\Filament\Pages;

use App\Filament\Recruitment\RecruitmentActions;
use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Applications\Tables\ApplicationsTable;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Application;
use App\Services\Recruitment\Pipeline;
use App\Services\Recruitment\RecruitmentMailer;
use App\Services\Recruitment\RecruitmentRefused;
use App\Support\Talent\ApplicationStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * The recruitment board (Phase 8): one column per status, a card per
 * application. Drag a card to another column, or use its "Move to" menu
 * (keyboard and touch), to change the status; every move is written to the
 * activity log. After a move to a status with an email (Shortlisted,
 * Assessment, Interview and the outcomes) the board offers to send it.
 *
 * New holds unconfirmed applications: nothing can be moved into or out of it.
 * Each column shows the talent.recruitment.board_limit most recently moved
 * cards; the applications list has them all.
 *
 * Access: ViewAny:Application; moving needs Update:Application.
 */
class RecruitmentBoard extends Page
{
    protected string $view = 'filament.admin.pages.recruitment-board';

    protected static ?string $slug = 'recruitment-board';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 0;

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public ?string $role = null;

    #[Url]
    public ?string $reviewer = null;

    #[Url(except: '')]
    public string $search = '';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', Application::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.recruitment.board.navigation');
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public function getTitle(): string|Htmlable
    {
        return __('admin.recruitment.board.title');
    }

    public function getSubheading(): ?string
    {
        return __('admin.recruitment.board.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('list')
                ->label(__('admin.recruitment.board.list'))
                ->icon(Heroicon::OutlinedQueueList)
                ->color('gray')
                ->url(ApplicationResource::getUrl()),
        ];
    }

    /**
     * The columns with their cards, in pipeline order.
     *
     * @return list<array{status: ApplicationStatus, count: int, cards: Collection<int, Application>}>
     */
    public function getColumns(): array
    {
        $counts = $this->query()
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $limit = (int) config('talent.recruitment.board_limit');

        return array_map(fn (ApplicationStatus $status) => [
            'status' => $status,
            'count' => (int) ($counts[$status->value] ?? 0),
            'cards' => ($counts[$status->value] ?? 0) > 0
                ? $this->query()
                    ->where('status', $status)
                    ->with(['candidate.tags', 'reviewer', 'jobRole'])
                    ->orderByDesc('status_changed_at')
                    ->orderByDesc('id')
                    ->limit($limit)
                    ->get()
                : new Collection,
        ], ApplicationStatus::cases());
    }

    /** @return Builder<Application> */
    private function query(): Builder
    {
        $query = Application::query()->visible()->forRole($this->role);

        ApplicationsTable::filterReviewer($query, $this->reviewer);

        if (filled(trim($this->search))) {
            $query->whereHas('candidate', fn (Builder $candidates) => $candidates->matching($this->search));
        }

        return $query;
    }

    /** @return array<string, string> */
    public function getRoleOptions(): array
    {
        return ApplicationsTable::roleOptions();
    }

    /** @return array<string, string> */
    public function getReviewerOptions(): array
    {
        return ApplicationsTable::reviewerFilterOptions();
    }

    /** @return array<string, string> Where a card can be moved (not New). */
    public function getMoveOptions(): array
    {
        return RecruitmentActions::statusOptions();
    }

    public function canMove(): bool
    {
        return RecruitmentActions::canManage();
    }

    public function candidateUrl(Application $application): ?string
    {
        return auth()->user()?->can('view', $application->candidate)
            ? CandidateResource::getUrl('view', ['record' => $application->candidate_id])
            : null;
    }

    public function resetFilters(): void
    {
        $this->reset('role', 'reviewer', 'search');
    }

    /** Called by a drop on a column, or by a card's "Move to" menu. */
    public function moveApplication(int $application, string $status): void
    {
        $record = Application::query()->visible()->with('candidate')->find($application);
        $to = ApplicationStatus::tryFrom($status);

        if ($record === null || $to === null) {
            return;
        }

        abort_unless(auth()->user()?->can('update', $record), 403);

        try {
            $moved = app(Pipeline::class)->move($record, $to);
        } catch (RecruitmentRefused $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        if (! $moved) {
            return;
        }

        Notification::make()
            ->success()
            ->title(__('admin.recruitment.board.moved', ['name' => $record->candidate->name, 'status' => $to->label()]))
            ->send();

        if ($to->emailTemplate() !== null && RecruitmentMailer::canEmail($record->candidate)) {
            $this->mountAction('notify', ['application' => $record->getKey()]);
        }
    }

    /** "Send the candidate an email?" after a move (cancel = no email). */
    public function notifyAction(): Action
    {
        return Action::make('notify')
            ->modalHeading(fn (array $arguments): string => __('admin.recruitment.board.notify_heading', [
                'name' => $this->notifyRecord($arguments)?->candidate->name,
            ]))
            ->modalDescription(__('admin.recruitment.board.notify_help'))
            ->modalIcon(Heroicon::OutlinedEnvelope)
            ->schema(RecruitmentActions::emailFields())
            ->fillForm(fn (array $arguments): array => [
                'template' => $this->notifyRecord($arguments)?->status->emailTemplate()?->value,
            ])
            ->modalSubmitActionLabel(__('admin.recruitment.email.send'))
            ->modalCancelActionLabel(__('admin.recruitment.board.dont_send'))
            ->action(function (array $arguments, array $data) {
                $record = $this->notifyRecord($arguments);

                if ($record !== null) {
                    RecruitmentActions::sendOne($record, $data);
                }
            });
    }

    private function notifyRecord(array $arguments): ?Application
    {
        $record = Application::query()->visible()->with('candidate')->find($arguments['application'] ?? null);

        return $record !== null && auth()->user()?->can('update', $record) ? $record : null;
    }
}
