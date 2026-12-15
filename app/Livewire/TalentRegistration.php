<?php

namespace App\Livewire;

use App\Http\Middleware\CaptureUtm;
use App\Jobs\ParseCvJob;
use App\Jobs\ScanCvJob;
use App\Livewire\Concerns\EditsBackground;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\Skill;
use App\Rules\PdfFile;
use App\Rules\VirusFree;
use App\Services\Talent\CandidateBackground;
use App\Services\TalentRegistrar;
use App\Services\Turnstile;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\Phone;
use App\Support\Talent\Availability;
use App\Support\Talent\CvFormMapper;
use App\Support\Talent\CvScan;
use App\Support\Talent\CvTools;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\FillMethod;
use App\Support\Talent\RegistrationOutcome;
use App\Support\Talent\SavedCvScan;
use App\Support\Talent\TemporaryCv;
use App\Support\Talent\WorkPreference;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The Talent Network form: About you → Experience & skills → CV, consent & submit.
 *
 * - Each step is validated before the next one opens; Submit validates all three.
 * - Apply Now on a role links here with ?role={slug}, which pre-selects that role.
 * - Answers (not the CV or the consents) are kept in the browser's localStorage
 *   by the view, so a refresh does not lose them; resume() reopens the step.
 * - Spam protection: a honeypot field, Cloudflare Turnstile and a rate limit.
 * - Saving is done by App\Services\TalentRegistrar.
 * - CV autofill (Phase 7, optional): a CV dropped at the top of step 1 is kept
 *   in a private temporary folder (TemporaryCv) and read by ParseCvJob. The
 *   form checks every 2 seconds and fills in only fields that are still empty;
 *   after 30 seconds or on failure it says so and the visitor carries on by
 *   hand. That CV is then also their CV on step 3 (moved into place on Submit).
 * - Fill method (Phase 9): at the top of step 1 the candidate chooses "Fill
 *   with AI", "Scan my CV and copy" or "Fill in manually", and can switch at
 *   any time. "Scan my CV" sends the CV to the CV scanner (ScanCvJob) and shows
 *   it beside the form on steps 1 and 2, split into blocks to copy or click
 *   into a field (the copy panel). With the scanner running, AI autofill also
 *   scans first and gives Ollama the scanner's section text. The choice is
 *   saved with the candidate as fill_method.
 * - Admin switches (Phase 11 addition): super_admin can turn "Fill with AI"
 *   and "Scan my CV and copy" off at /admin/settings (SiteSettings); a method
 *   that is off is neither shown nor used.
 * - Education and work experience (Phase 11 addition): Submit on step 3
 *   registers the person (the profile is saved and the email sent). Two
 *   optional steps follow: 4 Education and 5 Work experience, each saved as
 *   it is left (TalentRegistrar::saveBackground()). The session remembers the
 *   registration, so a refresh reopens step 4; Finish (or Skip) ends at the
 *   thanks page.
 */
class TalentRegistration extends Component
{
    use EditsBackground;
    use WithFileUploads;

    /** The steps needed to register; Submit is on the last one. */
    public const STEPS = 3;

    /** With the optional education (4) and work experience (5) steps. */
    public const LAST_STEP = 5;

    /** Session key: the registration steps 4 and 5 add to (candidate id and outcome). */
    public const REGISTERED_SESSION = 'talent.registered';

    /**
     * Phase 11 addition: the CV uploaded at the top of step 1 (its TemporaryCv
     * token), kept in the server session so a page refresh keeps the CV and
     * its scan. Forgotten on Submit or when the CV is removed.
     */
    public const CV_SESSION = 'talent.cv_upload';

    /**
     * Session key: the submission the thanks page's "Resend the email" button
     * resends for (candidate id and outcome). Kept in the server session only,
     * so the page itself never shows which profile or address it is.
     */
    public const RESEND_SESSION = 'talent.resend';

    /** Fields the view keeps in localStorage (never the CV, consents or bot checks). */
    public const DRAFT_FIELDS = [
        'fillMethod', 'role', 'name', 'email', 'phoneCountry', 'phone', 'country', 'city', 'preferredLocale',
        'discipline', 'jobTitle', 'experience', 'skills', 'preferredRole', 'arrangement',
        'availability', 'linkedin', 'portfolio', 'statement',
    ];

    public int $step = 1;

    // Step 1: About you
    public string $role = '';

    public string $name = '';

    public string $email = '';

    public string $phoneCountry = 'DE';

    public string $phone = '';

    public string $country = '';

    public string $city = '';

    public string $preferredLocale = 'en';

    // Step 2: Experience & skills
    public string $discipline = '';

    public string $jobTitle = '';

    public string $experience = '';

    /** @var list<string> */
    public array $skills = [];

    public string $skillQuery = '';

    public string $preferredRole = '';

    public string $arrangement = '';

    public string $availability = '';

    public string $linkedin = '';

    public string $portfolio = '';

    public string $statement = '';

    // Step 3: CV, consent & submit
    /** @var TemporaryUploadedFile|null */
    public $cv = null;

    public bool $consentApplication = false;

    public bool $consentTalentPool = false;

    /** Honeypot: hidden from people, filled in by bots. */
    public string $website = '';

