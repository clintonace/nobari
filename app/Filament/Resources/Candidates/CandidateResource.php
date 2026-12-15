<?php

namespace App\Filament\Resources\Candidates;

use App\Filament\Resources\Candidates\Pages\ListCandidates;
use App\Filament\Resources\Candidates\Pages\ViewCandidate;
use App\Filament\Resources\Candidates\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ApplicationsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\ConsentsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\EmailLogsRelationManager;
use App\Filament\Resources\Candidates\RelationManagers\NotesRelationManager;
use App\Filament\Resources\Candidates\Schemas\CandidateInfolist;
use App\Filament\Resources\Candidates\Tables\CandidatesTable;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\CandidateCv;
use App\Support\Talent\ApplicationStatus;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\URL;
use UnitEnum;

/**
 * Talent Network candidates (recruiter, super_admin). Read-only: the details
 * are the candidate's own. Recruiters set the status of each application,
 * download the CV through a short-lived signed link and export a CSV.
 * Opening a profile, downloading a CV and exporting are written to the
 * activity log.
 *
 * Phase 8: internal notes, tags, reviewer per application, data export and a
 * delete confirmed by typing the email address (see ViewCandidate).
 */
class CandidateResource extends Resource
{
    protected static ?string $model = Candidate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    /** No global search: candidate names are personal data and stay on this page. */
    protected static bool $isGloballySearchable = false;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.candidates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.candidates.plural');
    }

    /** Confirmed applications nobody has looked at yet. */
    public static function getNavigationBadge(): ?string
    {
        $count = Application::query()->where('status', ApplicationStatus::Received)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('admin.candidates.badge_tooltip');
    }

    public static function infolist(Schema $schema): Schema
    {
        return CandidateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CandidatesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ApplicationsRelationManager::class,
            NotesRelationManager::class,
            ConsentsRelationManager::class,
            EmailLogsRelationManager::class,
            ActivitiesRelationManager::class,
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * A CV download link for the admin: signed, valid for
     * config('talent.cv.link_minutes') minutes, and only usable by a signed-in
     * staff member who may view the candidate.
     */
    public static function cvDownloadUrl(Candidate $candidate, ?CandidateCv $version = null): string
    {
        // Phase 11: an earlier CV version (?version=…, covered by the signature).
        return URL::temporarySignedRoute(
            'filament.admin.candidates.cv',
            now()->addMinutes((int) config('talent.cv.link_minutes')),
            array_filter(['candidate' => $candidate->getKey(), 'version' => $version?->getKey()]),
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCandidates::route('/'),
            'view' => ViewCandidate::route('/{record}'),
        ];
    }
}
