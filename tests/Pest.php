<?php

use App\Livewire\TalentRegistration;
use App\Models\Application;
use App\Models\Candidate;
use App\Models\JobRole;
use App\Models\User;
use App\Services\Security\ClamAv;
use App\Services\Security\VirusScanUnavailable;
use App\Support\Account\AccountUrls;
use App\Support\AdminRole;
use App\Support\Navigation;
use App\Support\Talent\ApplicationStatus;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests run on Tests\TestCase against the nobari_testing MySQL
| database (phpunit.xml). RefreshDatabase migrates it once per run and wraps
| every test in a transaction that is rolled back. Unit tests run on plain
| PHPUnit and do not boot Laravel.
|
*/

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

// Full-text search (Phase 8): MySQL FULLTEXT indexes only see committed rows,
// so these tests commit and empty the tables afterwards instead of rolling back.
pest()->extend(TestCase::class)->use(DatabaseTruncation::class)->in('Search');

// Public pages come from the CMS (Phase 3): give those tests the seeded content.
pest()->beforeEach(fn () => $this->seed(ContentSeeder::class))->in('Feature/Public', 'Feature/Cms', 'Feature/Careers', 'Feature/Talent', 'Feature/Hardening', 'Feature/Account');

// Livewire removes temporary uploads older than a day on every upload by
// listing the whole folder. Tests never leave old uploads, and on the
// Docker Desktop shared folder that listing can fail at random when the fake
// disk was just emptied (UnableToListContents 'livewire-tmp'). The site keeps it.
pest()->beforeEach(fn () => config(['livewire.temporary_file_upload.cleanup' => false]))->in('Feature');

/*
|--------------------------------------------------------------------------
| Datasets
|--------------------------------------------------------------------------
*/

dataset('locales', ['en', 'de']);

dataset('pages', fn () => Navigation::allPages());

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/**
 * Path of a public page in a language, built from lang/{locale}/routes.php:
 * localizedPath('careers', 'de') === '/de/karriere'.
 */
function localizedPath(string $page, string $locale): string
{
    return $page === 'home'
        ? "/{$locale}"
        : "/{$locale}/".trans("routes.{$page}", [], $locale);
}

/**
 * A staff user with a role. Creates the three roles if needed.
 * $twoFactor: whether the user has already set up an authenticator app.
 */
function staffUser(AdminRole $role, bool $twoFactor = true): User
{
    (new RolesSeeder)->run();

    $factory = User::factory()->withRole($role);

    return ($twoFactor ? $factory->withTwoFactor() : $factory)->create();
}

/**
 * Valid answers for the Talent Network form (Phase 5), by step.
 *
 * @return array<string, mixed>
 */
function talentAnswers(int $step, array $overrides = []): array
{
    $answers = match ($step) {
        1 => [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phoneCountry' => 'DE',
            'phone' => '0151 23456789',
            'country' => 'DE',
            'city' => 'Berlin',
            'preferredLocale' => 'en',
        ],
        2 => [
            'discipline' => 'data_analysis',
            'jobTitle' => 'Data Analyst',
            'experience' => 'mid',
            'skills' => ['SQL', 'Power BI'],
            'arrangement' => 'hybrid',
            'availability' => 'one_month',
        ],
        default => [
            'cv' => pdfUpload(),
            'consentTalentPool' => true,
        ],
    };

    return array_merge($answers, $overrides);
}

/**
 * The Talent Network form filled in with valid answers for every step, ready
 * to submit. Pass the query string as $query (?role=…, utm_…).
 */
function filledTalentForm(array $overrides = [], array $query = []): Testable
{
    return Livewire::withQueryParams($query)
        ->test(TalentRegistration::class)
        ->set(array_merge(talentAnswers(1), talentAnswers(2), talentAnswers(3), $overrides))
        ->set('step', 3);
}

/*
|--------------------------------------------------------------------------
| CV autofill helpers (Phase 7)
|--------------------------------------------------------------------------
*/

/** The lines of the sample CV used by the autofill tests. */
function sampleCvLines(): array
{
    return [
        'Ada Lovelace',
        'Senior Data Analyst',
        'Berlin, Germany',
        'Phone: +49 151 2345 6789',
        'Email: ada.lovelace@example.com',
        'linkedin.com/in/ada-lovelace',
        'Portfolio: https://ada.dev',
        '',
        'Experience',
        '2018 - today: Senior Data Analyst, Analytical Engines GmbH, Berlin',
        '2014 - 2018: Data Analyst, Babbage and Co., London',
        '',
        'Skills: SQL, Power BI, Python, Excel',
        'Education: MSc Mathematics, University of London, 2014',
        'Languages: English (native), German (C1)',
    ];
}