    // How the form is filled in (top of step 1): ai, scanner or manual (FillMethod).
    public string $fillMethod = '';

    // CV autofill (top of step 1)
    /** @var TemporaryUploadedFile|null */
    public $autofillFile = null;

    /** The upload's folder in TemporaryCv. */
    #[Locked]
    public ?string $cvToken = null;

    /** '' (nothing uploaded), 'reading', 'done', 'partial' (contact details only) or 'failed'. */
    #[Locked]
    public string $autofillState = '';

    /** ParseCvJob's progress while reading: queued, reading or analysing. */
    #[Locked]
    public string $autofillStage = TemporaryCv::QUEUED;

    /** Why it failed: no_text, unreadable, timeout, busy or failed. */
    #[Locked]
    public string $autofillError = '';

    #[Locked]
    public ?int $autofillStartedAt = null;

    /** Values the CV filled in (field => value), to count later edits. */
    #[Locked]
    public array $autofilled = [];

    // CV scanner (Phase 9)
    /** '' (not scanned for the copy panel), 'scanning', 'done' or 'failed'. */
    #[Locked]
    public string $scanState = '';

    /** Why the scan failed: password_protected, unreadable, timeout, busy or failed. */
    #[Locked]
    public string $scanError = '';

    #[Locked]
    public ?int $scanStartedAt = null;

    public string $turnstileToken = '';

    /** The page's language (Livewire requests carry no /en or /de prefix). */
    #[Locked]
    public string $locale = 'en';

    /** UTM parameters of the visit. */
    #[Locked]
    public array $source = [];

    /** After Submit: the profile steps 4 and 5 add to, and what Submit did to it. */
    #[Locked]
    public ?int $registeredId = null;

    #[Locked]
    public string $registeredOutcome = '';

    /** After Submit: the CV file just saved, whose scan the copy panel shows on steps 4 and 5. */
    #[Locked]
    public ?string $registeredCv = null;

    public function mount(): void
    {
        $this->locale = App::getLocale();
        $this->preferredLocale = $this->locale;
        $this->fillMethod = $this->fillMethods()[0];

        $requested = request()->query('role');

        if (is_string($requested) && array_key_exists($requested, $this->openRoles)) {
            $this->role = $requested;
        }

        $this->source = CaptureUtm::fromQuery(request()->query()) !== []
            ? CaptureUtm::fromQuery(request()->query()) + ['landing_page' => '/'.ltrim(request()->path(), '/')]
            : (array) session(CaptureUtm::SESSION_KEY, []);

        // Submitted earlier in this session: carry on with the optional steps.
        $registered = session(self::REGISTERED_SESSION);

        if (is_array($registered) && Candidate::query()->whereKey($registered['candidate'] ?? 0)->exists()) {
            $this->openBackgroundSteps((int) $registered['candidate'], (string) ($registered['outcome'] ?? ''), $registered['cv'] ?? null);

            return;
        }

        // Phase 11 addition: a CV uploaded before a page refresh, with its scan.
        $this->restoreUploadedCv();
    }

    /** Brings back the CV uploaded earlier in this session and what was done with it. */
    private function restoreUploadedCv(): void
    {
        $upload = TemporaryCv::find(session(self::CV_SESSION));

        if ($upload === null) {
            session()->forget(self::CV_SESSION);

            return;
        }

        $this->cvToken = $upload->token;

        $scan = $upload->scanStatus();
        $scanStage = $scan['stage'] ?? null;

        if ($scanStage === TemporaryCv::DONE && CvScan::for($upload) !== null) {
            $this->scanState = 'done';
        } elseif ($scanStage === TemporaryCv::SCANNING) {
            $this->scanState = 'scanning';
            $this->scanStartedAt = now()->getTimestamp();
        } elseif ($scanStage === TemporaryCv::FAILED) {
            $this->scanState = 'failed';
            $this->scanError = in_array($scan['error'] ?? null, ['password_protected', 'unreadable', 'timeout', 'busy'], true) ? $scan['error'] : 'failed';
        }

        // The answers it filled in come back with the rest (localStorage); it is not read again.
        $this->autofillState = match ($upload->status()['stage']) {
            TemporaryCv::DONE => 'done',
            TemporaryCv::FAILED => 'failed',
            TemporaryCv::READING, TemporaryCv::ANALYSING => 'reading',
            default => '',
        };

        if ($this->autofillState === 'reading') {
            $this->autofillStartedAt = now()->getTimestamp();
        }
    }

    public function hydrate(): void
    {
        App::setLocale($this->locale);
    }

    /* ------------------------------------------------------------------
     | Steps
     * ------------------------------------------------------------------ */

    public function next(): void
    {
        if ($this->registered()) {
            return;
        }

        $this->validateStep($this->step);

        $this->step = min(self::STEPS, $this->step + 1);
        $this->dispatch('talent-step', step: $this->step);
    }

    public function back(): void
    {
        $this->resetErrorBag();

        // After Submit only the optional steps can be moved between.
        $this->step = $this->registered() ? max(self::STEPS + 1, $this->step - 1) : max(1, $this->step - 1);
        $this->dispatch('talent-step', step: $this->step);
    }

