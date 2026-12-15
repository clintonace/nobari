<?php

namespace App\Filament\Resources\Skills;

use App\Filament\Resources\Skills\Pages\ManageSkills;
use App\Models\Skill;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/**
 * The managed skills list. Approved skills are suggested on the Talent Network
 * form; skills candidates type in themselves arrive unapproved for review here.
 * One page with modal forms: a skill only has a name and an approval flag.
 */
class SkillResource extends Resource
{
    protected static ?string $model = Skill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.skills.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.skills.plural');
    }

    /** Skills waiting for review. */
    public static function getNavigationBadge(): ?string
    {
        $count = Skill::where('is_approved', false)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label(__('admin.skills.fields.name'))
                    ->required()
                    ->maxLength(config('talent.skills.max_length'))
                    // Unique by slug, so "power bi" and "Power BI" count as the same skill.
                    ->rule(fn (?Skill $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record) {
                        $exists = Skill::where('slug', Skill::slugFor((string) $value))
                            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($exists) {
                            $fail(__('validation.unique', ['attribute' => __('admin.skills.fields.name')]));
                        }
                    }),
                Toggle::make('is_approved')
                    ->label(__('admin.skills.fields.is_approved'))
                    ->helperText(__('admin.skills.fields.is_approved_help'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('candidates'))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.skills.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                IconColumn::make('is_approved')
                    ->label(__('admin.skills.fields.is_approved'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('candidates_count')
                    ->label(__('admin.skills.fields.candidates_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admin.skills.fields.created_at'))
                    ->date('j M Y')
                    ->sortable()
                    ->color('gray'),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label(__('admin.skills.filters.approved')),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('admin.skills.actions.approve'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Skill $record): bool => ! $record->is_approved && auth()->user()?->can('update', $record))
                    ->action(fn (Skill $record) => $record->update(['is_approved' => true])),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')
                        ->label(__('admin.skills.actions.approve_selected'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible(fn (): bool => (bool) auth()->user()?->can('Update:Skill'))
                        ->action(function (Collection $records) {
                            Skill::whereKey($records->modelKeys())->update(['is_approved' => true]);

                            Notification::make()->success()->title(__('admin.skills.actions.approved'))->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSkills::route('/'),
        ];
    }
}
