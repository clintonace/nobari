<?php

use App\Models\Faq;
use App\Support\AdminRole;
use App\Support\TranslationStatus;

function newFaq(array $de = ['question' => 'Frage?', 'answer' => 'Antwort.']): Faq
{
    return Faq::query()->create([
        'question' => ['en' => 'Question?', 'de' => $de['question']],
        'answer' => ['en' => 'Answer.', 'de' => $de['answer']],
    ]);
}

it('treats English as always complete', function () {
    expect(newFaq()->translationStatus('en'))->toBe(TranslationStatus::Complete);
});

it('flags German as missing until it is approved', function () {
    $faq = newFaq();

    expect($faq->translationStatus('de'))->toBe(TranslationStatus::Missing)
        ->and($faq->hasTranslationGaps())->toBeTrue();

    $faq->approveTranslation('de');

    expect($faq->fresh()->translationStatus('de'))->toBe(TranslationStatus::Complete)
        ->and($faq->fresh()->hasTranslationGaps())->toBeFalse();
});

it('flags German as missing when a required field is empty, even if approved', function () {
    $faq = newFaq(['question' => 'Frage?', 'answer' => '']);
    $faq->approveTranslation('de');

    expect($faq->fresh()->translationStatus('de'))->toBe(TranslationStatus::Missing);
});

it('flags German as outdated when the English changes after approval', function () {
    $faq = newFaq();
    $faq->approveTranslation('de');

    $faq->setTranslation('answer', 'en', 'A new answer.')->save();

    expect($faq->fresh()->translationStatus('de'))->toBe(TranslationStatus::Outdated);
});

it('does not flag German as outdated just because the record was reloaded', function () {
    $faq = newFaq();
    $faq->approveTranslation('de');

    // MySQL JSON columns reorder object keys: the fingerprint must not care.
    expect(Faq::query()->find($faq->id)->translationStatus('de'))->toBe(TranslationStatus::Complete);
});

it('records who approved the translation and when', function () {
    $this->actingAs(staffUser(AdminRole::ContentEditor));
    $faq = newFaq();

    $faq->approveTranslation('de');

    expect($faq->fresh()->translation_reviews['de'])
        ->toHaveKeys(['approved_at', 'approved_by', 'source_hash'])
        ->and($faq->fresh()->translation_reviews['de']['approved_by'])->toBe(auth()->id());
});
