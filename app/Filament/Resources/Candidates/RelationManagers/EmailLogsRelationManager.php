<?php

namespace App\Filament\Resources\Candidates\RelationManagers;

use App\Filament\Resources\EmailLogs\EmailLogResource;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Emails sent to or about this candidate (read-only). */
class EmailLogsRelationManager extends RelationManager
{
    protected static string $relationship = 'emailLogs';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.candidates.tabs.emails');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns(EmailLogResource::columns(withCandidate: false));
    }
}
