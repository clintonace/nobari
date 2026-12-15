<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A CV a candidate has replaced (Phase 11): the CV version history.
 *
 * The current CV stays on the candidate (cv_path…). The file is on the same
 * private "cvs" disk under a random name, never in public storage. It is
 * deleted with the profile (Candidate::booted) or when the profile is
 * anonymised (Anonymiser).
 *
 * @property int $candidate_id
 * @property string $path
 * @property string|null $original_name
 * @property string|null $mime
 * @property int|null $size
 * @property Carbon|null $uploaded_at
 * @property Carbon $replaced_at
 */
class CandidateCv extends Model
{
    protected $fillable = ['path', 'original_name', 'mime', 'size', 'uploaded_at', 'replaced_at'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'uploaded_at' => 'datetime',
            'replaced_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }
}
