<?php

namespace App\Filament\Resources\EmailLogs;

use App\Filament\Resources\Candidates\CandidateResource;
use App\Filament\Resources\EmailLogs\Pages\ListEmailLogs;
use App\Models\EmailLog;
use App\Services\Messages\BroadcastSender;
use App\Support\Email\EmailStatus;
use App\Support\Email\EmailTemplateKey;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Every email the site queued, with its delivery status (read-only).
 * Updated from the mail events; refreshes itself while open.
 */
class EmailLogResource extends Resource
{
    protected static ?string $model = EmailLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.email_logs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.email_logs.plural');
    }

    /** Emails that could not be sent. */
    public static function getNavigationBadge(): ?string
    {
        $count = EmailLog::query()->whereIn('status', [EmailStatus::Failed, EmailStatus::Bounced])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** @return list<TextColumn> Shared with the Emails tab on a candidate. */
    public static function columns(bool $withCandidate = true): array
    {
        $timezone = config('careers.timezone');

        return array_values(array_filter([
            TextColumn::make('created_at')
                ->label(__('admin.email_logs.fields.queued_at'))
                ->dateTime('j M Y, H:i', $timezone)
                ->sortable(),
            TextColumn::make('template')
                ->label(__('admin.email_logs.fields.template'))
                ->formatStateUsing(fn (string $state, EmailLog $record): string => $record->templateLabel())
                ->description(fn (EmailLog $record): ?string => $record->subject),
            TextColumn::make('recipient')
                ->label(__('admin.email_logs.fields.recipient'))
                ->description(fn (EmailLog $record): string => strtoupper($record->locale))
                ->searchable(),
            $withCandidate ? TextColumn::make('candidate.name')
                ->label(__('admin.email_logs.fields.candidate'))
                ->placeholder('—')
                ->url(fn (EmailLog $record): ?string => $record->candidate_id && auth()->user()?->can('view', $record->candidate)
                    ? CandidateResource::getUrl('view', ['record' => $record->candidate_id])
                    : null) : null,
            TextColumn::make('status')
                ->label(__('admin.email_logs.fields.status'))
                ->badge()
                ->formatStateUsing(fn (EmailStatus $state): string => $state->label())
                ->color(fn (EmailStatus $state): string => $state->color()),
            TextColumn::make('sent_at')
                ->label(__('admin.email_logs.fields.sent_at'))
                ->dateTime('j M Y, H:i', $timezone)
                ->placeholder('—'),
            TextColumn::make('error')
                ->label(__('admin.email_logs.fields.error'))
                ->limit(60)
                ->tooltip(fn (EmailLog $record): ?string => $record->error)
                ->color('danger')
                ->placeholder('—')
                ->toggleable(),
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('candidate'))
            ->defaultSort('created_at', 'desc')
            ->poll('15s')
            ->columns(self::columns())
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.email_logs.fields.status'))
                    ->multiple()
                    ->options(EmailStatus::options()),
                SelectFilter::make('template')
                    ->label(__('admin.email_logs.fields.template'))
                    ->multiple()
                    ->options(EmailTemplateKey::options() + [
                        EmailLog::CONTACT => __('admin.email_logs.templates.'.EmailLog::CONTACT),
                        BroadcastSender::TEMPLATE => __('admin.email_logs.templates.'.BroadcastSender::TEMPLATE),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEmailLogs::route('/'),
        ];
    }
}
