<?php

namespace App\Filament\Resources\Broadcasts\Pages;

use App\Filament\Resources\Broadcasts\BroadcastResource;
use App\Filament\Resources\Broadcasts\Schemas\BroadcastForm;
use App\Models\Broadcast;
use App\Services\Messages\BroadcastAudience;
use App\Services\Messages\BroadcastSender;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * "New message": asks to confirm with the number of recipients, then sends
 * (App\Services\Messages\BroadcastSender) and opens the sent message.
 */
class CreateBroadcast extends CreateRecord
{
    protected static string $resource = BroadcastResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string
    {
        return __('admin.broadcasts.new');
    }

    protected function getCreateFormAction(): Action
    {
        return Action::make('create')
            ->label(__('admin.broadcasts.send'))
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedPaperAirplane)
            ->modalHeading(__('admin.broadcasts.confirm_heading'))
            ->modalDescription(fn (): string => BroadcastForm::countLine($this->audience()).' '.__('admin.broadcasts.confirm_text'))
            ->modalSubmitActionLabel(__('admin.broadcasts.send'))
            ->action(fn () => $this->create());
    }

    protected function handleRecordCreation(array $data): Model
    {
        $audience = BroadcastAudience::from($data);

        if ($audience->isEmpty() || $audience->count() === 0) {
            Notification::make()->warning()->title(__('admin.broadcasts.count_none'))->send();

            $this->halt();
        }

        try {
            return app(BroadcastSender::class)->send($data['subject'] ?? [], $data['body'] ?? [], $audience, auth()->user());
        } catch (InvalidArgumentException) {
            Notification::make()->danger()->title(__('admin.broadcasts.text_missing'))->send();

            $this->halt();
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        /** @var Broadcast $broadcast */
        $broadcast = $this->record;

        return trans_choice('admin.broadcasts.sent', $broadcast->recipients_count, ['count' => $broadcast->recipients_count]);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }

    private function audience(): BroadcastAudience
    {
        return BroadcastAudience::from($this->data ?? []);
    }
}
