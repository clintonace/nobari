<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Models\Candidate;
use App\Models\CandidateNote;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Internal notes about a candidate (Phase 8): staff only, never shown to the
 * candidate, each with its author and time. Notes are not edited; the
 * author (or a super admin) can delete one. Included in the data export
 * when chosen, and deleted when the profile is anonymised.
 */
class NotesRelationManager extends RelationManager
{
    public const MAX_LENGTH = 5000;

    protected static string $relationship = 'notes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.recruitment.notes.title');
    }

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->notes()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord instanceof Candidate
            && ! $ownerRecord->isAnonymised()
            && (bool) auth()->user()?->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body')
                ->label(__('admin.recruitment.notes.body'))
                ->required()
                ->maxLength(self::MAX_LENGTH)
                ->rows(6)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $timezone = config('careers.timezone');

        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('author'))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('admin.recruitment.notes.empty'))
            ->emptyStateDescription(__('admin.recruitment.notes.empty_help'))
            ->columns([
                TextColumn::make('body')
                    ->label(__('admin.recruitment.notes.body'))
                    ->wrap()
                    ->formatStateUsing(fn (string $state) => nl2br(e($state)))
                    ->html(),
                TextColumn::make('author.name')
                    ->label(__('admin.recruitment.notes.author'))
                    ->placeholder(__('admin.recruitment.notes.former_staff'))
                    ->description(fn (CandidateNote $record): string => $record->created_at->timezone($timezone)->format('j M Y, H:i')),
            ])
            ->headerActions([
                // Who may add and delete: App\Policies\CandidateNotePolicy.
                CreateAction::make()
                    ->label(__('admin.recruitment.notes.add'))
                    ->modalHeading(__('admin.recruitment.notes.add'))
                    ->mutateDataUsing(fn (array $data): array => $data + ['user_id' => auth()->id()])
                    ->createAnother(false),
            ])
            ->recordActions([
                DeleteAction::make()
                    ->iconButton(),
            ]);
    }
}