/**
 * A real one-page PDF with $lines as text (Helvetica). With $lines empty the
 * page only has a drawn rectangle: like a scanned CV, there is no text.
 */
function cvPdf(?array $lines = null): string
{
    $lines ??= sampleCvLines();
    $content = $lines === []
        ? '0.5 g 50 400 495 380 re f'
        : "BT /F1 11 Tf 50 790 Td 15 TL\n".implode("\n", array_map(
            fn (string $line) => '('.addcslashes(mb_convert_encoding($line, 'Windows-1252', 'UTF-8'), '()\\').') Tj T*',
            $lines,
        ))."\nET";

    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Length '.strlen($content)." >>\nstream\n{$content}\nendstream",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
    }

    $xref = strlen($pdf);
    $pdf .= 'xref'."\n".'0 '.(count($objects) + 1)."\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }

    return $pdf.'trailer'."\n".'<< /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
}

/**
 * A minimal Word (.docx) file: a zip with a document part. Phase 9 made the
 * site PDF-only; this is what a candidate might still try to upload.
 */
function docxBytes(): string
{
    $path = tempnam(sys_get_temp_dir(), 'cv');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
    $zip->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>'.implode(' ', sampleCvLines()).'</w:t></w:r></w:p></w:body></w:document>');
    $zip->close();
    $bytes = (string) file_get_contents($path);
    @unlink($path);

    return $bytes;
}

/** An upload of a real (small) PDF CV. */
function pdfUpload(string $name = 'my-cv.pdf', ?string $bytes = null): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $bytes ?? cvPdf());
}

/** What qwen2.5 answers for the sample CV. */
function sampleCvReply(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ada Lovelace',
        'email' => 'ada.lovelace@example.com',
        'phone' => '+49 151 2345 6789',
        'country' => 'Germany',
        'city' => 'Berlin',
        'job_title' => 'Senior Data Analyst',
        'years_experience' => 10,
        'skills' => ['SQL', 'Power BI', 'Python', 'Excel'],
        'education' => ['MSc Mathematics, University of London, 2014'],
        'languages' => ['English (native)', 'German (C1)'],
        'linkedin_url' => 'https://www.linkedin.com/in/ada-lovelace',
        'portfolio_url' => 'https://ada.dev',
    ], $overrides);
}

/**
 * Fakes Ollama's /api/chat. $content: the model's message (an array is sent
 * as JSON, a string as it is). Every other HTTP request fails the test.
 */
function fakeOllama(array|string $content = [], int $status = 200): void
{
    Http::preventStrayRequests();
    Http::fake([
        'ollama.test/api/chat' => Http::response([
            'model' => 'qwen2.5:3b',
            'message' => ['role' => 'assistant', 'content' => is_string($content) ? $content : json_encode($content === [] ? sampleCvReply() : $content)],
            'done' => true,
        ], $status),
    ]);
}

/** Ollama cannot be reached (server off, firewall or timeout). */
function ollamaDown(): void
{
    Http::preventStrayRequests();
    Http::fake(['ollama.test/*' => Http::failedConnection('cURL error 28: Operation timed out')]);
}

/*
| CV scanner (Phase 9)
*/

/** A 1×1 PNG, standing in for a scanned page. */
function tinyPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
}

/**
 * What the CV scanner answers for the sample CV: one page, blocks in reading
 * order with their sections, and the contacts it found.
 *
 * @return array<string, mixed>
 */
