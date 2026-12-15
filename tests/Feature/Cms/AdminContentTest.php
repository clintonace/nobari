<?php

use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Filament\Resources\MediaAssets\MediaAssetResource;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Faq;
use App\Models\Page;
use App\Support\AdminRole;
use App\Support\TranslationStatus;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

function aboutPage(): Page
{
    return Page::query()->where('key', 'about')->firstOrFail();
}

describe('access', function () {
    it('lets content editors and super admins manage content', function (AdminRole $role) {
        $this->actingAs(staffUser($role));

        $this->get(PageResource::getUrl('index'))->assertOk();
        $this->get(PageResource::getUrl('edit', ['record' => aboutPage()]))->assertOk();
        $this->get(FaqResource::getUrl('index'))->assertOk();
        $this->get(FaqResource::getUrl('create'))->assertOk();
        $this->get(MediaAssetResource::getUrl('index'))->assertOk();
        $this->get(MediaAssetResource::getUrl('create'))->assertOk();
    })->with([AdminRole::ContentEditor, AdminRole::SuperAdmin]);

    it('keeps recruiters out of the CMS', function () {
        $this->actingAs(staffUser(AdminRole::Recruiter));

        $this->get(PageResource::getUrl('index'))->assertForbidden();
        $this->get(PageResource::getUrl('edit', ['record' => aboutPage()]))->assertForbidden();
        $this->get(FaqResource::getUrl('index'))->assertForbidden();
        $this->get(MediaAssetResource::getUrl('index'))->assertForbidden();
    });

    it('sends guests to the login page', function () {
        $this->get(PageResource::getUrl('index'))->assertRedirect('/admin/login');
    });

    it('does not let anyone create or delete pages: they are tied to fixed routes', function () {
        $this->actingAs(staffUser(AdminRole::SuperAdmin));

        expect(PageResource::canCreate())->toBeFalse()
            ->and(PageResource::canDelete(aboutPage()))->toBeFalse()
            ->and(PageResource::hasPage('create'))->toBeFalse();
    });
});

describe('pages', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::ContentEditor)));

    it('lists every page with its translation flag', function () {
        Livewire::test(ListPages::class)
            ->assertCanSeeTableRecords(Page::all())
            ->assertSee('DE · '.TranslationStatus::Missing->label());
    });

    it('edits a page in English and German tabs', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->assertSee('English')
            ->assertSee('Deutsch')
            ->fillForm([
                'title.en' => 'About us',
                'title.de' => 'Über uns',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(aboutPage()->getTranslation('title', 'en'))->toBe('About us')
            ->and(aboutPage()->getTranslation('title', 'de'))->toBe('Über uns');
    });

    it('requires the English title and SEO fields', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->fillForm(['title.en' => '', 'meta_title.en' => '', 'meta_description.en' => ''])
            ->call('save')
            ->assertHasFormErrors(['title.en' => 'required', 'meta_title.en' => 'required', 'meta_description.en' => 'required']);
    });

    it('limits the meta title so the full browser title stays within 60 characters', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->fillForm(['meta_title.en' => str_repeat('a', 39), 'meta_description.en' => str_repeat('b', 156)])
            ->call('save')
            ->assertHasFormErrors(['meta_title.en' => 'max', 'meta_description.en' => 'max']);
    });

    it('marks German complete once approved, and outdated when the English changes', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->assertSchemaStateSet(['translation_approved.de' => false])
            ->fillForm(['title.de' => 'Über NOBARI', 'translation_approved.de' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(aboutPage()->translationStatus('de'))->toBe(TranslationStatus::Complete);

        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->assertSchemaStateSet(['translation_approved.de' => true])
            ->fillForm(['title.en' => 'About NOBARI Pro Services'])
            ->call('save')
            ->assertHasNoFormErrors()
            // The toggle switches off, so saving again cannot approve the old German by accident.
            ->assertSchemaStateSet(['translation_approved.de' => false]);

        expect(aboutPage()->translationStatus('de'))->toBe(TranslationStatus::Outdated);
    });

    it('withdraws the approval when the toggle is turned off', function () {
        aboutPage()->approveTranslation('de');

        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->fillForm(['translation_approved.de' => false])
            ->call('save');

        expect(aboutPage()->translationStatus('de'))->toBe(TranslationStatus::Missing);
    });

    it('logs content changes with the editor as causer', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->fillForm(['title.en' => 'About us'])
            ->call('save');

        $activity = Activity::query()->where('log_name', 'content')->latest('id')->first();

        expect($activity->subject_id)->toBe(aboutPage()->id)
            ->and($activity->causer_id)->toBe(auth()->id());
    });

    it('offers a preview link for each language', function () {
        Livewire::test(EditPage::class, ['record' => aboutPage()->getRouteKey()])
            ->assertActionHasUrl('preview_en', url('/en/about'))
            ->assertActionHasUrl('preview_de', url('/de/ueber-uns'));
    });
});

describe('FAQs', function () {
    beforeEach(fn () => $this->actingAs(staffUser(AdminRole::ContentEditor)));

    it('creates an FAQ at the end of the list', function () {
        Livewire::test(CreateFaq::class)
            ->fillForm([
                'question.en' => 'Can I update my profile later?',
                'answer.en' => 'Yes. Email us and we will update it.',
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $faq = Faq::query()->latest('id')->first();

        expect($faq->getTranslation('question', 'en'))->toBe('Can I update my profile later?')
            ->and($faq->sort_order)->toBe(Faq::query()->max('sort_order'))
            ->and($faq->translationStatus('de'))->toBe(TranslationStatus::Missing);
    });

    it('approves the German version when ticked on create', function () {
        Livewire::test(CreateFaq::class)
            ->fillForm([
                'question.en' => 'Question?',
                'answer.en' => 'Answer.',
                'question.de' => 'Frage?',
                'answer.de' => 'Antwort.',
                'translation_approved.de' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Faq::query()->latest('id')->first()->translationStatus('de'))->toBe(TranslationStatus::Complete);
    });

    it('requires the English question and answer', function () {
        Livewire::test(CreateFaq::class)
            ->fillForm(['question.en' => '', 'answer.en' => ''])
            ->call('create')
            ->assertHasFormErrors(['question.en' => 'required', 'answer.en' => 'required']);
    });

    it('reorders FAQs by drag and drop', function () {
        $ids = Faq::query()->orderBy('sort_order')->pluck('id')->all();
        $reversed = array_map('strval', array_reverse($ids));

        Livewire::test(ListFaqs::class)->call('reorderTable', $reversed);

        expect(Faq::query()->orderBy('sort_order')->pluck('id')->all())->toBe(array_reverse($ids));
    });

    it('edits and unpublishes an FAQ', function () {
        $faq = Faq::query()->first();

        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->fillForm(['is_published' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($faq->fresh()->is_published)->toBeFalse();
    });
});
