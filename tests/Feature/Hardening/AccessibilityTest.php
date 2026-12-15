<?php

use App\Livewire\TalentRegistration;
use App\Models\JobRole;
use Livewire\Livewire;

/*
| Accessibility fixes from the Phase 10 pass. The pass itself (Lighthouse,
| axe in both themes, keyboard focus) ran in a browser; these keep the fixes.
*/

it('asks the form to focus the first field with an error when a step fails', function () {
    Livewire::test(TalentRegistration::class)
        ->set('fillMethod', 'manual')
        ->call('next')
        ->assertHasErrors(['name', 'email'])
        ->assertDispatched('talent-invalid')
        ->assertSet('step', 1);
});

it('does not when the step is complete', function () {
    Livewire::test(TalentRegistration::class)
        ->set(talentAnswers(1))
        ->call('next')
        ->assertHasNoErrors()
        ->assertNotDispatched('talent-invalid')
        ->assertSet('step', 2);
});

it('links every field error to its field and marks the field invalid', function () {
    $html = Livewire::test(TalentRegistration::class)->set('fillMethod', 'manual')->call('next')->html();

    foreach (['name', 'email', 'city'] as $field) {
        expect($html)->toContain('id="talent-'.$field.'-error"')
            ->and($html)->toMatch('#id="talent-'.$field.'"[^>]*aria-invalid="true"[^>]*aria-describedby="talent-'.$field.'-error"#');
    }
});

it('names each landmark once on the contact page (the footer contact column is not a region)', function () {
    $html = $this->useLocale('en')->get('/en/contact')->assertOk()->getContent();

    expect($html)->not->toContain('<section class="lg:col-span-3" aria-labelledby="footer-contact">')
        ->and($html)->toContain('role="group" aria-labelledby="footer-contact"');
});

it('shows a keyboard focus ring around a role card', function () {
    JobRole::factory()->create(['slug' => 'data-analyst']);

    $this->useLocale('en')->get('/en/careers')
        ->assertOk()
        ->assertSee('has-[a:focus-visible]:outline-2', false)
        ->assertSee('has-[a:focus-visible]:outline-accent', false);
});
