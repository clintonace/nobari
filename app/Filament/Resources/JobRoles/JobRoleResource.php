<?php

namespace App\Filament\Resources\JobRoles;

use App\Filament\Resources\JobRoles\Pages\CreateJobRole;
use App\Filament\Resources\JobRoles\Pages\EditJobRole;
use App\Filament\Resources\JobRoles\Pages\ListJobRoles;
use App\Filament\Resources\JobRoles\Schemas\JobRoleForm;
use App\Filament\Resources\JobRoles\Tables\JobRolesTable;
use App\Models\JobRole;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Job roles for the Careers page. Recruiters and super admins (JobRolePolicy,
 * permissions from RolesSeeder); content editors have no access.
 */
class JobRoleResource extends Resource
{
    protected static ?string $model = JobRole::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $slug = 'job-roles';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('admin.navigation.recruitment');
    }

    public static function getModelLabel(): string
    {
        return __('admin.job_roles.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.job_roles.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return JobRoleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobRolesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobRoles::route('/'),
            'create' => CreateJobRole::route('/create'),
            'edit' => EditJobRole::route('/{record}/edit'),
        ];
    }
}
