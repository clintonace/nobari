{{--
    After "Delete my account" (Phase 11): the account and everything in it are gone. noindex.
--}}
<x-layouts.account-simple :title="__('account.deleted.title')">
    <div class="flex gap-4" role="status">
        <x-line-icon name="check" class="mt-0.5 size-6 shrink-0 text-accent" />
        <p class="text-sm leading-relaxed text-fg">{{ __('account.deleted.text') }}</p>
    </div>

    <x-button :href="route('home')" class="mt-8 w-full">{{ __('talent.thanks.home') }}</x-button>
</x-layouts.account-simple>
