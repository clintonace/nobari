<?php

namespace App\Livewire;

use App\Models\JobRole;
use App\Support\Careers\EngagementType;
use App\Support\Careers\WorkArrangement;
use App\Support\Careers\Workstream;
use App\Support\Countries;
use App\Support\Locales;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\App;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The /careers listing: keyword search and four filters, kept in the URL
 * (?q=sql&workstream=ai&arrangement=remote&location=DE&type=full_time) so a
 * filtered view can be shared. Without JavaScript the same fields submit as a
 * normal GET form and the page renders the same results.
 */
class RoleListing extends Component
{
    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $workstream = '';

    #[Url(except: '')]
    public string $arrangement = '';

    #[Url(except: '')]
    public string $location = '';

    #[Url(except: '')]
    public string $type = '';

    /** The page's language, kept for Livewire's update requests (which carry no /en or /de prefix). */
    #[Locked]
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = App::getLocale();
        $this->q = mb_substr(trim($this->q), 0, 100);
    }

    public function hydrate(): void
    {
        App::setLocale($this->locale);
    }

    public function updatedQ(): void
    {
        $this->q = mb_substr($this->q, 0, 100);
    }

    public function clearFilters(): void
    {
        $this->reset('q', 'workstream', 'arrangement', 'location', 'type');
    }

    public function hasFilters(): bool
    {
        return collect([$this->q, $this->workstream, $this->arrangement, $this->location, $this->type])->contains(fn ($value) => trim($value) !== '');
    }

    /** @return Collection<int, JobRole> */
    #[Computed]
    public function roles(): Collection
    {
        $query = JobRole::query()->listed();

        if ($workstream = Workstream::tryFrom($this->workstream)) {
            $query->where('workstream', $workstream);
        }

        if ($arrangement = WorkArrangement::tryFrom($this->arrangement)) {
            $query->where('work_arrangement', $arrangement);
        }

        if ($type = EngagementType::tryFrom($this->type)) {
            $query->where('engagement_type', $type);
        }

        if (preg_match('/^[A-Za-z]{2}$/', $this->location)) {
            $query->where('country', strtoupper($this->location));
        }

        if (($term = trim($this->q)) !== '') {
            $this->search($query, $term);
        }

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    /** Whether any role is open at all (to tell "no roles" from "no matches"). */
    #[Computed]
    public function anyOpen(): bool
    {
        return JobRole::query()->listed()->exists();
    }

    /**
     * Countries that have open roles, by name in the page's language.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function locations(): array
    {
        return JobRole::query()->listed()->distinct()->orderBy('country')->pluck('country')
            ->mapWithKeys(fn (string $code) => [$code => Countries::name($code, $this->locale)])
            ->sort()
            ->all();
    }

    public function render(): View
    {
        return view('livewire.role-listing', [
            'workstreams' => Workstream::options(),
            'arrangements' => WorkArrangement::options(),
            'types' => EngagementType::options(),
        ]);
    }

    /**
     * Case-insensitive search in the title, summary and skills, in this language
     * and in English (the fallback shown when a translation is missing).
     */
    private function search(Builder $query, string $term): void
    {
        $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';
        $locales = array_unique([$this->locale, Locales::source()]);

        $query->where(function (Builder $query) use ($like, $locales) {
            foreach (['title', 'summary', 'required_skills', 'preferred_skills'] as $column) {
                foreach ($locales as $locale) {
                    $query->orWhereRaw("lower(json_unquote(json_extract(`{$column}`, ?))) like ?", ['$."'.$locale.'"', $like]);
                }
            }
        });
    }
}
