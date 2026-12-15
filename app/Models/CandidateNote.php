<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An internal note about a candidate (never shown to the candidate). Keeps its
 * author and the time it was written; only the author (or a super admin) can
 * change or delete it. Notes are deleted with the candidate and when the
 * profile is anonymised, and can be included in a data export.
 */
class CandidateNote extends Model
{
    protected $fillable = ['candidate_id', 'user_id', 'body'];

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
