{{-- "Resend the email" on the Talent Network thanks page (App\Livewire\ResendVerification). --}}
@php
    $minutes = max(1, (int) ceil($seconds / 60));
@endphp

<div class="space-y-4">
    @if (! $available)
        <p class="text-muted">{{ __('talent.thanks.missing') }}</p>
    @else
        <p class="text-muted">{{ __('talent.thanks.missing_resend') }}</p>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
            <x-button
                variant="ghost"
                wire:click="resend"
                wire:loading.attr="disabled"
                wire:target="resend"
            >{{ __('talent.thanks.resend') }}</x-button>

            <p class="text-sm text-fg" role="status" aria-live="polite">
                @if ($status === 'sent')
                    {{ __('talent.thanks.resend_sent') }}
                @elseif ($status === 'wait')
                    {{ trans_choice('talent.thanks.resend_wait', $seconds, ['seconds' => $seconds]) }}
                @elseif ($status === 'limit')
                    {{ trans_choice('talent.thanks.resend_limit', $minutes, ['minutes' => $minutes]) }}
                @endif
            </p>
        </div>
    @endif
</div>
