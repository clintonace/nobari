<?php

namespace App\Filament\Resources\JobRoles\Pages;

use App\Filament\Concerns\ManagesTranslationReview;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Filament\Resources\JobRoles\Schemas\JobRolePublishing;
use App\Models\JobRole;
use App\Support\Locales;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property JobRole $record
 */
class EditJobRole extends EditRecord
{
    use ManagesTranslationReview {
        mutateFormDataBeforeFill as translationReviewBeforeFill;
        mutateFormDataBeforeSave as translationReviewBeforeSave;
    }

    protected static string $resource = JobRoleResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return JobRolePublishing::fill($this->translationReviewBeforeFill($data), $this->record);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return JobRolePublishing::prepare($this->translationReviewBeforeSave($data), $this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(collect(Locales::all())->map(
                fn (string $locale) => Action::make("view_{$locale}")
                    ->label(Locales::name($locale))
                    ->url(fn () => $this->record->publicUrl($locale))
                    ->openUrlInNewTab()
            )->all())
                ->label(__('admin.job_roles.actions.view'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->button(),
            DeleteAction::make(),
        ];
    }
}
