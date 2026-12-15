<?php

namespace App\Filament\Recruitment;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\Tag;
use App\Models\User;
use App\Services\Recruitment\Pipeline;
use App\Services\Recruitment\RecruitmentMailer;
use App\Services\Recruitment\RecruitmentRefused;
use App\Support\Email\EmailTemplateKey;
use App\Support\Talent\ApplicationStatus;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * The recruitment actions shared by the board, the applications list and the
 * candidate page: change status, assign a reviewer, add tags, send a
 * recruitment email. Each needs Update:Application (tags: Update:Candidate).
 */
class RecruitmentActions
{
    public static function canManage(): bool
    {
        return (bool) auth()->user()?->can('updateAny', Application::class);
    }

    public static function canTag(): bool
    {
        return (bool) auth()->user()?->can('Update:Candidate');
    }

    /**
     * Staff who can be assigned as reviewer (they can work on applications).
     *
     * @return array<int, string>
     */
    public static function reviewerOptions(): array
    {
        return User::query()->orderBy('name')->get()
            ->filter(fn (User $user) => $user->can('Update:Application'))
            ->mapWithKeys(fn (User $user) => [$user->getKey() => $user->name])
            ->all();
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return collect(ApplicationStatus::choosable())->mapWithKeys(fn (ApplicationStatus $status) => [$status->value => $status->label()])->all();
    }

    /** @return array<string, string> */
    public static function tagSuggestions(): array
    {
        return Tag::query()->orderBy('name')->limit(200)->pluck('name')->all();
    }

    /**
     * Template and message fields of a recruitment email.
     *
     * @return list<Component>
     */
    public static function emailFields(): array
    {
        return [
            Select::make('template')
                ->label(__('admin.recruitment.email.template'))
                ->options(EmailTemplateKey::recruitmentOptions())
                ->required()
                ->live()
                ->native(false),
            Textarea::make('message')
                ->label(__('admin.recruitment.email.message'))
                ->helperText(fn (Get $get): string => EmailTemplateKey::tryFrom((string) $get('template'))?->needsMessage()
                    ? __('admin.recruitment.email.message_required_help')
                    : __('admin.recruitment.email.message_help'))
                ->required(fn (Get $get): bool => (bool) EmailTemplateKey::tryFrom((string) $get('template'))?->needsMessage())
                ->maxLength(RecruitmentMailer::MAX_MESSAGE)
                ->rows(5),
        ];
    }

    // ------------------------------------------------------------------
    // Bulk actions (records are applications)
    // ------------------------------------------------------------------

