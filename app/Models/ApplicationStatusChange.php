<?php

namespace App\Models;

use App\Support\Talent\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One move of an application to a status (Phase 11 addition). Written by the
 * Application model whenever an application is created or its status
 * changes; never edited. The candidate sees them as "How your application
 * moved" (App\Support\Account\ApplicationJourney), also after it has ended.
 *
 * @property ApplicationStatus $status
 * @property Carbon $changed_at
 */
class ApplicationStatusChange extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'status',
        'changed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'changed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
