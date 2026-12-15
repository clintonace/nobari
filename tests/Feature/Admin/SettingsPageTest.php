<?php

use App\Filament\Pages\ManageSettings;
use App\Listeners\LogSettingsChanges;
use App\Settings\SiteSettings;
use App\Support\AdminRole;
use App\Support\ContactTopic;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('opens Settings for a super_admin', function () {
    $this->actingAs(staffUser(AdminRole::SuperAdmin))
        ->get('/admin/settings')
        ->assertOk()
        ->assertSee(__('admin.settings.title'));
});

it('does not open Settings for a content_editor', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor))
        ->get('/admin/settings')
        ->assertForbidden();
});

it('does not open Settings for a recruiter', function () {
    $this->actingAs(staffUser(AdminRole::Recruiter))
        ->get('/admin/settings')
        ->assertForbidden();
});

it('hides Settings from the menu of other roles', function (AdminRole $role) {
    $this->actingAs(staffUser($role))
        ->get('/admin')
        ->assertOk()
        ->assertDontSee('/admin/settings', false);
})->with([AdminRole::ContentEditor, AdminRole::Recruiter]);

it('shows Settings in the super_admin menu', function () {
    $this->actingAs(staffUser(AdminRole::SuperAdmin))
        ->get('/admin')
        ->assertSee('/admin/settings', false);
});

it('saves the settings', function () {
    $this->actingAs(staffUser(AdminRole::SuperAdmin));

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'contact_email' => 'hello@nobari.example',
            'phone' => '+49 30 1234567',
            'whatsapp_number' => '+4915112345678',
            'address' => "Musterstraße 1\n10115 Berlin",
            'social_links' => [
                ['network' => 'linkedin', 'url' => 'https://www.linkedin.com/company/nobari'],
            ],
            'routing_emails.opportunities' => 'jobs@nobari.example',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(SiteSettings::class)->refresh();

    expect($settings->contact_email)->toBe('hello@nobari.example')
        ->and($settings->whatsappUrl())->toBe('https://wa.me/4915112345678')
        ->and($settings->phoneHref())->toBe('tel:+49301234567')
        ->and($settings->social_links)->toHaveCount(1)
        ->and($settings->routingEmailFor(ContactTopic::Opportunities))->toBe('jobs@nobari.example')
        // An empty topic falls back to the contact email.
        ->and($settings->routingEmailFor(ContactTopic::General))->toBe('hello@nobari.example');
});

it('validates the settings', function (array $data, array $errors) {
    $this->actingAs(staffUser(AdminRole::SuperAdmin));

    Livewire::test(ManageSettings::class)
        ->fillForm($data)
        ->call('save')
        ->assertHasFormErrors($errors);
})->with([
    'missing contact email' => [['contact_email' => ''], ['contact_email' => 'required']],
    'invalid contact email' => [['contact_email' => 'not-an-email'], ['contact_email' => 'email']],
    'WhatsApp without country code' => [['whatsapp_number' => '015112345678'], ['whatsapp_number' => 'regex']],
    'invalid routing email' => [['routing_emails.general' => 'nope'], ['routing_emails.general' => 'email']],
    'social link without URL' => [['social_links' => [['network' => 'linkedin', 'url' => '']]], ['social_links.0.url' => 'required']],
]);

it('logs settings changes with old and new values and who made them', function () {
    $admin = staffUser(AdminRole::SuperAdmin);
    $this->actingAs($admin);

    Livewire::test(ManageSettings::class)
        ->fillForm(['contact_email' => 'new@nobari.example'])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::inLog(LogSettingsChanges::LOG)->sole();

    expect($activity->causer->is($admin))->toBeTrue()
        ->and($activity->event)->toBe('updated')
        ->and($activity->properties['old'])->toBe(['contact_email' => 'info@nobari.local'])
        ->and($activity->properties['attributes'])->toBe(['contact_email' => 'new@nobari.example']);
});

it('does not log a save without changes', function () {
    $this->actingAs(staffUser(AdminRole::SuperAdmin));

    Livewire::test(ManageSettings::class)->call('save')->assertHasNoFormErrors();

    expect(Activity::inLog(LogSettingsChanges::LOG)->count())->toBe(0);
});
