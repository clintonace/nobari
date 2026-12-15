<?php

namespace App\Filament\Resources\EmailTemplates;

use App\Filament\Resources\EmailTemplates\Pages\EditEmailTemplate;
use App\Filament\Resources\EmailTemplates\Pages\ListEmailTemplates;
use App\Filament\Resources\EmailTemplates\Schemas\EmailTemplateForm;
use App\Filament\Resources\Pages\Tables\PagesTable;
use App\Models\EmailTemplate;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * The editable emails (English and German). There is one template per email
 * the site sends, so templates are edited but never created or deleted.
 */
class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.email_templates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.email_templates.plural');
    }

    public static function getRecordTitle(?Model $record): string
    {
        return $record instanceof EmailTemplate ? $record->key->label() : static::getModelLabel();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return EmailTemplateForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->paginated(false)
            ->columns([
                TextColumn::make('key')
                    ->label(__('admin.email_templates.fields.email'))
                    ->formatStateUsing(fn (EmailTemplate $record): string => $record->key->label())
                    ->description(fn (EmailTemplate $record): string => $record->key->description())
                    ->weight('semibold')
                    ->wrap(),
                TextColumn::make('subject')
                    ->label(__('admin.email_templates.fields.subject'))
                    ->state(fn (EmailTemplate $record): string => $record->text('subject', 'en'))
                    ->color('gray')
                    ->wrap(),
                PagesTable::translationColumn(),
                TextColumn::make('updated_at')
                    ->label(__('admin.email_templates.fields.updated_at'))
                    ->since()
                    ->color('gray'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailTemplates::route('/'),
            'edit' => EditEmailTemplate::route('/{record}/edit'),
        ];
    }
}
