<?php

namespace App\Filament\Resources\JobRoles\Tables;

use App\Filament\Resources\Pages\Tables\PagesTable;
use App\Models\JobRole;
use App\Support\Careers\JobStatus;
use App\Support\Careers\Workstream;
use App\Support\Locales;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class JobRolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('admin.job_roles.fields.title'))
                    ->description(fn (JobRole $record) => '/'.Locales::source().'/'.str_replace('{slug}', $record->slug, trans('routes.role', [], Locales::source())))
                    ->searchable(query: fn ($query, string $search) => $query->where(fn ($query) => $query
                        ->whereRaw('lower(json_unquote(json_extract(`title`, ?))) like ?', ['$."'.Locales::source().'"', '%'.mb_strtolower($search).'%'])
                        ->orWhere('slug', 'like', '%'.$search.'%')))
                    ->weight('semibold')
                    ->wrap(),
                TextColumn::make('workstream')
                    ->label(__('admin.job_roles.fields.workstream'))
                    ->formatStateUsing(fn (Workstream $state) => $state->label())
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('admin.job_roles.fields.status'))
                    ->badge()
                    // Published with a future date is shown as Scheduled.
                    ->formatStateUsing(fn (JobStatus $state, JobRole $record) => $record->isScheduled() ? __('admin.job_roles.status.scheduled') : $state->label())
                    ->color(fn (JobStatus $state, JobRole $record) => $record->isScheduled() ? 'info' : $state->color()),
                TextColumn::make('deadline')
                    ->label(__('admin.job_roles.fields.deadline'))
                    ->date('j M Y')
                    ->placeholder(__('admin.job_roles.no_deadline'))
                    ->color(fn (JobRole $record) => $record->isPastDeadline() ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('location')
                    ->label(__('admin.job_roles.fields.location'))
                    ->state(fn (JobRole $record) => $record->location())
                    ->toggleable(),
                PagesTable::translationColumn(),
                TextColumn::make('published_at')
                    ->label(__('admin.job_roles.fields.published_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('admin.common.updated_at'))
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.job_roles.fields.status'))
                    ->options(JobStatus::options()),
                SelectFilter::make('workstream')
                    ->label(__('admin.job_roles.fields.workstream'))
                    ->options(Workstream::options()),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(__('admin.job_roles.actions.view'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->url(fn (JobRole $record) => $record->publicUrl(Locales::source()))
                    ->openUrlInNewTab()
                    ->iconButton()
                    ->tooltip(__('admin.job_roles.actions.view')),
                Action::make('close')
                    ->label(__('admin.job_roles.actions.close'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->color('danger')
                    ->iconButton()
                    ->tooltip(__('admin.job_roles.actions.close'))
                    ->requiresConfirmation()
                    ->modalDescription(__('admin.job_roles.actions.close_confirm'))
                    ->visible(fn (JobRole $record) => $record->status === JobStatus::Published && auth()->user()?->can('update', $record))
                    ->action(fn (JobRole $record) => $record->update(['status' => JobStatus::Closed]))
                    ->successNotificationTitle(__('admin.job_roles.actions.closed')),
                EditAction::make(),
            ]);
    }
}
