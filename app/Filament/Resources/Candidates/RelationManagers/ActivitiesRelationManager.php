<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Models\Application;
use App\Models\Candidate;
use App\Models\User;
use App\Support\Talent\ApplicationStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Who opened this profile, downloaded the CV or changed an application's
 * status, and when (read-only): the candidate's own activity entries plus
 * those of their applications.
 */
class ActivitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.candidates.tabs.activity');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Activity::query()
                ->with(['causer', 'subject'])
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => $query->where('subject_type', Candidate::class)->where('subject_id', $this->getOwnerRecord()->getKey()))
                    ->orWhere(fn (Builder $query) => $query->where('subject_type', Application::class)->whereIn('subject_id', $this->getOwnerRecord()->applications()->select('id')))))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('admin.candidates.activity.when'))
                    ->dateTime('j M Y, H:i', config('careers.timezone')),
                TextColumn::make('event')
                    ->label(__('admin.candidates.activity.what'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'cv_downloaded', 'exported' => 'warning',
                        'anonymised', 'erased', 'cv_infected' => 'danger',
                        'consent_renewed', 'account_claimed', 'quick_applied' => 'success',
                        'viewed' => 'gray',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (?string $state): string => __('admin.candidates.activity.events.'.($state ?: 'updated'))),
                TextColumn::make('causer.name')
                    ->label(__('admin.candidates.activity.who'))
                    ->placeholder(__('admin.candidates.activity.system')),
                TextColumn::make('details')
                    ->label(__('admin.candidates.activity.details'))
                    ->state(fn (Activity $record): ?string => self::details($record))
                    ->color('gray')
                    ->wrap(),
            ]);
    }

    private static function details(Activity $record): ?string
    {
        if ($record->subject instanceof Application) {
            $attributes = $record->properties->get('attributes', []);
            $status = ApplicationStatus::tryFrom((string) ($attributes['status'] ?? ''));
            $parts = [$record->subject->displayTitle().($status ? ' → '.$status->label() : '')];

            // Phase 8: reviewer changes.
            if (array_key_exists('reviewer_id', $attributes)) {
                $parts[] = __('admin.recruitment.fields.reviewer').': '
                    .(User::query()->find($attributes['reviewer_id'])?->name ?? __('admin.recruitment.no_reviewer'));
            }

            return implode(' · ', $parts);
        }

        return match ($record->event) {
            'consent_renewed' => $record->properties->get('until'),
            'anonymised', 'erased' => $record->properties->get('reason'),
            'cv_infected' => $record->properties->get('virus'), // Phase 10
            'quick_applied' => $record->properties->get('role'), // Phase 11
            'profile_updated' => collect((array) $record->properties->get('fields'))->implode(', '),
            'background_updated' => __('admin.candidates.activity.background_counts', [ // Phase 11 addition
                'educations' => (int) $record->properties->get('educations'),
                'experiences' => (int) $record->properties->get('experiences'),
            ]),
            default => $record->properties->get('file'),
        };
    }
}