    /**
     * Reopens a saved step after the answers were restored from localStorage:
     * stops at the first earlier step that is not complete.
     */
    public function resume(int $step): void
    {
        if ($this->registered()) {
            return;
        }

        $step = max(1, min(self::STEPS, $step));

        if ($this->role !== '' && ! array_key_exists($this->role, $this->openRoles)) {
            $this->role = '';
        }

        foreach (range(1, $step) as $current) {
            if ($current === $step || Validator::make($this->stepData($current), $this->rules($current))->fails()) {
                $this->step = $current;
                break;
            }
        }
    }

    public function submit(TalentRegistrar $registrar, Turnstile $turnstile): void
    {
        if ($this->registered()) {
            return;
        }

        // A bot filled in the hidden field: act as if it worked, save nothing.
        if (filled($this->website)) {
            $this->redirect($this->pageUrl('join_thanks'));

            return;
        }

        foreach (range(1, self::STEPS) as $step) {
            try {
                $this->validateStep($step);
            } catch (ValidationException $exception) {
                $this->step = $step;
                $this->dispatch('talent-step', step: $step);

                throw $exception;
            }
        }

        $limiterKey = 'talent-form:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('talent.rate_limit.attempts'))) {
            $this->addError('form', __('talent.errors.throttled', [
                'minutes' => (int) ceil(RateLimiter::availableIn($limiterKey) / 60),
            ]));

            return;
        }

        if (! $turnstile->verify($this->turnstileToken, request()->ip())) {
            $this->turnstileToken = '';
            $this->addError('turnstile', __('talent.errors.turnstile'));
            $this->dispatch('talent-turnstile-reset');

            return;
        }

        RateLimiter::hit($limiterKey, (int) config('talent.rate_limit.decay_seconds'));

        $autofillCv = $this->temporaryCv();
        $cv = $this->cv ?? $autofillCv;

        // The autofill upload was deleted after the form was checked (24 hours later).
        if ($cv === null) {
            $this->cvToken = null;
            $this->step = 3;
            $this->addError('cv', __('talent.errors.cv_required'));

            return;
        }

        [$candidate, $outcome, $cvPath] = $registrar->registerCandidate([
            'role' => $this->role ?: null,
            'name' => trim($this->name),
            'email' => trim($this->email),
            'phone' => Phone::normalize($this->phone, $this->phoneCountry),
            'country' => $this->country,
            'city' => trim($this->city),
            'preferred_locale' => $this->preferredLocale,
            'discipline' => $this->discipline,
            'job_title' => trim($this->jobTitle),
            'experience_level' => $this->experience,
            'skills' => $this->skills,
            'preferred_role' => trim($this->preferredRole),
            'work_arrangement' => $this->arrangement,
            'availability' => $this->availability,
            'linkedin_url' => trim($this->linkedin),
            'portfolio_url' => trim($this->portfolio),
            'statement' => trim($this->statement),
            'consent_application' => $this->consentApplication,
            'consent_talent_pool' => $this->consentTalentPool,
            'autofill_used' => $this->autofilled !== [],
            'fields_edited_count' => $this->fieldsEditedCount(),
            'fill_method' => $this->usedFillMethod(),
        ], $cv, $this->source);

        // A CV chosen on step 3 replaced the autofill one: that one is not needed.
        if ($cv !== $autofillCv) {
            $autofillCv?->delete();
        }

        // Phase 10: the thanks page sends the "Registration submitted" analytics
        // event once (handed over as a flash when the optional steps end).
        session()->put('talent.submitted', $this->usedFillMethod());
        session()->put(self::REGISTERED_SESSION, ['candidate' => $candidate->getKey(), 'outcome' => $outcome->value, 'cv' => $cvPath]);
        session()->forget(self::CV_SESSION);

        $this->reset('cv', 'consentApplication', 'consentTalentPool', 'turnstileToken');
        $this->openBackgroundSteps($candidate->getKey(), $outcome->value, $cvPath);

