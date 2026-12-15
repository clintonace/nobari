<?php

namespace App\Filament\Resources\Candidates\Pages;

use App\Filament\Recruitment\MessageActions;
use App\Filament\Resources\Candidates\CandidateResource;
use App\Models\Candidate;
use App\Services\Recruitment\CandidateDataExport;
use App\Services\Recruitment\CandidateEraser;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * One candidate. Every opening of this page is written to the activity log
 * (who looked at which profile, and when).
 *
 * Phase 8 adds the data export (ZIP with the data as JSON and the CV;
 * Export:Candidate) and a delete that has to be confirmed by typing the
 * candidate's email address (Delete:Candidate, super_admin by default).
 * Both are logged.
 */
class ViewCandidate extends ViewRecord
{
    protected static string $resource = CandidateResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        activity('recruitment')
            ->performedOn($this->getRecord())
            ->causedBy(auth()->user())
            ->event('viewed')
            ->log('viewed');
    }

    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getHeaderActions(): array
    {
        return [
            self::downloadCvAction(),
            // Phase 11 addition: a message by email and in the dashboard inbox.
            MessageActions::single(),
            ActionGroup::make([
                $this->exportDataAction(),
                $this->eraseAction(),
            ])
                ->label(__('admin.candidates.actions.more'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }

    /** Opens a fresh signed link, so the download never uses an expired one. */
    public static function downloadCvAction(): Action
    {
        return Action::make('downloadCv')
            ->label(__('admin.candidates.actions.download_cv'))
            ->icon(Heroicon::OutlinedDocumentArrowDown)
            ->visible(fn (Candidate $record): bool => filled($record->cv_path) && (bool) auth()->user()?->can('view', $record))
            ->action(fn (Candidate $record, $livewire) => $livewire->redirect(CandidateResource::cvDownloadUrl($record)));
    }

    /** Data access request: everything we hold, as a ZIP (never stored on the server). */
    public function exportDataAction(): Action
    {
        return Action::make('exportData')
            ->label(__('admin.candidates.export_data.label'))
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->visible(fn (Candidate $record): bool => ! $record->isAnonymised() && (bool) auth()->user()?->can('export', Candidate::class))
            ->modalHeading(__('admin.candidates.export_data.heading'))
            ->modalDescription(__('admin.candidates.export_data.help'))
            ->modalIcon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->schema([
                Toggle::make('notes')
                    ->label(__('admin.candidates.export_data.notes'))
                    ->helperText(__('admin.candidates.export_data.notes_help'))
                    ->default(true),
            ])
            ->modalSubmitActionLabel(__('admin.candidates.export_data.submit'))
            ->action(fn (Candidate $record, array $data) => app(CandidateDataExport::class)
                ->download($record, auth()->user(), (bool) ($data['notes'] ?? false)));
    }

    /** Right to erasure: type the email address to confirm. */
    public function eraseAction(): Action
    {
        return Action::make('erase')
            ->label(__('admin.candidates.erase.label'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->visible(fn (Candidate $record): bool => (bool) auth()->user()?->can('delete', $record))
            ->modalHeading(__('admin.candidates.erase.heading'))
            ->modalDescription(__('admin.candidates.erase.help'))
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalIconColor('danger')
            ->schema(fn (Candidate $record): array => [
                TextInput::make('confirm')
                    ->label(fn (): string => __('admin.candidates.erase.confirm', ['email' => $record->email]))
                    ->required()
                    ->autocomplete('off')
                    ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail) use ($record) {
                        if (Candidate::normalizeEmail((string) $value) !== $record->email) {
                            $fail(__('admin.candidates.erase.mismatch'));
                        }
                    }),
                Textarea::make('reason')
                    ->label(__('admin.candidates.erase.reason'))
                    ->helperText(__('admin.candidates.erase.reason_help'))
                    ->maxLength(500)
                    ->rows(2),
            ])
            ->modalSubmitActionLabel(__('admin.candidates.erase.submit'))
            ->action(function (Candidate $record, array $data) {
                app(CandidateEraser::class)->delete($record, auth()->user(), $data['reason'] ?? null);

                Notification::make()->success()->title(__('admin.candidates.erase.done'))->send();

                $this->redirect(CandidateResource::getUrl());
            });
    }
}
