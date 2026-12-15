<?php

use App\Livewire\RoleListing;
use App\Models\JobRole;
use App\Support\Careers\EngagementType;
use App\Support\Careers\WorkArrangement;
use App\Support\Careers\Workstream;
use Livewire\Livewire;

function listedRole(array $attributes = []): JobRole
{
    return JobRole::factory()->create($attributes);
}

describe('the careers page', function () {
    it('opens in both languages with one H1 and the filter bar', function (string $locale) {
        $html = $this->useLocale($locale)->get(localizedPath('careers', $locale))
            ->assertOk()
            ->assertSee('role="search"', false)
            ->assertSee('wire:model.live="workstream"', false)
            ->getContent();

        expect(substr_count($html, '<h1'))->toBe(1);
    })->with('locales');

    it('lists only published roles that are live and before their deadline', function () {
        listedRole(['title' => ['en' => 'Open Analyst Role']]);
        JobRole::factory()->draft()->create(['title' => ['en' => 'Draft Role']]);
        JobRole::factory()->closed()->create(['title' => ['en' => 'Closed Role']]);
        JobRole::factory()->pastDeadline()->create(['title' => ['en' => 'Expired Role']]);
        listedRole(['title' => ['en' => 'Scheduled Role'], 'published_at' => now()->addDay()]);

        $this->useLocale('en')->get('/en/careers')
            ->assertOk()
            ->assertSee('Open Analyst Role')
            ->assertSee('1 open role')
            ->assertDontSee('Draft Role')
            ->assertDontSee('Closed Role')
            ->assertDontSee('Expired Role')
            ->assertDontSee('Scheduled Role');
    });

    it('keeps a role listed until the end of its deadline day', function () {
        listedRole(['title' => ['en' => 'Last Day Role'], 'deadline' => JobRole::today()]);

        $this->useLocale('en')->get('/en/careers')->assertSee('Last Day Role');
    });

    it('links each card to the role page in the page language', function () {
        listedRole(['slug' => 'data-analyst']);

        $this->useLocale('en')->get('/en/careers')->assertSee('/en/careers/data-analyst', false);
        $this->useLocale('de')->get('/de/karriere')->assertSee('/de/karriere/data-analyst', false);
    });

    it('shows the German title, and English when German is missing', function () {
        JobRole::factory()->withGerman(['title' => 'Datenanalyst (m/w/d)'])->create(['title' => ['en' => 'Data Analyst']]);
        listedRole(['title' => ['en' => 'English Only Role']]);

        $this->useLocale('de')->get('/de/karriere')
            ->assertSee('Datenanalyst (m/w/d)')
            ->assertSee('English Only Role');
    });

    it('points to the Talent Network when no roles are open', function () {
        $this->useLocale('en')->get('/en/careers')
            ->assertOk()
            ->assertSee('No open roles right now')
            ->assertSee('Join the Talent Network')
            ->assertSee('href="'.url('/en/talent-network').'"', false);
    });
});

describe('filters', function () {
    beforeEach(function () {
        $this->useLocale('en');

        listedRole([
            'title' => ['en' => 'Remote AI Engineer'],
            'workstream' => Workstream::ArtificialIntelligence,
            'work_arrangement' => WorkArrangement::Remote,
            'engagement_type' => EngagementType::Contract,
            'country' => 'GB',
            'required_skills' => ['en' => ['PyTorch']],
        ]);
        listedRole([
            'title' => ['en' => 'Berlin Data Analyst'],
            'workstream' => Workstream::DataAnalysis,
            'work_arrangement' => WorkArrangement::Hybrid,
            'engagement_type' => EngagementType::FullTime,
            'country' => 'DE',
            'summary' => ['en' => 'Build dashboards for clients.'],
        ]);
    });

    it('filters by workstream, work arrangement, location and engagement type', function (string $filter, string $value) {
        Livewire::test(RoleListing::class)
            ->assertSee('Remote AI Engineer')
            ->assertSee('Berlin Data Analyst')
            ->set($filter, $value)
            ->assertSee('Remote AI Engineer')
            ->assertDontSee('Berlin Data Analyst')
            ->assertSee('1 open role');
    })->with([
        'workstream' => ['workstream', 'ai'],
        'arrangement' => ['arrangement', 'remote'],
        'location' => ['location', 'GB'],
        'type' => ['type', 'contract'],
    ]);

    it('searches titles, summaries and skills without caring about case', function (string $term, string $found, string $hidden) {
        Livewire::test(RoleListing::class)
            ->set('q', $term)
            ->assertSee($found)
            ->assertDontSee($hidden);
    })->with([
        'title' => ['berlin', 'Berlin Data Analyst', 'Remote AI Engineer'],
        'summary' => ['DASHBOARDS', 'Berlin Data Analyst', 'Remote AI Engineer'],
        'skill' => ['pytorch', 'Remote AI Engineer', 'Berlin Data Analyst'],
    ]);

    it('treats % and _ in the search as plain text', function () {
        Livewire::test(RoleListing::class)
            ->set('q', '%')
            ->assertDontSee('Remote AI Engineer')
            ->assertDontSee('Berlin Data Analyst');
    });

    it('combines filters', function () {
        Livewire::test(RoleListing::class)
            ->set('workstream', 'ai')
            ->set('location', 'DE')
            ->assertDontSee('Remote AI Engineer')
            ->assertDontSee('Berlin Data Analyst')
            ->assertSee('No roles match these filters')
            ->assertSee('Join the Talent Network');
    });

    it('ignores unknown filter values instead of failing', function () {
        Livewire::test(RoleListing::class)
            ->set('workstream', 'astrology')
            ->set('location', 'not-a-country')
            ->assertSee('Remote AI Engineer')
            ->assertSee('Berlin Data Analyst');
    });

    it('only offers locations that have open roles', function () {
        Livewire::test(RoleListing::class)
            ->assertSee('<option value="GB"', false)
            ->assertSee('<option value="DE"', false)
            ->assertDontSee('<option value="FR"', false);
    });

    it('clears every filter at once', function () {
        Livewire::test(RoleListing::class)
            ->set('workstream', 'ai')
            ->set('q', 'engineer')
            ->call('clearFilters')
            ->assertSet('workstream', '')
            ->assertSet('q', '')
            ->assertSee('Berlin Data Analyst');
    });

    it('keeps the filters in the URL query string', function () {
        Livewire::withQueryParams(['workstream' => 'data_analysis', 'q' => 'berlin'])
            ->test(RoleListing::class)
            ->assertSet('workstream', 'data_analysis')
            ->assertSet('q', 'berlin')
            ->assertSee('Berlin Data Analyst')
            ->assertDontSee('Remote AI Engineer');
    });

    it('reopens a shared filtered URL with the same filters, also without JavaScript', function () {
        $this->get('/en/careers?arrangement=remote&type=contract')
            ->assertOk()
            ->assertSee('Remote AI Engineer')
            ->assertDontSee('Berlin Data Analyst')
            ->assertSee('<option value="remote" selected', false)
            ->assertSee('<option value="contract" selected', false)
            ->assertSee('Clear filters');
    });

    it('keeps the page language in Livewire updates', function () {
        $this->useLocale('de');

        Livewire::test(RoleListing::class)
            ->assertSet('locale', 'de')
            ->set('workstream', 'ai')
            ->assertSee('Künstliche Intelligenz')
            ->assertSee('/de/karriere/', false);
    });
});
