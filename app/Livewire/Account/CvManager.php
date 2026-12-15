<?php

namespace App\Livewire\Account;

use App\Models\Candidate;
use App\Rules\PdfFile;
use App\Rules\VirusFree;
use App\Services\Account\CvReplacer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * "My CV" on the candidate dashboard (Phase 11): the current CV, a new one to
 * replace it, and the earlier versions (kept, so recruiters can still see
 * them). Same checks as the Talent Network form: PDF only, within the size
 * limit, real PDF bytes, and ClamAV when it runs. Saving is done by
 * App\Services\Account\CvReplacer.
 */
class CvManager extends Component
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $cv = null;

    public bool $replaced = false;

    #[Locked]
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = App::getLocale();
    }

    public function hydrate(): void
    {
        App::setLocale($this->locale);
    }

    public function updatedCv(): void
    {
        $this->replaced = false;
        $this->validate(['cv' => $this->cvRules()], $this->cvMessages(), ['cv' => __('talent.fields.cv')]);
    }

    public function save(CvReplacer $replacer): void
    {
        $this->replaced = false;
        $this->validate(['cv' => $this->cvRules()], $this->cvMessages(), ['cv' => __('talent.fields.cv')]);

        $replacer->replace($this->candidate(), $this->cv);

        $this->cv = null;
        $this->replaced = true;
    }

    /** @return list<mixed> As the Talent Network form (TalentRegistration::cvRules). */
    private function cvRules(): array
    {
        return [
            'required',
            'file',
            new VirusFree,
            'mimes:pdf',
            'extensions:pdf',
            'max:'.config('talent.cv.max_kb'),
            new PdfFile,
        ];
    }

    /** @return array<string, string> */
    private function cvMessages(): array
    {
        $mb = (int) config('talent.cv.max_kb') / 1024;
        $type = __('talent.errors.cv_type', ['size' => $mb]);
        $size = __('talent.errors.cv_size', ['size' => $mb]);

        return [
            'cv.required' => __('talent.errors.cv_required'),
            'cv.file' => $type,
            'cv.mimes' => $type,
            'cv.extensions' => $type,
            'cv.max' => $size,
            'cv.uploaded' => $size,
        ];
    }

    private function candidate(): Candidate
    {
        $candidate = Auth::guard('candidate')->user();

        abort_unless($candidate instanceof Candidate, 403);

        return $candidate;
    }

    public function render(): View
    {
        $candidate = $this->candidate()->refresh();

        return view('livewire.account.cv-manager', [
            'candidate' => $candidate,
            'versions' => $candidate->cvVersions()->get(),
        ]);
    }
}
