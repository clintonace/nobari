<?php

namespace App\Livewire\Account;

use App\Livewire\Concerns\EditsBackground;
use App\Models\Candidate;
use App\Services\Talent\CandidateBackground;
use App\Support\Talent\CvScan;
use App\Support\Talent\CvTools;
use App\Support\Talent\SavedCvScan;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "Education & experience" on the candidate dashboard (Phase 11 addition):
 * the qualifications and work experience from steps 4 and 5 of the Talent
 * Network form, to add, change, remove and save together. Changes apply
 * straight away (the candidate is logged in).
 *
 * Beside the form, the copy panel shows the candidate's current CV, scanned
 * once and kept (SavedCvScan): opening the page queues the scan of a CV that
 * has none yet, and the page checks back until it is ready.
 *
 * Always the logged-in candidate's own lists and CV: looked up from the
 * "candidate" guard on every request, never from a value the browser sends.
 */
class BackgroundForm extends Component
{
    use EditsBackground;

    public bool $saved = false;

    #[Locked]
    public string $locale = 'en';

    public function mount(): void
    {
        $candidate = $this->candidate();
        $this->locale = App::getLocale();

        $this->educations = CandidateBackground::educationRows($candidate);
        $this->experiences = CandidateBackground::experienceRows($candidate);

        // A CV saved before scans were kept, or whose scan was never made.
        SavedCvScan::queue($candidate->cv_path);
    }

    public function hydrate(): void
    {
        App::setLocale($this->locale);
    }

    public function updated(string $property): void
    {
        if ($property !== 'saved') {
            $this->saved = false;
        }
    }

    public function save(CandidateBackground $background): void
    {
        $this->saved = false;
        $candidate = $this->candidate();

        try {
            $educations = $this->validatedBackground(CandidateBackground::EDUCATIONS);
            $experiences = $this->validatedBackground(CandidateBackground::EXPERIENCES);
        } catch (ValidationException $exception) {
            $this->dispatch('account-invalid');

            throw $exception;
        }

        DB::transaction(function () use ($background, $candidate, $educations, $experiences) {
            $background->replace($candidate, CandidateBackground::EDUCATIONS, $educations);
            $background->replace($candidate, CandidateBackground::EXPERIENCES, $experiences);
        });

        activity('recruitment')
            ->performedOn($candidate)
            ->causedBy($candidate)
            ->event('background_updated')
            ->withProperties(['educations' => count($educations), 'experiences' => count($experiences)])
            ->log('background_updated');

        $this->saved = true;
    }

    /** "Try again" after the CV could not be scanned (a few times an hour). */
    public function rescan(): void
    {
        $candidate = $this->candidate();
        $key = 'cv-rescan:'.$candidate->getKey();

        if (! CvTools::scannerAvailable() || RateLimiter::tooManyAttempts($key, (int) config('talent.scanner.saved.rescans_per_hour'))) {
            return;
        }

        $scan = SavedCvScan::for($candidate->cv_path);

        if ($scan !== null && $scan->failed()) {
            RateLimiter::hit($key, 3600);
            $scan->forget();
            SavedCvScan::queue($candidate->cv_path);
        }
    }

    public function render(): View
    {
        $candidate = $this->candidate();
        $saved = CvTools::scannerAvailable() ? SavedCvScan::for($candidate->cv_path) : null;
        $scan = CvScan::for($saved);

        // The copy panel area: off (scanner off or no CV), ready, pending or failed.
        $cvState = match (true) {
            $saved === null => 'off',
            $scan !== null => 'ready',
            $saved->pending() => 'pending',
            default => 'failed',
        };

        return view('livewire.account.background-form', [
            'scan' => $scan,
            'cvState' => $cvState,
            'canRescan' => $cvState === 'failed'
                && ! RateLimiter::tooManyAttempts('cv-rescan:'.$candidate->getKey(), (int) config('talent.scanner.saved.rescans_per_hour')),
        ] + $this->backgroundOptions($this->locale));
    }

    private function candidate(): Candidate
    {
        $candidate = Auth::guard('candidate')->user();

        abort_unless($candidate instanceof Candidate, 403);

        return $candidate;
    }
}
