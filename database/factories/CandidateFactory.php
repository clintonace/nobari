<?php

namespace Database\Factories;

use App\Models\Candidate;
use App\Support\Talent\Availability;
use App\Support\Talent\CandidateStatus;
use App\Support\Talent\Discipline;
use App\Support\Talent\ExperienceLevel;
use App\Support\Talent\WorkPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Candidate>
 */
class CandidateFactory extends Factory
{
    protected $model = Candidate::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '+4915123'.$this->faker->numerify('######'),
            'country' => 'DE',
            'city' => $this->faker->city(),
            'discipline' => $this->faker->randomElement(Discipline::cases()),
            'job_title' => $this->faker->jobTitle(),
            'experience_level' => $this->faker->randomElement(ExperienceLevel::cases()),
            'preferred_role' => null,
            'linkedin_url' => null,
            'portfolio_url' => null,
            'availability' => $this->faker->randomElement(Availability::cases()),
            'work_arrangement' => $this->faker->randomElement(WorkPreference::cases()),
            'statement' => null,
            'preferred_locale' => 'en',
            'source' => null,
            'status' => CandidateStatus::Pending,
            'email_verified_at' => null,
            'cv_path' => null,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'status' => CandidateStatus::Active,
            'email_verified_at' => now(),
        ]);
    }

    /** Points at a CV file; the test puts the file on the faked "cvs" disk itself. */
    public function withCv(string $path = 'existing-cv.pdf'): static
    {
        return $this->state([
            'cv_path' => $path,
            'cv_original_name' => 'cv.pdf',
            'cv_mime' => 'application/pdf',
            'cv_size' => 1024,
            'cv_uploaded_at' => now(),
        ]);
    }
}
