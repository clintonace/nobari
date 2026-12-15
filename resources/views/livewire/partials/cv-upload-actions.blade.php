{{--
    "Use another CV" and "Remove CV" under the CV uploaded at the top of step 1
    (talent-registration.blade.php). $cvAccept: the file types the picker offers.
--}}
<div class="mt-2 flex flex-wrap gap-x-6">
    <label class="relative inline-flex min-h-11 cursor-pointer items-center text-sm font-semibold text-accent hover:underline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-accent">
        <input type="file" wire:model="autofillFile" accept="{{ $cvAccept }}" class="absolute inset-0 size-full cursor-pointer opacity-0">
        {{ __('talent.autofill.replace') }}
    </label>
    <button type="button" wire:click="removeAutofillCv" class="min-h-11 text-sm font-semibold text-muted hover:text-fg hover:underline focus-visible:outline-2 focus-visible:outline-accent">
        {{ __('talent.autofill.remove') }}
    </button>
</div>
