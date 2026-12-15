<?php

namespace App\Support;

use App\Models\JobRole;
use Illuminate\Database\Eloquent\Collection;

/**
 * Open job roles for the homepage "Featured opportunities" block: the newest
 * listed roles. With none, the block shows its "Join the Talent Network" prompt.
 */
class Opportunities
{
    /**
     * @return Collection<int, JobRole>
     */
    public function featured(int $limit = 3): Collection
    {
        return JobRole::query()
            ->listed()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(max(1, $limit))
            ->get();
    }
}