    public static function changeStatusBulk(): BulkAction
    {
        return BulkAction::make('changeStatus')
            ->label(__('admin.recruitment.actions.change_status'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (): bool => self::canManage())
            ->schema([
                Select::make('status')
                    ->label(__('admin.recruitment.fields.status'))
                    ->options(self::statusOptions())
                    ->required()
                    ->native(false),
            ])
            ->modalDescription(__('admin.recruitment.actions.change_status_help'))
            ->action(function (Collection $records, array $data) {
                $result = app(Pipeline::class)->moveMany($records->load('candidate'), ApplicationStatus::from($data['status']));

                self::summary('moved', $result['moved'], $result['skipped']);
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function assignReviewerBulk(): BulkAction
    {
        return BulkAction::make('assignReviewer')
            ->label(__('admin.recruitment.actions.assign_reviewer'))
            ->icon(Heroicon::OutlinedUserCircle)
            ->visible(fn (): bool => self::canManage())
            ->schema([
                Select::make('reviewer_id')
                    ->label(__('admin.recruitment.fields.reviewer'))
                    ->options(fn (): array => self::reviewerOptions())
                    ->placeholder(__('admin.recruitment.no_reviewer'))
                    ->searchable(),
            ])
            ->action(function (Collection $records, array $data) {
                $reviewer = filled($data['reviewer_id'] ?? null) ? User::query()->find($data['reviewer_id']) : null;
                $done = 0;
                $skipped = 0;

                foreach ($records->load('candidate') as $application) {
                    try {
                        app(Pipeline::class)->assignReviewer($application, $reviewer) ? $done++ : $skipped++;
                    } catch (RecruitmentRefused) {
                        $skipped++;
                    }
                }

                self::summary('assigned', $done, $skipped);
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function addTagBulk(): BulkAction
    {
        return BulkAction::make('addTag')
            ->label(__('admin.recruitment.actions.add_tag'))
            ->icon(Heroicon::OutlinedTag)
            ->visible(fn (): bool => self::canTag())
            ->schema([
                TagsInput::make('tags')
                    ->label(__('admin.recruitment.fields.tags'))
                    ->suggestions(fn (): array => self::tagSuggestions())
                    ->nestedRecursiveRules(['max:'.Tag::MAX_LENGTH])
                    ->required(),
            ])
            ->action(function (Collection $records, array $data) {
                $candidates = $records->first() instanceof Application
                    ? Candidate::query()->whereKey($records->pluck('candidate_id')->unique())->get()
                    : $records;

                $count = self::addTags($candidates, (array) $data['tags']);

                Notification::make()
                    ->success()
                    ->title(trans_choice('admin.recruitment.done.tagged', $count, ['count' => $count]))
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    public static function sendEmailBulk(): BulkAction
    {
        return BulkAction::make('sendEmail')
            ->label(__('admin.recruitment.actions.send_email'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->visible(fn (): bool => self::canManage())
            ->schema(self::emailFields())
            ->modalDescription(__('admin.recruitment.email.bulk_help'))
            ->modalSubmitActionLabel(__('admin.recruitment.email.send'))
            ->action(function (Collection $records, array $data) {
                $result = app(RecruitmentMailer::class)->sendMany(
                    $records->load('candidate'),
                    EmailTemplateKey::from($data['template']),
                    $data['message'] ?? null,
                );

                self::summary('emailed', $result['sent'], $result['skipped']);
            })
            ->deselectRecordsAfterCompletion();
    }

    // ------------------------------------------------------------------
    // One application
    // ------------------------------------------------------------------

    /** Send a recruitment email about one application (candidate page, applications list). */
    public static function sendEmail(): Action
    {
        return Action::make('sendEmail')
            ->label(__('admin.recruitment.actions.send_email'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->iconButton()
            ->tooltip(__('admin.recruitment.actions.send_email'))
            ->visible(fn (Application $record): bool => (bool) auth()->user()?->can('update', $record)
                && RecruitmentMailer::canEmail($record->candidate))
            ->schema(self::emailFields())
            ->fillForm(fn (Application $record): array => ['template' => $record->status->emailTemplate()?->value])
            ->modalSubmitActionLabel(__('admin.recruitment.email.send'))
            ->action(fn (Application $record, array $data) => self::sendOne($record, $data));
    }

    /** @param  array{template?: string|null, message?: string|null}  $data */
    public static function sendOne(Application $application, array $data): void
    {
        try {
            $log = app(RecruitmentMailer::class)->send($application, EmailTemplateKey::from((string) $data['template']), $data['message'] ?? null);
        } catch (RecruitmentRefused $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        $log
            ? Notification::make()->success()->title(__('admin.recruitment.done.email_queued', ['email' => $application->candidate->email]))->send()
            : Notification::make()->warning()->title(__('admin.recruitment.refused.cannot_email'))->send();
    }

    /**
     * Adds the tags to each candidate (keeping their other tags).
     *
     * @param  iterable<Candidate>  $candidates
     * @param  list<string>  $names
     * @return int candidates tagged
     */
    public static function addTags(iterable $candidates, array $names): int
    {
        $ids = Tag::idsFor($names);
        $count = 0;

        if ($ids === []) {
            return 0;
        }

        foreach ($candidates as $candidate) {
            if ($candidate->isAnonymised()) {
                continue;
            }

            $candidate->tags()->syncWithoutDetaching($ids);
            $count++;
        }

        return $count;
    }

    private static function summary(string $what, int $done, int $skipped): void
    {
        Notification::make()
            ->status($done > 0 ? 'success' : 'warning')
            ->title(trans_choice("admin.recruitment.done.{$what}", $done, ['count' => $done]))
            ->body($skipped > 0 ? trans_choice('admin.recruitment.done.skipped', $skipped, ['count' => $skipped]) : null)
            ->send();
    }
}