        // The view forgets the answers saved on this device.
        $this->dispatch('talent-registered');
        $this->dispatch('talent-step', step: $this->step);
    }

    /**
     * Phase 11 addition: "Submit and finish later" on step 3. Registers the
     * person as Submit does, then goes straight to the thank-you page; the
     * education and work experience can be added later on the dashboard.
     */
    public function submitAndFinish(TalentRegistrar $registrar, Turnstile $turnstile): void
    {
        if ($this->registered()) {
            return;
        }

        $this->submit($registrar, $turnstile);

        if ($this->registered()) {
            $this->complete();
        }
    }

    /* ------------------------------------------------------------------
     | Education and work experience (optional steps 4 and 5)
     * ------------------------------------------------------------------ */

    /** Step 4: save the qualifications (none is fine) and go on to step 5. */
    public function saveEducation(TalentRegistrar $registrar): void
    {
        if (! $this->registered() || $this->step !== 4) {
            return;
        }

        $this->saveBackgroundStep($registrar, CandidateBackground::EDUCATIONS);

        $this->step = 5;
        $this->dispatch('talent-step', step: $this->step);
    }

    /** Step 5: save the work experience (none is fine) and finish. */
    public function finish(TalentRegistrar $registrar): void
    {
        if (! $this->registered() || $this->step !== 5) {
            return;
        }

        $this->saveBackgroundStep($registrar, CandidateBackground::EXPERIENCES);
        $this->complete();
    }

    /** "Skip": step 4 goes on to step 5 without saving; step 5 finishes. */
    public function skip(): void
    {
        if (! $this->registered()) {
            return;
        }

        $this->resetErrorBag();

        if ($this->step === 4) {
            $this->step = 5;
            $this->dispatch('talent-step', step: $this->step);

            return;
        }

        $this->complete();
    }

    private function saveBackgroundStep(TalentRegistrar $registrar, string $kind): void
    {
        try {
            $records = $this->validatedBackground($kind);
        } catch (ValidationException $exception) {
            $this->dispatch('talent-invalid');

            throw $exception;
        }

        $registrar->saveBackground((int) $this->registeredId, RegistrationOutcome::from($this->registeredOutcome), $kind, $records);
    }

    private function openBackgroundSteps(int $candidateId, string $outcome, ?string $cvPath = null): void
    {
        $this->registeredId = $candidateId;
        $this->registeredCv = is_string($cvPath) && SavedCvScan::for($cvPath) !== null ? $cvPath : null;
        $this->registeredOutcome = RegistrationOutcome::tryFrom($outcome)?->value ?? RegistrationOutcome::Created->value;
        $this->step = 4;

        // Never filled in from the profile: the form must not show what an
        // address already holds (the person may not own it).
        $this->educations = [CandidateBackground::blankEducation()];
        $this->experiences = [CandidateBackground::blankExperience()];
    }

    private function registered(): bool
    {
        return $this->registeredId !== null;
    }

    /** The end: forget the registration in the session and show the thanks page. */
    private function complete(): void
    {
        if ($this->registered()) {
            session()->put(self::RESEND_SESSION, ['candidate' => (int) $this->registeredId, 'outcome' => $this->registeredOutcome]);
        }

        session()->forget(self::REGISTERED_SESSION);
        session()->flash('talent.submitted', session()->pull('talent.submitted', FillMethod::Manual->value));

        $this->redirect($this->pageUrl('join_thanks'));
    }

    /* ------------------------------------------------------------------
     | CV autofill
     * ------------------------------------------------------------------ */

    /**
     * A CV was dropped at the top of step 1: keep it, then read it (AI) or
     * scan it for the copy panel (scanner), as the chosen fill method says.
     */
    public function updatedAutofillFile(): void
    {
        if ($this->autofillFile === null || $this->fillMethods() === [FillMethod::Manual->value]) {
            $this->autofillFile = null;

            return;
        }

        $this->validateOnly('autofillFile', ['autofillFile' => $this->cvRules()], $this->cvMessages('autofillFile'), $this->validationAttributes());

        // A new CV replaces the one uploaded before.
        $this->temporaryCv()?->delete();

        $upload = TemporaryCv::store($this->autofillFile);
        $this->autofillFile->delete();
        $this->autofillFile = null;

        $this->cvToken = $upload->token;
        session()->put(self::CV_SESSION, $upload->token); // Phase 11 addition: kept on a refresh
        $this->reset('autofillState', 'autofillStage', 'autofillError', 'autofillStartedAt', 'autofilled', 'scanState', 'scanError', 'scanStartedAt');
        $this->resetErrorBag('cv');

        match ($this->fillMethod) {
            FillMethod::Ai->value => $this->startAutofill($upload),
            FillMethod::Scanner->value => $this->startScan($upload),
            default => null,
        };
    }

    /**
     * The fill method was switched. Its work starts on the CV already
     * uploaded; answers already given stay.
     */
    public function updatedFillMethod(): void
    {
        if (! in_array($this->fillMethod, $this->fillMethods(), true)) {
            $this->fillMethod = $this->fillMethods()[0];

            return;
        }

        $upload = $this->temporaryCv();

        if ($upload === null) {
            return;
        }

        if ($this->fillMethod === FillMethod::Ai->value && $this->autofillState === '') {
            $this->startAutofill($upload);
        }

        if ($this->fillMethod === FillMethod::Scanner->value && ! in_array($this->scanState, ['scanning', 'done'], true)) {
            $this->startScan($upload);
        }
    }

    /** Reads the CV with Ollama; with the scanner running, it is scanned first. */
    private function startAutofill(TemporaryCv $upload): void
    {
        if (! $this->autofillAvailable()) {
            return;
        }

        $this->autofilled = [];
        $this->autofillError = '';

        $limiterKey = 'cv-autofill:'.request()->ip();

        // Too many uploads from this address: keep the CV, skip the reading.
        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('talent.autofill.rate_limit.attempts'))) {
            $this->autofillState = 'failed';
            $this->autofillError = 'busy';

            return;
        }

        RateLimiter::hit($limiterKey, (int) config('talent.autofill.rate_limit.decay_seconds'));

        $this->autofillState = 'reading';
        $this->autofillStage = TemporaryCv::QUEUED;
        $this->autofillStartedAt = now()->getTimestamp();

        if ($this->scannerAvailable() && $upload->scanStatus() === []) {
            ScanCvJob::dispatch($upload->token, thenParse: true);
        } else {
            ParseCvJob::dispatch($upload->token);
        }

        // With a synchronous queue (tests) the result is already there.
        $this->checkAutofill();
    }

    /** Scans the CV for the copy panel, unless AI autofill already did. */
    private function startScan(TemporaryCv $upload): void
    {
        if (! $this->scannerAvailable()) {
            return;
        }

        $this->scanError = '';
        $this->scanStartedAt = now()->getTimestamp();
        $stage = $upload->scanStatus()['stage'] ?? null;

        if (in_array($stage, [TemporaryCv::SCANNING, TemporaryCv::DONE], true)) {
            $this->scanState = 'scanning';
            $this->checkScan();

            return;
        }

        $limiterKey = 'cv-scan:'.request()->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, (int) config('talent.scanner.rate_limit.attempts'))) {
            $this->scanState = 'failed';
            $this->scanError = 'busy';

            return;
        }

        RateLimiter::hit($limiterKey, (int) config('talent.scanner.rate_limit.decay_seconds'));

        $this->scanState = 'scanning';
        ScanCvJob::dispatch($upload->token);

        // With a synchronous queue (tests) the scan is already there.
        $this->checkScan();
    }

    /** "Try again" after a failed scan. */
    public function retryScan(): void
    {
        $upload = $this->temporaryCv();

        if ($upload === null || $this->fillMethod !== FillMethod::Scanner->value || $this->scanState !== 'failed') {
            return;
        }

        $upload->forgetScan();
        $this->startScan($upload);
    }

    /** Called every 2 seconds while the CV is being scanned (wire:poll). */
    public function checkScan(): void
    {
        if ($this->scanState !== 'scanning') {
            return;
        }

        $status = $this->temporaryCv()?->scanStatus() ?? ['stage' => TemporaryCv::FAILED, 'error' => 'failed'];
        $stage = $status['stage'] ?? TemporaryCv::SCANNING;

        if ($stage === TemporaryCv::DONE && CvScan::for($this->temporaryCv()) !== null) {
            $this->scanState = 'done';
            $this->dispatch('talent-scanned');

            return;
        }

        $timedOut = now()->getTimestamp() - (int) $this->scanStartedAt >= (int) config('talent.scanner.give_up_seconds');

        if ($stage !== TemporaryCv::FAILED && $stage !== TemporaryCv::DONE && ! $timedOut) {
            return;
        }

        $error = $stage === TemporaryCv::FAILED ? (string) ($status['error'] ?? 'failed') : 'timeout';
        $this->scanError = in_array($error, ['password_protected', 'unreadable', 'timeout', 'busy'], true) ? $error : 'failed';
        $this->scanState = 'failed';
    }

    /**
     * A contact chip in the copy panel: fills in the email, phone number or
     * LinkedIn profile the scanner found (read here, not sent by the browser).
     */
    public function useDetected(string $kind): void
    {
        $value = CvScan::for($this->temporaryCv())?->detected()[$kind] ?? null;

        if (! is_string($value) || $value === '' || ! in_array($kind, ['email', 'phone', 'linkedin'], true)) {
            return;
        }

        if ($kind === 'phone') {
            $phone = CvFormMapper::phone($value, $this->country !== '' ? $this->country : $this->phoneCountry);

            if ($phone === null) {
                return;
            }

            [$this->phoneCountry, $this->phone] = $phone;
        } else {
            $this->{$kind} = $value;
        }

        $this->resetErrorBag($kind);
        $this->dispatch('talent-filled', message: __('talent.scanner.filled', ['field' => __("talent.fields.{$kind}")]));
    }

    /** Called every 2 seconds while the CV is being read (wire:poll). */
    public function checkAutofill(): void
    {
        if ($this->autofillState !== 'reading') {
            return;
        }

        $upload = $this->temporaryCv();
        $status = $upload?->status() ?? ['stage' => TemporaryCv::FAILED, 'error' => 'failed'];

        if (in_array($status['stage'], [TemporaryCv::QUEUED, TemporaryCv::READING, TemporaryCv::ANALYSING], true)) {
            $this->autofillStage = $status['stage'];
        }

        if ($status['stage'] === TemporaryCv::DONE && is_array($status['fields'] ?? null)) {
            $this->applyAutofill($status['fields']);
            $this->autofillState = 'done';
            $this->dispatch('talent-autofilled', state: $this->autofillState);

            return;
        }

        $timedOut = now()->getTimestamp() - (int) $this->autofillStartedAt >= (int) config('talent.autofill.give_up_seconds');

        if ($status['stage'] !== TemporaryCv::FAILED && ! $timedOut) {
            return;
        }

        // Use what could be read before it stopped (email, phone, LinkedIn).
        $this->applyAutofill(array_filter((array) ($status['contact'] ?? [])));

        $error = $status['stage'] === TemporaryCv::FAILED ? (string) ($status['error'] ?? 'failed') : 'timeout';
        $this->autofillError = in_array($error, ['no_text', 'unreadable', 'timeout'], true) ? $error : 'failed';
        $this->autofillState = $this->autofilled !== [] ? 'partial' : 'failed';
        $this->dispatch('talent-autofilled', state: $this->autofillState);
    }

    /** Forget the autofill CV (the answers it filled in stay). */
    public function removeAutofillCv(): void
    {
        $this->temporaryCv()?->delete();
        session()->forget(self::CV_SESSION);

        $this->reset('cvToken', 'autofillState', 'autofillStage', 'autofillError', 'autofillStartedAt', 'autofilled', 'scanState', 'scanError', 'scanStartedAt');
    }

    /**
     * Fills in the fields that are still empty: never overwrites an answer.
     *
     * @param  array<string, mixed>  $parsed  CvParser output
     */
    private function applyAutofill(array $parsed): void
    {
        $values = CvFormMapper::toForm($parsed, $this->country !== '' ? $this->country : $this->phoneCountry);
        $filled = [];

        foreach ($values as $field => $value) {
            // The calling code goes with the phone number; answered fields are kept.
            if ($field === 'phoneCountry' || ! in_array($this->{$field}, ['', []], true)) {
                continue;
            }

            $this->{$field} = $value;
            $filled[$field] = $value;

            if ($field === 'phone') {
                $this->phoneCountry = $values['phoneCountry'];
                $filled['phoneCountry'] = $values['phoneCountry'];
            }
        }

        // As when the country is chosen by hand: suggest its calling code.
        if (isset($filled['country']) && $this->phone === '' && Phone::callingCode($this->country)) {
            $this->phoneCountry = $this->country;
        }

        $this->autofilled = $filled;
        $this->resetErrorBag(array_keys($filled));
    }

    /** How many of the fields filled in from the CV were changed before Submit. */
    private function fieldsEditedCount(): int
    {
        $slugs = fn (array $skills) => collect($skills)->map(fn (string $skill) => Skill::slugFor($skill))->sort()->values()->all();

        return collect($this->autofilled)->except('phoneCountry')->filter(fn (mixed $value, string $field) => match ($field) {
            'phone' => Phone::normalize((string) $value, (string) ($this->autofilled['phoneCountry'] ?? $this->phoneCountry)) !== Phone::normalize($this->phone, $this->phoneCountry),
            'skills' => $slugs((array) $value) !== $slugs($this->skills),
            default => trim((string) $this->{$field}) !== trim((string) $value),
        })->count();
    }

    /** The scan of the CV saved on Submit (Phase 11 addition). */
    private function savedScan(): ?SavedCvScan
    {
        return SavedCvScan::for($this->registeredCv);
    }

    private function temporaryCv(): ?TemporaryCv
    {
        return TemporaryCv::find($this->cvToken);
    }

    /** "Fill with AI": set up (config) and switched on by the admin (Phase 11 addition). */
    private function autofillAvailable(): bool
    {
        return CvTools::autofillAvailable();
    }

    /** "Scan my CV and copy": set up (config) and switched on by the admin (Phase 11 addition). */
    private function scannerAvailable(): bool
    {
        return CvTools::scannerAvailable();
    }

    /** @return non-empty-list<string> The fill methods on offer, the default first. */
    private function fillMethods(): array
    {
        return array_values(array_filter([
            $this->autofillAvailable() ? FillMethod::Ai->value : null,
            $this->scannerAvailable() ? FillMethod::Scanner->value : null,
            FillMethod::Manual->value,
        ]));
    }

    /**
     * The method saved with the candidate: AI or scanner only when it worked
     * (AI read the CV, or the scan was shown); otherwise they typed it in.
     */
    private function usedFillMethod(): string
    {
        return match ($this->fillMethod) {
            FillMethod::Ai->value => in_array($this->autofillState, ['done', 'partial'], true) ? FillMethod::Ai->value : FillMethod::Manual->value,
            FillMethod::Scanner->value => $this->scanState === 'done' ? FillMethod::Scanner->value : FillMethod::Manual->value,
            default => FillMethod::Manual->value,
        };
    }

    /**
     * The finished scan for the copy panel: steps 1-3 with "Scan my CV and
     * copy"; steps 4 and 5 (Phase 11 addition) the saved CV's scan, whatever
     * the fill method, so the education and work forms can be copied into.
     */
    private function copyPanelScan(): ?CvScan
    {
        if ($this->registered()) {
            return $this->scannerAvailable() ? CvScan::for($this->savedScan()) : null;
        }

        return $this->fillMethod === FillMethod::Scanner->value && $this->scanState === 'done'
            ? CvScan::for($this->temporaryCv())
            : null;
    }

    /**
     * Required fields still empty after autofill, on $step (highlighted in the form).
     *
     * @return list<string>
     */
    private function missingAfterAutofill(int $step): array
    {
        if (! in_array($this->autofillState, ['done', 'partial'], true) || $step > 2) {
            return [];
        }

        $data = $this->stepData($step);

        return array_values(array_filter(
            array_keys(array_filter($this->rules($step), fn (array $rules) => in_array('required', $rules, true))),
            fn (string $field) => in_array($data[$field] ?? '', ['', []], true),
        ));
    }

    /* ------------------------------------------------------------------
     | Skills type-ahead
     * ------------------------------------------------------------------ */

    /** Adds a skill: an approved one with its usual spelling, or the candidate's own. */
    public function addSkill(?string $name = null): void
    {
        $name = Skill::clean(mb_substr((string) ($name ?? $this->skillQuery), 0, (int) config('talent.skills.max_length')));
        $this->skillQuery = '';

        if ($name === '') {
            return;
        }

        if (count($this->skills) >= (int) config('talent.skills.max')) {
            $this->addError('skills', __('talent.errors.skills_max', ['max' => config('talent.skills.max')]));

            return;
        }

        $slug = Skill::slugFor($name);

        if ($slug === '' || collect($this->skills)->contains(fn (string $skill) => Skill::slugFor($skill) === $slug)) {
            return;
        }

        $known = Skill::query()->approved()->where('slug', $slug)->value('name');
        $this->skills[] = $known ?? $name;
        $this->resetErrorBag('skills');
    }

    public function removeSkill(int $index): void
    {
        unset($this->skills[$index]);
        $this->skills = array_values($this->skills);
    }

    /** @return list<string> Approved skills matching what is typed, best matches first. */
    #[Computed]
    public function skillSuggestions(): array
    {
        $term = Skill::clean($this->skillQuery);

        if ($term === '') {
            return [];
        }

        $chosen = array_map(fn (string $skill) => Skill::slugFor($skill), $this->skills);
        $like = '%'.addcslashes(mb_strtolower($term), '\\%_').'%';

        return Skill::query()
            ->approved()
            ->whereRaw('lower(name) like ?', [$like])
            ->whereNotIn('slug', $chosen)
            ->orderByRaw('case when lower(name) like ? then 0 else 1 end', [addcslashes(mb_strtolower($term), '\\%_').'%'])
            ->orderBy('name')
            ->limit(8)
            ->pluck('name')
            ->all();
    }

    /* ------------------------------------------------------------------
     | Validation
     * ------------------------------------------------------------------ */

    public function updatedCv(): void
    {
        $this->validateOnly('cv', $this->rules(3), $this->cvMessages(), $this->validationAttributes());
    }

    /**
     * A field that shows an error is checked again as soon as it changes, so
     * the message goes away once the answer is fixed (others wait for Continue).
     */
    public function updated(string $property): void
    {
        $field = strtok($property, '.');

        if (in_array($field, ['cv', 'autofillFile'], true) || ! $this->getErrorBag()->has($field)) {
            return;
        }

        $step = collect(range(1, self::STEPS))->first(fn (int $step) => array_key_exists($field, $this->rules($step)));

        if ($step === null) {
            return;
        }

        $validator = Validator::make($this->stepData($step), [$field => $this->rules($step)[$field]], $this->cvMessages(), $this->validationAttributes());

        $this->resetErrorBag($field);

        if ($validator->fails()) {
            $this->addError($field, $validator->errors()->first($field));
        }
    }

    public function updatedPhoneCountry(): void
    {
        $this->phoneCountry = strtoupper($this->phoneCountry);
    }

    public function updatedCountry(): void
    {
        // Suggest the country's calling code until a number is typed.
        if ($this->phone === '' && Phone::callingCode($this->country)) {
            $this->phoneCountry = $this->country;
        }
    }

    private function validateStep(int $step): void
    {
        $this->resetErrorBag();

        try {
            Validator::make($this->stepData($step), $this->rules($step), $this->cvMessages(), $this->validationAttributes())->validate();
        } catch (ValidationException $exception) {
            // Phase 10: the view's script moves focus to the first field with an
            // error, so a screen reader reads its label and the message.
            $this->dispatch('talent-invalid');

            throw $exception;
        }
    }

    /** @return array<string, mixed> */
    private function stepData(int $step): array
    {
        return match ($step) {
            1 => [
                'role' => $this->role, 'name' => $this->name, 'email' => $this->email,
                'phoneCountry' => $this->phoneCountry, 'phone' => $this->phone, 'country' => $this->country,
                'city' => $this->city, 'preferredLocale' => $this->preferredLocale,
            ],
            2 => [
                'discipline' => $this->discipline, 'jobTitle' => $this->jobTitle, 'experience' => $this->experience,
                'skills' => $this->skills, 'preferredRole' => $this->preferredRole, 'arrangement' => $this->arrangement,
                'availability' => $this->availability, 'linkedin' => $this->linkedin, 'portfolio' => $this->portfolio,
                'statement' => $this->statement,
            ],
            default => [
                'cv' => $this->cv, 'consentApplication' => $this->consentApplication,
                'consentTalentPool' => $this->consentTalentPool,
            ],
        };
    }

    /** @return array<string, mixed> */
    private function rules(int $step): array
    {
        return match ($step) {
            1 => [
                'role' => ['nullable', 'string', Rule::in(array_keys($this->openRoles))],
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'email' => ['required', 'string', 'email:rfc', 'max:190'],
                'phoneCountry' => ['required', Rule::in(array_keys(Phone::CALLING_CODES))],
                'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail) {
                    if (Phone::normalize((string) $value, $this->phoneCountry) === null) {
                        $fail(__('talent.errors.phone'));
                    }
                }],
                'country' => ['required', function (string $attribute, mixed $value, Closure $fail) {
                    if (! is_string($value) || ! Countries::exists($value)) {
                        $fail(__('talent.errors.country'));
                    }
                }],
                'city' => ['required', 'string', 'max:80'],
                'preferredLocale' => ['required', Rule::in(Locales::all())],
            ],
            2 => [
                'discipline' => ['required', Rule::enum(Discipline::class)],
                'jobTitle' => ['required', 'string', 'max:120'],
                'experience' => ['required', Rule::enum(ExperienceLevel::class)],
                'skills' => ['required', 'array', 'min:1', 'max:'.config('talent.skills.max')],
                'skills.*' => ['string', 'max:'.config('talent.skills.max_length')],
                'preferredRole' => ['nullable', 'string', 'max:120'],
                'arrangement' => ['required', Rule::enum(WorkPreference::class)],
                'availability' => ['required', Rule::enum(Availability::class)],
                'linkedin' => ['nullable', 'string', 'max:255', 'url:https,http', function (string $attribute, mixed $value, Closure $fail) {
                    $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));

                    if ($host !== '' && $host !== 'linkedin.com' && ! str_ends_with($host, '.linkedin.com')) {
                        $fail(__('talent.errors.linkedin'));
                    }
                }],
                'portfolio' => ['nullable', 'string', 'max:255', 'url:https,http'],
                'statement' => ['nullable', 'string', 'max:2000'],
            ],
            default => [
                // The CV uploaded for autofill counts, unless another one is chosen here.
                'cv' => $this->cv === null && $this->temporaryCv() !== null ? ['nullable'] : $this->cvRules(),
                // Applying for a role needs that consent; joining without a role needs the talent pool one.
                'consentApplication' => $this->role !== '' ? ['accepted'] : ['boolean'],
                'consentTalentPool' => $this->role === '' ? ['accepted'] : ['boolean'],
            ],
        };
    }

    /**
     * A PDF within the size limit (Phase 9: PDF only), for the CV and for the
     * autofill upload: the extension, the detected type and the file's first
     * bytes (%PDF) must all say PDF.
     *
     * @return list<mixed>
     */
    private function cvRules(): array
    {
        return [
            'required',
            'file',
            // Phase 10: ClamAV first, so an infected file is named as such.
            new VirusFree,
            'mimes:pdf',
            'extensions:pdf',
            'max:'.config('talent.cv.max_kb'),
            new PdfFile,
        ];
    }

    /** @return array<string, string> Plain messages for a CV field (the defaults read "The Your CV field…"). */
    private function cvMessages(string $field = 'cv'): array
    {
        $mb = (int) config('talent.cv.max_kb') / 1024;
        $type = __('talent.errors.cv_type', ['size' => $mb]);
        $size = __('talent.errors.cv_size', ['size' => $mb]);

        return [
            "{$field}.required" => __('talent.errors.cv_required'),
            "{$field}.file" => $type,
            "{$field}.mimes" => $type,
            "{$field}.extensions" => $type,
            "{$field}.max" => $size,
            "{$field}.uploaded" => $size,
        ];
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        return collect([
            'role', 'name', 'email', 'phoneCountry', 'phone', 'country', 'city', 'preferredLocale',
            'discipline', 'jobTitle', 'experience', 'skills', 'preferredRole', 'arrangement',
            'availability', 'linkedin', 'portfolio', 'statement', 'cv', 'consentApplication', 'consentTalentPool',
        ])->mapWithKeys(fn (string $field) => [$field => __("talent.fields.{$field}")])
            ->put('skills.*', __('talent.fields.skill'))
            ->all();
    }

    /* ------------------------------------------------------------------
     | Data for the view
     * ------------------------------------------------------------------ */

    /** @return array<string, string> Open roles: slug => title in the page language. */
    #[Computed]
    public function openRoles(): array
    {
        return JobRole::query()->listed()->orderByDesc('published_at')->get()
            ->mapWithKeys(fn (JobRole $role) => [$role->slug => (string) $role->translated('title', $this->locale)])
            ->all();
    }

    public function render(): View
    {
        // The step is a public property: keep it to steps 1-3 before Submit and 4-5 after.
        $this->step = $this->registered()
            ? max(self::STEPS + 1, min(self::LAST_STEP, $this->step))
            : max(1, min(self::STEPS, $this->step));

        $scan = $this->copyPanelScan();

        return view('livewire.talent-registration', [
            'countries' => Countries::options($this->locale),
            'callingCodes' => Phone::options($this->locale),
            'disciplines' => Discipline::options(),
            'experienceLevels' => ExperienceLevel::options(),
            'arrangements' => WorkPreference::options(),
            'availabilities' => Availability::options(),
            'locales' => collect(Locales::all())->mapWithKeys(fn (string $code) => [$code => Locales::name($code)])->all(),
            'turnstile' => app(Turnstile::class),
            'autofillAvailable' => $this->autofillAvailable(),
            'fillMethods' => $this->fillMethods(),
            'scan' => $scan,
            // The copy panel beside the form, on every step once the CV is
            // scanned (Phase 11 addition: it stays for steps 3 to 5 too).
            'split' => $scan !== null,
            // Steps 4 and 5: the saved CV is still being scanned; the page checks again.
            'savedScanPending' => $this->registered() && $scan === null && $this->scannerAvailable() && ($this->savedScan()?->pending() ?? false),
            'temporaryCv' => $this->temporaryCv(),
            'missing' => $this->missingAfterAutofill($this->step),
        ] + $this->backgroundOptions($this->locale));
    }

    private function pageUrl(string $page): string
    {
        return url($this->locale.'/'.trans("routes.{$page}", [], $this->locale));
    }
}
