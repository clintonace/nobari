<?php

namespace App\Filament\Recruitment;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Resources\Broadcasts\Schemas\BroadcastForm;
use App\Models\Broadcast;
use App\Models\Candidate;
use App\Services\Messages\BroadcastAudience;
use App\Services\Messages\BroadcastSender;
use App\Services\Recruitment\RecruitmentMailer;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;

/**
 * "Send a message" (Phase 11 addition) to the candidates ticked in the list,
 * or to one candidate from their page: the same message as Recruitment →
 * Messages, with the recipients already chosen. Candidates who have not
 * confirmed their email address (or were anonymised) are skipped.
 * Needs Create:Broadcast.
 */
final class MessageActions
{
    public static function canSend(): bool
    {
        return (bool) auth()->user()?->can('create', Broadcast::class);
    }

    public static function bulk(): BulkAction
    {
        return BulkAction::make('sendMessage')
            ->label(__('admin.broadcasts.actions.send'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->visible(fn (): bool => self::canSend())
            ->modalHeading(__('admin.broadcasts.actions.send'))
            ->modalDescription(fn (Collection $records): string => BroadcastForm::countLine(self::audience($records->modelKeys())))
            ->schema(BroadcastForm::messageFields())
            ->modalSubmitActionLabel(__('admin.broadcasts.send'))
            ->action(fn (Collection $records, array $data) => self::send($records->modelKeys(), $data))
            ->deselectRecordsAfterCompletion();
    }

    public static function single(): Action
    {
        return Action::make('sendMessage')
            ->label(__('admin.broadcasts.actions.send'))
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->visible(fn (Candidate $record): bool => self::canSend() && RecruitmentMailer::canEmail($record))
            ->modalHeading(fn (Candidate $record): string => __('admin.broadcasts.actions.send_to', ['name' => $record->name]))
            ->schema(BroadcastForm::messageFields())
            ->modalSubmitActionLabel(__('admin.broadcasts.send'))
            ->action(fn (Candidate $record, array $data) => self::send([$record->getKey()], $data));
    }

    /** @param  list<int|string>  $ids */
    private static function audience(array $ids): BroadcastAudience
    {
        return BroadcastAudience::from(['mode' => BroadcastAudience::CANDIDATES, 'candidates' => $ids]);
    }

    /**
     * @param  list<int|string>  $ids
     * @param  array<string, mixed>  $data
     */
    private static function send(array $ids, array $data): void
    {
        $audience = self::audience($ids);
        $reachable = $audience->query()->pluck('id')->all();

        if ($reachable === []) {
            Notification::make()->warning()->title(__('admin.broadcasts.none_reachable'))->send();

            return;
        }

        try {
            $broadcast = app(BroadcastSender::class)->send(
                $data['subject'] ?? [],
                $data['body'] ?? [],
                self::audience($reachable),
                auth()->user(),
            );
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title(__('admin.broadcasts.text_missing'))->send();

            return;
        }

        $skipped = count($ids) - $broadcast->recipients_count;

        Notification::make()
            ->success()
            ->title(trans_choice('admin.broadcasts.sent', $broadcast->recipients_count, ['count' => $broadcast->recipients_count]))
            ->body($skipped > 0 ? trans_choice('admin.broadcasts.skipped', $skipped, ['count' => $skipped]) : null)
            ->actions([
                Action::make('open')
                    ->label(__('admin.broadcasts.open'))
                    ->url(BroadcastResource::getUrl('view', ['record' => $broadcast])),
            ])
            ->send();
    }
}
