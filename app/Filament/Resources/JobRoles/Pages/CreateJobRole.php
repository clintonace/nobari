<?php

namespace App\Filament\Resources\JobRoles\Pages;

use App\Filament\Concerns\ManagesTranslationReview;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Filament\Resources\JobRoles\Schemas\JobRolePublishing;
use Filament\Resources\Pages\CreateRecord;

class CreateJobRole extends CreateRecord
{
    use ManagesTranslationReview {
        mutateFormDataBeforeCreate as translationReviewBeforeCreate;
    }

    protected static string $resource = JobRoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return JobRolePublishing::prepare($this->translationReviewBeforeCreate($data));
    }
}
