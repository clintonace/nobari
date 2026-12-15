<?php

namespace App\Filament\Resources\Broadcasts;

use App\Filament\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Filament\Resources\Broadcasts\Pages\ViewBroadcast;
use App\Filament\Resources\Broadcasts\Schemas\BroadcastForm;
use App\Mail\BroadcastMail;
use App\Models\Broadcast;
use App\Services\Messages\BroadcastAudience;
use App\Support\Email\EmailStatus;
use App\Support\Locales;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Messages to candidates (Phase 11 addition): staff write an email and send
 * it to everyone, a category or chosen candidates (App\Services\Messages).
 * Each candidate gets it by email and in their dashboard inbox. A sent
 * message is kept as it was: it cannot be edited or deleted.
 */
class BroadcastResource extends Resource
{
    protected static ?string $model = Broadcast::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.broadcasts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.broadcasts.plural');
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return BroadcastForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        $timezone = config('careers.timezone');

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('sender'))
            ->defaultSort('sent_at', 'desc')
            ->columns([
                TextColumn::make('sent_at')
                    ->label(__('admin.broadcasts.fields.sent_at'))
                    ->dateTime('j M Y, H:i', $timezone)
                    ->sortable(),
                TextColumn::make('subject')
                    ->label(__('admin.broadcasts.fields.subject'))
                    ->state(fn (Broadcast $record): string => $record->text('subject', Locales::source()))
                    ->weight('semibold')
                    ->wrap()
                    ->searchable(query: fn ($query, string $search) => $query->where('subject', 'like', '%'.$search.'%')),
                TextColumn::make('audience')
                    ->label(__('admin.broadcasts.fields.audience'))
                    ->state(fn (Broadcast $record): string => BroadcastAudience::from($record->audience)->summary())
                    ->wrap(),
                TextColumn::make('recipients_count')
                    ->label(__('admin.broadcasts.fields.recipients'))
                    ->numeric(),
                TextColumn::make('sender.name')
                    ->label(__('admin.broadcasts.fields.sent_by'))
                    ->placeholder('—'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $timezone = config('careers.timezone');

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.broadcasts.sections.sent'))
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('sent_at')
                                ->label(__('admin.broadcasts.fields.sent_at'))
                                ->dateTime('j M Y, H:i', $timezone),
                            TextEntry::make('sender.name')
                                ->label(__('admin.broadcasts.fields.sent_by'))
                                ->placeholder('—'),
                            TextEntry::make('recipients_count')
                                ->label(__('admin.broadcasts.fields.recipients'))
                                ->numeric(),
                            TextEntry::make('delivery')
                                ->label(__('admin.broadcasts.fields.delivery'))
                                ->state(fn (Broadcast $record): array => collect($record->emailStatusCounts())
                                    ->map(fn (int $count, string $status) => (EmailStatus::tryFrom($status)?->label() ?? $status).': '.$count)
                                    ->values()
                                    ->all())
                                ->badge()
                                ->placeholder('—'),
                        ]),
                        TextEntry::make('audience')
                            ->label(__('admin.broadcasts.fields.audience'))
                            ->state(fn (Broadcast $record): string => BroadcastAudience::from($record->audience)->summary()),
                    ]),
                Tabs::make('texts')
                    ->tabs(collect(Locales::all())->map(fn (string $locale) => Tab::make(Locales::name($locale))
                        ->schema([
                            TextEntry::make("subject_{$locale}")
                                ->label(__('admin.broadcasts.fields.subject'))
                                ->state(fn (Broadcast $record): string => $record->text('subject', $locale)),
                            TextEntry::make("body_{$locale}")
                                ->label(__('admin.broadcasts.fields.body'))
                                ->state(fn (Broadcast $record): string => RichContentRenderer::make($record->text('body', $locale))
                                    ->mergeTags([BroadcastMail::MERGE_TAG => '{'.BroadcastMail::MERGE_TAG.'}'])
                                    ->toHtml())
                                ->html()
                                ->prose(),
                        ]))->all()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBroadcasts::route('/'),
            'create' => CreateBroadcast::route('/create'),
            'view' => ViewBroadcast::route('/{record}'),
        ];
    }
}