function sampleScan(array $overrides = []): array
{
    $block = fn (string $id, string $text, string $kind, ?string $section, float $top) => [
        'id' => $id, 'text' => $text, 'bbox' => [0.09, $top, 0.6, $top + 0.02], 'kind' => $kind, 'section' => $section,
    ];

    return array_replace([
        'method' => 'text',
        'took_ms' => 120,
        'page_count' => 1,
        'detected' => [
            'emails' => ['ada.lovelace@example.com'],
            'phones' => ['+44 20 7946 0958'],
            'urls' => ['https://github.com/ada-demo'],
            'linkedin' => 'https://www.linkedin.com/in/ada-lovelace-demo',
        ],
        'pages' => [[
            'number' => 1,
            'width' => 595.28,
            'height' => 841.89,
            'blocks' => [
                $block('p1-b1', 'Ada Lovelace', 'heading', null, 0.07),
                $block('p1-b2', 'ada.lovelace@example.com | +44 20 7946 0958', 'text', null, 0.11),
                $block('p1-b3', 'Profile', 'heading', 'Profile', 0.16),
                $block('p1-b4', 'Data engineer with eight years of experience building reliable pipelines and reporting for finance and logistics teams.', 'text', 'Profile', 0.19),
                $block('p1-b5', 'Experience', 'heading', 'Experience', 0.26),
                $block('p1-b6', 'Senior Data Engineer, Analytical Engines Ltd', 'heading', 'Experience', 0.29),
                $block('p1-b7', "• Led a team of four engineers that moved 40 nightly jobs to Airflow.\n• Cut reporting costs by 30% with incremental dbt models.", 'list', 'Experience', 0.32),
                $block('p1-b8', 'Skills', 'heading', 'Skills', 0.4),
                $block('p1-b9', 'Python, SQL, dbt, Airflow, Power BI, Docker', 'text', 'Skills', 0.43),
            ],
            'image_png_base64' => base64_encode(tinyPng()),
        ]],
    ], $overrides);
}

/**
 * Fakes the CV scanner (POST http://scanner.test/scan) and turns it on.
 * $answer: the JSON to send back, or an HTTP status for an error answer
 * (422 with $error). Every other HTTP request not faked fails the test.
 */
function fakeScanner(array|int $answer = [], string $error = 'not_pdf'): void
{
    config(['services.cv_scanner.url' => 'http://scanner.test']);
    Http::preventStrayRequests();
    Http::fake([
        'scanner.test/scan' => is_int($answer)
            ? Http::response(['error' => $error, 'message' => 'Refused'], $answer)
            : Http::response($answer === [] ? sampleScan() : $answer),
    ]);
}

/** The CV scanner is turned on but cannot be reached (container down). */
function scannerDown(): void
{
    config(['services.cv_scanner.url' => 'http://scanner.test']);
    Http::preventStrayRequests();
    Http::fake(['scanner.test/*' => Http::failedConnection('cURL error 7: Failed to connect to cv-scanner port 8000')]);
}

/*
| Recruitment (Phase 8)
*/

/**
 * A candidate (confirmed unless $candidate says otherwise) with one
 * application in $status: for $role, or their general Talent Network one.
 */
function recruitmentApplication(ApplicationStatus $status = ApplicationStatus::Received, array $candidate = [], ?JobRole $role = null): Application
{
    $record = Candidate::factory()->verified()->create($candidate);

    $application = $role
        ? $record->applications()->create([
            'job_role_id' => $role->id,
            'role_title' => (string) $role->translated('title', 'en'),
            'status' => $status,
            'applied_at' => now(),
        ])
        : Application::generalFor($record);

    activity()->withoutLogs(fn () => $application->forceFill(['status' => $status])->save());

    return $application->refresh();
}

/*
|--------------------------------------------------------------------------
| Virus scanning helpers (Phase 10)
|--------------------------------------------------------------------------
*/

/**
 * Stand-in for ClamAV: every file is clean, or infected with $virus, or
 * ClamAV is down ($down). Returns the fake, which counts its scans.
 */
function fakeClamAv(?string $virus = null, bool $down = false): ClamAv
{
    config(['services.clamav.host' => 'clamav.test']);

    $fake = new class($virus, $down) extends ClamAv
    {
        public int $scans = 0;

        public function __construct(private ?string $virus, private bool $down) {}

        public function scan(string $path): ?string
        {
            $this->scans++;

            if ($this->down) {
                throw new VirusScanUnavailable('Cannot reach clamd at tcp://clamav.test:3310');
            }

            return $this->virus;
        }
    };

    app()->instance(ClamAv::class, $fake);

    return $fake;
}

/*
|--------------------------------------------------------------------------
| Candidate dashboard helpers (Phase 11)
|--------------------------------------------------------------------------
*/

/** The password the accountCandidate() helper sets. */
const ACCOUNT_PASSWORD = 'correct-horse-42';

/** A confirmed candidate who has set a dashboard password (ACCOUNT_PASSWORD). */
function accountCandidate(array $attributes = []): Candidate
{
    return Candidate::factory()->verified()->create($attributes + [
        'password' => ACCOUNT_PASSWORD,
        'password_set_at' => now(),
    ]);
}

/** A dashboard page's URL: accountUrl('account_cv', 'de') === http://…/de/konto/lebenslauf. */
function accountUrl(string $key, string $locale = 'en', array $parameters = []): string
{
    return AccountUrls::to($key, $parameters, $locale);
}
