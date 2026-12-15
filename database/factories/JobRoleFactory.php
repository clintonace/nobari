<?php

namespace Database\Factories;

use App\Models\JobRole;
use App\Support\Careers\EngagementType;
use App\Support\Careers\JobStatus;
use App\Support\Careers\WorkArrangement;
use App\Support\Careers\Workstream;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<JobRole>
 */
class JobRoleFactory extends Factory
{
    protected $model = JobRole::class;

    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->words(3, true));

        return [
            'slug' => Str::slug($title),
            'title' => ['en' => $title],
            'workstream' => $this->faker->randomElement(Workstream::cases()),
            'summary' => ['en' => $this->faker->paragraph()],
            'responsibilities' => ['en' => implode("\n", $this->faker->sentences(3))],
            'required_skills' => ['en' => ['SQL', 'Excel']],
            'preferred_skills' => ['en' => ['Python']],
            'city' => 'Berlin',
            'country' => 'DE',
            'work_arrangement' => WorkArrangement::Hybrid,
            'engagement_type' => EngagementType::FullTime,
            'deadline' => now(config('careers.timezone'))->addMonth()->toDateString(),
            'status' => JobStatus::Published,
            'published_at' => now()->subDay(),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => JobStatus::Draft, 'published_at' => null]);
    }

    public function closed(): static
    {
        return $this->state(['status' => JobStatus::Closed]);
    }

    /** Published, but the deadline was yesterday. */
    public function pastDeadline(): static
    {
        return $this->state(['deadline' => now(config('careers.timezone'))->subDay()->toDateString()]);
    }

    public function withSalary(int $min = 45000, ?int $max = 55000): static
    {
        return $this->state(['salary_min' => $min, 'salary_max' => $max, 'salary_currency' => 'EUR', 'salary_period' => 'year']);
    }

    /** @param  array<string, mixed>  $german */
    public function withGerman(array $german = []): static
    {
        return $this->afterMaking(function (JobRole $role) use ($german) {
            foreach (['title' => 'Datenanalyst (m/w/d)', 'summary' => 'Zusammenfassung', 'responsibilities' => "Aufgabe eins\nAufgabe zwei", 'required_skills' => ['SQL']] + $german as $attribute => $value) {
                $role->setTranslation($attribute, 'de', $value);
            }
        });
    }
}
