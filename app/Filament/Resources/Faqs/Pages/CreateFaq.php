<?php

namespace App\Filament\Resources\Faqs\Pages;

use App\Filament\Concerns\ManagesTranslationReview;
use App\Filament\Resources\Faqs\FaqResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFaq extends CreateRecord
{
    use ManagesTranslationReview;

    protected static string $resource = FaqResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
