<?php

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Widgets\ActivityChart;
use App\Filament\Widgets\ActivityStats;
use App\Filament\Widgets\ContentOverview;
use App\Filament\Widgets\QuickActions;
use App\Models\Faq;
use App\Models\Page;
use App\Support\AdminRole;
use App\Support\PageStatus;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Vite;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Writes an activity log entry $daysAgo days ago. */
function logActivity(string $log, string $event, int $daysAgo): void
{
    test()->travelTo(now()->subDays($daysAgo)->setTime(12, 0));
    activity($log)->event($event)->log($event);
    test()->travelBack();
}

describe('dashboard page', function () {
    it('opens for every staff role', function (AdminRole $role) {
        $this->actingAs(staffUser($role))
            ->get('/admin')
            ->assertOk();
    })->with([AdminRole::SuperAdmin, AdminRole::ContentEditor, AdminRole::Recruiter]);

    it('uses the glass theme and starts in dark mode', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin))
            ->get('/admin')
            ->assertOk()
            ->assertSee(Vite::asset('resources/css/filament/admin/theme.css'), false)
            ->assertSee("classList.toggle('dash-rail-open'", false); // the slim rail that opens on hover

        expect(Filament::getPanel('admin')->getDefaultThemeMode()->value)->toBe('dark');
    });

    it('uses the left rail as the only menu, opening it on hover', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor))
            ->get(PageResource::getUrl('index'))
            ->assertOk()
            ->assertDontSee('dash-tabs', false)
            ->assertSee('id="fi-main-sidebar"', false)
            ->assertSee("closest('.fi-main-sidebar')", false)
            ->assertSee(__('admin.pages.plural'));

        // Filament always renders the full menu; the theme clips it to the rail, so nothing jumps when it opens.
        expect(Filament::getPanel('admin')->isSidebarCollapsibleOnDesktop())->toBeFalse();
    });

    it('no longer shows the default account widget', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin))
            ->get('/admin')
            ->assertDontSee('fi-account-widget', false);
    });
});

describe('stat cards', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::SuperAdmin)));

    it('counts live pages and FAQs', function () {
        Page::query()->where('key', 'about')->update(['status' => PageStatus::Draft]);
        Faq::query()->first()->update(['is_published' => false]);

        Livewire::test(ContentOverview::class)
            ->assertSee(__('admin.dashboard.stats.live_pages'))
            ->assertSee('5 / 6')
            ->assertSee(trans_choice('admin.dashboard.stats.not_live', 1, ['count' => 1]))
            ->assertSee(trans_choice('admin.dashboard.stats.hidden_faqs', 1, ['count' => 1]));
    });

    it('counts content whose German translation needs checking', function () {
        // Seeded German is a placeholder, so nothing is approved yet.
        $expected = Page::query()->get()->filter->hasTranslationGaps()->count()
            + Faq::query()->get()->filter->hasTranslationGaps()->count();

        expect($expected)->toBeGreaterThan(0);

        Livewire::test(ContentOverview::class)
            ->assertSee(__('admin.dashboard.stats.translations'))
            ->assertSee(__('admin.dashboard.stats.translations_help'));
    });

    it('compares sign-ins with the previous week', function () {
        foreach ([1, 2, 3] as $day) {
            logActivity('auth', 'login', $day);
        }
        logActivity('auth', 'login', 9);
        logActivity('auth', 'login_failed', 2);

        Livewire::test(ContentOverview::class)
            ->assertSee(__('admin.dashboard.stats.sign_ins'))
            ->assertSee(__('admin.dashboard.stats.vs_last_week', ['change' => '+200']));
    });

    it('says "last 7 days" when there is no previous week to compare with', function () {
        logActivity('content', 'updated', 1);

        Livewire::test(ContentOverview::class)
            ->assertSee(__('admin.dashboard.stats.last_7_days'));
    });
});

describe('activity data', function () {
    it('counts entries per day, oldest first, filling empty days with zero', function () {
        Activity::query()->delete(); // drop the entries written by the content seeder

        logActivity('auth', 'login', 0);
        logActivity('auth', 'login', 0);
        logActivity('auth', 'login', 2);
        logActivity('content', 'updated', 1);

        expect(ActivityStats::daily(['auth'], 3, 'login'))->toBe([1, 0, 2])
            ->and(ActivityStats::daily(['content', 'settings'], 3))->toBe([0, 1, 0]);
    });

    it('works out the change in percent', function () {
        expect(ActivityStats::change(3, 1))->toBe(200)
            ->and(ActivityStats::change(1, 4))->toBe(-75)
            ->and(ActivityStats::change(5, 0))->toBeNull();
    });

    it('renders the activity chart', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin));

        Livewire::test(ActivityChart::class)
            ->assertOk()
            ->assertSee(__('admin.dashboard.chart.heading'));
    });
});

describe('quick actions', function () {
    it('shows every shortcut to a super admin', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin));

        Livewire::test(QuickActions::class)
            ->assertSee(__('admin.dashboard.actions.edit_home'))
            ->assertSee(__('admin.dashboard.actions.add_faq'))
            ->assertSee(__('admin.dashboard.actions.upload'))
            ->assertSee(__('admin.dashboard.actions.settings'))
            ->assertSee(PageResource::getUrl('edit', ['record' => Page::query()->where('key', 'home')->first()]), false)
            ->assertSee(FaqResource::getUrl('create'), false)
            ->assertSee(MediaAssetResource::getUrl('create'), false);
    });

    it('hides shortcuts the user may not use', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        Livewire::test(QuickActions::class)
            ->assertSee(__('admin.dashboard.actions.edit_home'))
            ->assertDontSee(__('admin.dashboard.actions.settings'));
    });

    it('shows a recruiter only the recruitment action', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));

        Livewire::test(QuickActions::class)
            ->assertSee(__('admin.dashboard.actions.add_role'))
            ->assertSee(JobRoleResource::getUrl('create'), false)
            ->assertDontSee(__('admin.dashboard.actions.add_faq'));
    });

    it('does not offer content editors the recruitment action', function () {
        $this->actingAs(staffUser(AdminRole::ContentEditor));

        Livewire::test(QuickActions::class)
            ->assertDontSee(__('admin.dashboard.actions.add_role'));
    });
});
