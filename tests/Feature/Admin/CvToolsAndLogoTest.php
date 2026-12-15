<?php

use App\Filament\Pages\ManageSettings;
use App\Livewire\TalentRegistration;
use App\Mail\CandidateVerificationMail;
use App\Models\Candidate;
use App\Rules\SafeLogo;
use App\Settings\SiteSettings;
use App\Support\AdminRole;
use App\Support\Talent\RegistrationOutcome;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
| Phase 11 additions to Admin → Settings: switching the CV tools of the
| Talent Network form off, and the company logo shown all over the site.
| Also: the section labels no longer show numbers ("02 — What we do").
*/

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Storage::fake('public');
    Storage::fake('cvs');
    Storage::fake('cv_uploads');
});

function siteSettings(array $values): SiteSettings
{
    $settings = app(SiteSettings::class);
    $settings->fill($values)->save();

    return $settings;
}

const SAFE_SVG = '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 10"><defs><linearGradient id="g"><stop offset="0" stop-color="#0e7c66"/></linearGradient></defs><rect width="40" height="10" fill="url(#g)"/></svg>';

describe('the CV tool switches', function () {
    it('are on by default and saved by a super_admin', function () {
        $settings = app(SiteSettings::class);

        expect($settings->cv_ai_enabled)->toBeTrue()
            ->and($settings->cv_scanner_enabled)->toBeTrue();

        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        Livewire::test(ManageSettings::class)
            ->assertSee(__('admin.settings.fields.cv_ai_enabled'))
            ->assertSee(__('admin.settings.fields.cv_scanner_enabled'))
            ->fillForm(['cv_ai_enabled' => false, 'cv_scanner_enabled' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings->refresh();

        expect($settings->cv_ai_enabled)->toBeFalse()
            ->and($settings->cv_scanner_enabled)->toBeFalse();
    });

    it('hide "Fill with AI" when it is off', function () {
        fakeScanner();
        siteSettings(['cv_ai_enabled' => false]);

        Livewire::test(TalentRegistration::class)
            ->assertDontSee('Fill with AI')
            ->assertSee('Scan my CV and copy')
            ->assertSet('fillMethod', 'scanner')
            ->set('fillMethod', 'ai')
            ->assertSet('fillMethod', 'scanner');
    });

    it('hide "Scan my CV and copy" when it is off', function () {
        fakeScanner();
        siteSettings(['cv_scanner_enabled' => false]);

        Livewire::test(TalentRegistration::class)
            ->assertSee('Fill with AI')
            ->assertDontSee('Scan my CV and copy')
            ->set('fillMethod', 'scanner')
            ->assertSet('fillMethod', 'ai');
    });

    it('leave only filling in by hand when both are off, and never read a CV', function () {
        fakeScanner();
        Queue::fake();
        siteSettings(['cv_ai_enabled' => false, 'cv_scanner_enabled' => false]);

        Livewire::test(TalentRegistration::class)
            ->assertSet('fillMethod', 'manual')
            ->assertDontSee('Fill with AI')
            ->assertDontSee('Scan my CV and copy')
            ->assertDontSeeHtml('id="talent-autofill"')
            ->set('autofillFile', pdfUpload())
            ->assertSet('cvToken', null);

        Queue::assertNothingPushed();
    });

    it('stop a CV being read with AI even when the browser asks for it', function () {
        Queue::fake();
        siteSettings(['cv_ai_enabled' => false]);

        Livewire::test(TalentRegistration::class)
            ->set('fillMethod', 'ai')
            ->set('autofillFile', pdfUpload());

        Queue::assertNothingPushed();
    });

    it('say in the admin when a tool is not set up on the server', function () {
        config(['services.cv_scanner.url' => null]);
        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        Livewire::test(ManageSettings::class)
            ->assertSee(__('admin.settings.fields.cv_tool_not_set_up'));
    });
});

describe('the logo', function () {
    it('is uploaded to the public disk by a super_admin', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        Livewire::test(ManageSettings::class)
            ->assertSee(__('admin.settings.sections.branding'))
            ->fillForm([
                'logo_path' => UploadedFile::fake()->image('logo.png', 400, 100),
                'logo_dark_path' => UploadedFile::fake()->createWithContent('logo-dark.svg', SAFE_SVG),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $settings = app(SiteSettings::class)->refresh();

        expect($settings->logo_path)->toStartWith('branding/')->toEndWith('.png')
            ->and($settings->logo_dark_path)->toStartWith('branding/')->toEndWith('.svg')
            ->and(Storage::disk('cvs')->allFiles())->toBe([]);

        Storage::disk('public')->assertExists($settings->logo_path);
        Storage::disk('public')->assertExists($settings->logo_dark_path);
    });

    it('refuses unsafe or wrong files', function (UploadedFile $file) {
        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        Livewire::test(ManageSettings::class)
            ->fillForm(['logo_path' => $file])
            ->call('save')
            ->assertHasFormErrors(['logo_path']);

        expect(app(SiteSettings::class)->refresh()->logo_path)->toBeNull();
    })->with([
        'SVG with a script' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        'SVG with an event handler' => fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'),
        'a PDF' => fn () => pdfUpload('logo.pdf'),
        'too large' => fn () => UploadedFile::fake()->image('logo.png')->size(2048),
    ]);

    it('deletes the old file when it is replaced', function () {
        Storage::disk('public')->put('branding/old.png', 'old');
        siteSettings(['logo_path' => 'branding/old.png']);
        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        // As in the browser: the old file is taken out, the new one dropped in.
        Livewire::test(ManageSettings::class)
            ->fillForm(['logo_path' => [UploadedFile::fake()->image('new.png', 400, 100)]])
            ->call('save')
            ->assertHasNoFormErrors();

        $path = app(SiteSettings::class)->refresh()->logo_path;

        expect($path)->toStartWith('branding/')->not->toBe('branding/old.png');
        Storage::disk('public')->assertMissing('branding/old.png');
        Storage::disk('public')->assertExists($path);
    });

    it('deletes the file when the logo is removed', function () {
        Storage::disk('public')->put('branding/old.png', 'old');
        siteSettings(['logo_path' => 'branding/old.png']);
        $this->actingAs(staffUser(AdminRole::SuperAdmin), 'web');

        Livewire::test(ManageSettings::class)
            ->fillForm(['logo_path' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(app(SiteSettings::class)->refresh()->logo_path)->toBeNull();
        Storage::disk('public')->assertMissing('branding/old.png');
    });

    it('shows the name as text while there is no logo', function () {
        $this->useLocale('en')
            ->get(localizedPath('join', 'en'))
            ->assertOk()
            ->assertSee(__('ui.brand.descriptor'))
            ->assertDontSee('/storage/branding/', false);
    });

    it('shows the logo in the website header and footer, light and dark', function () {
        siteSettings(['logo_path' => 'branding/logo.png', 'logo_dark_path' => 'branding/logo-dark.png']);

        $html = $this->useLocale('en')->get(localizedPath('join', 'en'))->assertOk()->getContent();

        expect(substr_count($html, '/storage/branding/logo.png'))->toBe(2)
            ->and(substr_count($html, '/storage/branding/logo-dark.png'))->toBe(2)
            ->and($html)->not->toContain('>'.__('ui.brand.descriptor').'<');
    });

    it('shows the logo on the candidate dashboard and its login page', function () {
        siteSettings(['logo_path' => 'branding/logo.png']);

        $this->useLocale('en')->get(accountUrl('account_login'))->assertOk()->assertSee('/storage/branding/logo.png', false);

        $this->actingAs(accountCandidate(), 'candidate')
            ->get(accountUrl('account'))
            ->assertOk()
            ->assertSee('/storage/branding/logo.png', false);
    });

    it('shows the logo in the admin', function () {
        siteSettings(['logo_path' => 'branding/logo.png', 'logo_dark_path' => 'branding/logo-dark.png']);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('/storage/branding/logo.png', false)
            ->assertSee('/storage/branding/logo-dark.png', false);
    });

    it('shows a PNG logo in emails, else the name as text', function () {
        $candidate = Candidate::factory()->create();
        $mail = new CandidateVerificationMail($candidate, RegistrationOutcome::Created);

        expect($mail->render())->not->toContain('/storage/branding/');

        siteSettings(['logo_path' => 'branding/logo.svg']);
        expect($mail->render())->not->toContain('/storage/branding/');

        siteSettings(['logo_path' => 'branding/logo.png']);
        expect($mail->render())->toContain('/storage/branding/logo.png');
    });

    it('ignores a saved path outside the logo folder', function () {
        siteSettings(['logo_path' => '../private/cvs/secret.pdf']);

        expect(app(SiteSettings::class)->logoUrl())->toBeNull();
    });

    it('accepts a plain SVG and PNG but not active content', function () {
        expect(SafeLogo::isSafeSvg(SAFE_SVG))->toBeTrue()
            ->and(SafeLogo::isSafeSvg('<svg><a href="https://example.com">x</a></svg>'))->toBeFalse()
            ->and(SafeLogo::isSafeSvg('<svg><a href="javascript:alert(1)">x</a></svg>'))->toBeFalse()
            ->and(SafeLogo::isSafeSvg('<!DOCTYPE svg [<!ENTITY x "y">]><svg/>'))->toBeFalse()
            ->and(SafeLogo::isSafeSvg('<svg><foreignObject><div/></foreignObject></svg>'))->toBeFalse()
            ->and(SafeLogo::isSafeSvg('<html><svg/></html>'))->toBeFalse();
    });
});

describe('section labels', function () {
    it('show the text without a number', function () {
        $html = Blade::render('<x-section-label number="02">What we do</x-section-label>');

        expect($html)->toContain('What we do')
            ->not->toContain('02')
            ->not->toContain('&mdash;');
    });

    it('are shown without numbers on the website', function () {
        $html = $this->useLocale('en')->get(localizedPath('careers', 'en'))->assertOk()->getContent();

        expect($html)->not->toMatch('/\b0[1-9]\s*(&mdash;|—)/u');
    });
});
