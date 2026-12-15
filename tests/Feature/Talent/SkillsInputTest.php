<?php

use App\Livewire\TalentRegistration;
use App\Models\Skill;
use Livewire\Livewire;

it('adds a skill with the usual spelling of an approved skill', function () {
    Skill::factory()->approved()->create(['name' => 'Power BI']);

    Livewire::test(TalentRegistration::class)
        ->set('skillQuery', '  power   bi ')
        ->call('addSkill')
        ->assertSet('skills', ['Power BI'])
        ->assertSet('skillQuery', '');
});

it('keeps a skill the candidate types in', function () {
    Livewire::test(TalentRegistration::class)
        ->call('addSkill', 'Kubernetes')
        ->assertSet('skills', ['Kubernetes']);
});

it('does not add the same skill twice', function () {
    Livewire::test(TalentRegistration::class)
        ->call('addSkill', 'SQL')
        ->call('addSkill', 'sql')
        ->call('addSkill', ' ')
        ->assertSet('skills', ['SQL']);
});

it('keeps C, C++ and C# apart', function () {
    Livewire::test(TalentRegistration::class)
        ->call('addSkill', 'C')
        ->call('addSkill', 'C++')
        ->call('addSkill', 'C#')
        ->assertSet('skills', ['C', 'C++', 'C#']);
});

it('limits the number of skills', function () {
    config(['talent.skills.max' => 2]);

    Livewire::test(TalentRegistration::class)
        ->call('addSkill', 'SQL')
        ->call('addSkill', 'Python')
        ->call('addSkill', 'Excel')
        ->assertSet('skills', ['SQL', 'Python'])
        ->assertHasErrors('skills');
});

it('removes a skill', function () {
    Livewire::test(TalentRegistration::class)
        ->set('skills', ['SQL', 'Python', 'Excel'])
        ->call('removeSkill', 1)
        ->assertSet('skills', ['SQL', 'Excel']);
});

it('suggests approved skills only, best matches first', function () {
    Skill::factory()->approved()->create(['name' => 'Python']);
    Skill::factory()->approved()->create(['name' => 'MicroPython']);
    Skill::factory()->create(['name' => 'Pythonista']);
    Skill::factory()->approved()->create(['name' => 'SQL']);

    $component = Livewire::test(TalentRegistration::class)->set('skillQuery', 'pyth');

    expect($component->instance()->skillSuggestions)->toBe(['Python', 'MicroPython']);
});

it('leaves out skills already chosen', function () {
    Skill::factory()->approved()->create(['name' => 'Python']);
    Skill::factory()->approved()->create(['name' => 'PyTorch']);

    $component = Livewire::test(TalentRegistration::class)
        ->set('skills', ['Python'])
        ->set('skillQuery', 'py');

    expect($component->instance()->skillSuggestions)->toBe(['PyTorch']);
});
