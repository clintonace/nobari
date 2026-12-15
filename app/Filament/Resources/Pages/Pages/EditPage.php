<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\ManagesTranslationReview;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Locales;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property Page $record
 */
class EditPage extends EditRecord
{
    use ManagesTranslationReview;

    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(collect(Locales::all())->map(
                fn (string $locale) => Action::make("preview_{$locale}")
                    ->label(Locales::name($locale))
                    ->url(fn () => $this->record->publicUrl($locale))
                    ->openUrlInNewTab()
            )->all())
                ->label(__('admin.pages.actions.preview'))
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->button(),
        ];
    }
}
