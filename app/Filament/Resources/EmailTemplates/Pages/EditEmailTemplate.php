<?php

namespace App\Filament\Resources\EmailTemplates\Pages;

use App\Filament\Concerns\ManagesTranslationReview;
use App\Filament\Resources\EmailTemplates\EmailTemplateResource;
use App\Mail\EmailTemplateTestMail;
use App\Models\EmailTemplate;
use App\Services\EmailOutbox;
use App\Support\Locales;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditEmailTemplate extends EditRecord
{
    use ManagesTranslationReview;

    protected static string $resource = EmailTemplateResource::class;

    public function getTitle(): string
    {
        /** @var EmailTemplate $template */
        $template = $this->getRecord();

        return $template->key->label();
    }

    protected function getHeaderActions(): array
    {
        return [
            // Sends the SAVED version with example values to the signed-in user.
            Action::make('sendTest')
                ->label(__('admin.email_templates.actions.send_test'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('gray')
                ->modalDescription(fn (): string => __('admin.email_templates.actions.send_test_help', ['email' => auth()->user()->email]))
                ->schema([
                    Radio::make('locale')
                        ->label(__('admin.email_templates.fields.language'))
                        ->options(collect(Locales::all())->mapWithKeys(fn (string $locale) => [$locale => Locales::name($locale)])->all())
                        ->default(Locales::source())
                        ->inline()
                        ->required(),
                ])
                ->action(function (array $data, EmailOutbox $outbox) {
                    /** @var EmailTemplate $template */
                    $template = $this->getRecord();

                    $outbox->queue(new EmailTemplateTestMail($template->key), auth()->user()->email, $data['locale'], template: $template->key->value);

                    Notification::make()
                        ->success()
                        ->title(__('admin.email_templates.actions.test_queued', ['email' => auth()->user()->email]))
                        ->send();
                }),
        ];
    }
}
