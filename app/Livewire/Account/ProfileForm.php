<?php

namespace App\Livewire\Account;

use App\Models\Candidate;
use App\Models\Skill;
use App\Support\Countries;
use App\Support\Locales;
use App\Support\Phone;
use App\Support\Talent\Availability;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\GermanLevel;
use App\Support\Talent\WorkPreference;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * "My profile" on the candidate dashboard (Phase 11): the same fields and
 * rules as the Talent Network form (App\Livewire\TalentRegistration), plus
 * the German level. Changes apply straight away: the candidate is logged in,
 * so no confirmation email is needed. The email address is not editable
 * here (it is the login and was confirmed).
 *
 * The profile is always the logged-in candidate's own: it is looked up from
 * the "candidate" guard on every request, never from a value the browser sends.
 */
class ProfileForm extends Component
{
    public string $name = '';

    public string $phoneCountry = 'DE';

    public string $phone = '';

    public string $country = '';

    public string $city = '';

    public string $preferredLocale = 'en';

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

    public string $germanLevel = '';

    public bool $saved = false;

    #[Locked]
    public string $locale = 'en';

    public function mount(): void
    {
        $this->locale = App::getLocale();
        $candidate = $this->candidate();

        $this->name = (string) $candidate->name;
        $this->phone = (string) $candidate->phone;
        $this->country = (string) $candidate->country;
        $this->phoneCountry = Phone::callingCode($this->country) ? $this->country : 'DE';
        $this->city = (string) $candidate->city;
        $this->preferredLocale = in_array($candidate->preferred_locale, Locales::all(), true) ? $candidate->preferred_locale : $this->locale;
        $this->discipline = (string) $candidate->discipline?->value;
        $this->jobTitle = (string) $candidate->job_title;
        $this->experience = (string) $candidate->experience_level?->value;
        $this->skills = $candidate->skills->pluck('name')->values()->all();
        $this->preferredRole = (string) $candidate->preferred_role;
        $this->arrangement = (string) $candidate->work_arrangement?->value;
        $this->availability = (string) $candidate->availability?->value;
        $this->linkedin = (string) $candidate->linkedin_url;
        $this->portfolio = (string) $candidate->portfolio_url;
        $this->statement = (string) $candidate->statement;
        $this->germanLevel = (string) $candidate->german_level?->value;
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

    public function save(): void
    {
        $this->saved = false;
        $this->resetErrorBag();

        try {
            $data = Validator::make($this->formData(), $this->rules(), [], $this->validationAttributes())->validate();
        } catch (ValidationException $exception) {
            $this->dispatch('account-invalid');

            throw $exception;
        }

        $candidate = $this->candidate();

        $candidate->fill([
            'name' => trim($data['name']),
            'phone' => Phone::normalize($data['phone'], $data['phoneCountry']),
            'country' => $data['country'],
            'city' => trim($data['city']),
            'preferred_locale' => $data['preferredLocale'],
            'discipline' => $data['discipline'],
            'job_title' => trim($data['jobTitle']),
            'experience_level' => $data['experience'],
            'preferred_role' => trim((string) ($data['preferredRole'] ?? '')) ?: null,
            'work_arrangement' => $data['arrangement'],
            'availability' => $data['availability'],
            'linkedin_url' => trim((string) ($data['linkedin'] ?? '')) ?: null,
            'portfolio_url' => trim((string) ($data['portfolio'] ?? '')) ?: null,
            'statement' => trim((string) ($data['statement'] ?? '')) ?: null,
            'german_level' => ($data['germanLevel'] ?? '') ?: null,
        ]);

        $changed = array_keys($candidate->getDirty());
        $candidate->save();

        $before = $candidate->skills()->pluck('skills.id')->sort()->values()->all();
        $candidate->skills()->sync(Skill::idsFor($this->skills));
        $after = $candidate->skills()->pluck('skills.id')->sort()->values()->all();

        if ($before !== $after) {
            $changed[] = 'skills';
        }

        if ($changed !== []) {
            activity('recruitment')
                ->performedOn($candidate)
                ->causedBy($candidate)
                ->withProperties(['fields' => array_values(array_diff($changed, ['updated_at']))])
                ->event('profile_updated')
                ->log('profile_updated');
        }

        $this->saved = true;
    }

    /* ------------------------------------------------------------------
     | Skills type-ahead (as in the Talent Network form)
     * ------------------------------------------------------------------ */

    public function addSkill(?string $name = null): void
    {
        $name = Skill::clean(mb_substr((string) ($name ?? $this->skillQuery), 0, (int) config('talent.skills.max_length')));
        $this->skillQuery = '';
        $this->saved = false;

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
        $this->saved = false;
    }

    /** @return list<string> */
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
            ->orderBy('name')
            ->limit(8)
            ->pluck('name')
            ->all();
    }

    /* ------------------------------------------------------------------
     | Validation
     * ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'name' => $this->name, 'phoneCountry' => $this->phoneCountry, 'phone' => $this->phone,
            'country' => $this->country, 'city' => $this->city, 'preferredLocale' => $this->preferredLocale,
            'discipline' => $this->discipline, 'jobTitle' => $this->jobTitle, 'experience' => $this->experience,
            'skills' => $this->skills, 'preferredRole' => $this->preferredRole, 'arrangement' => $this->arrangement,
            'availability' => $this->availability, 'linkedin' => $this->linkedin, 'portfolio' => $this->portfolio,
            'statement' => $this->statement, 'germanLevel' => $this->germanLevel,
        ];
    }

    /** @return array<string, mixed> The Talent Network form's rules (steps 1 and 2), without email and role. */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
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
            'germanLevel' => ['nullable', Rule::enum(GermanLevel::class)],
        ];
    }

    /** @return array<string, string> */
    private function validationAttributes(): array
    {
        return collect([
            'name', 'phoneCountry', 'phone', 'country', 'city', 'preferredLocale', 'discipline', 'jobTitle',
            'experience', 'skills', 'preferredRole', 'arrangement', 'availability', 'linkedin', 'portfolio', 'statement',
        ])->mapWithKeys(fn (string $field) => [$field => __("talent.fields.{$field}")])
            ->put('skills.*', __('talent.fields.skill'))
            ->put('germanLevel', __('account.fields.german_level'))
            ->all();
    }

    private function candidate(): Candidate
    {
        $candidate = Auth::guard('candidate')->user();

        abort_unless($candidate instanceof Candidate, 403);

        return $candidate;
    }

    public function render(): View
    {
        return view('livewire.account.profile-form', [
            'email' => $this->candidate()->email,
            'countries' => Countries::options($this->locale),
            'callingCodes' => Phone::options($this->locale),
            'disciplines' => Discipline::options(),
            'experienceLevels' => ExperienceLevel::options(),
            'arrangements' => WorkPreference::options(),
            'availabilities' => Availability::options(),
            'germanLevels' => GermanLevel::options(),
            'locales' => collect(Locales::all())->mapWithKeys(fn (string $code) => [$code => Locales::name($code)])->all(),
        ]);
    }
}
