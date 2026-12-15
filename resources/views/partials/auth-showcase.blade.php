{{--
    The panel beside the talent sign-in forms (Phase 11 addition), shown when
    no photo is chosen in Admin → Settings → "Sign-in page photos" (with a
    photo, partials/auth-visual is shown instead).

    Large screens: the left half, with the way back to the website, a short
    line, what the account is for, and the network drawing drawing itself in.
    Phones: a compact band above the card (back link, label and line).
    Styles: .auth-showcase in resources/css/pages.css.

    @include('partials.auth-showcase')
--}}
@php
    $points = [
        'profile' => 'file-text',
        'applications' => 'briefcase',
        'alerts' => 'bell',
    ];
@endphp

<aside class="auth-showcase" aria-labelledby="auth-showcase-title">
    <a href="{{ route('home') }}" class="auth-showcase-back group">
        <x-line-icon name="arrow-left" class="size-4 transition-transform duration-200 group-hover:-translate-x-1" />
        {{ __('account.showcase.back') }}
    </a>

    <div class="auth-showcase-body">
        <p class="page-hero-in label-mono flex items-center gap-3 text-accent">
            <span class="page-hero-rule" aria-hidden="true"></span>
            <span>{{ __('account.showcase.label') }}</span>
        </p>
        <p id="auth-showcase-title" class="auth-showcase-title page-hero-in" style="--d: 120ms">{{ __('ui.people.tagline') }}</p>

        <ul class="auth-showcase-points" role="list">
            @foreach ($points as $key => $icon)
                <li class="page-hero-in" style="--d: {{ 300 + $loop->index * 120 }}ms">
                    <span class="cta-route-icon" aria-hidden="true"><x-line-icon :name="$icon" class="size-[1.125rem]" /></span>
                    <span>{{ __("account.showcase.points.{$key}") }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <x-network-art class="auth-showcase-art" />

    <p class="auth-showcase-foot label-mono" aria-hidden="true">
        {{ __('ui.people.chips.network') }} <span class="text-accent">·</span> {{ __('ui.people.chips.bridge') }}
    </p>
</aside>
