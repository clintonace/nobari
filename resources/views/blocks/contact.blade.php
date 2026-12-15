{{--
    Contact details from Settings, and the contact form.
    Pages with this block are never cached (they carry a CSRF token), and
    Cloudflare Turnstile is loaded only here.
--}}
@php
    $settings = app(\App\Settings\SiteSettings::class);
    $turnstile = app(\App\Services\Turnstile::class);
    $headingId = 'section-'.$position;

    $selectedTopic = old('topic', request()->query('topic'));
    if (! \App\Support\ContactTopic::tryFrom((string) $selectedTopic)) {
        $selectedTopic = null;
    }

    $fieldClasses = 'mt-2 block min-h-12 w-full rounded-md border border-line bg-surface px-4 py-3 text-fg placeholder:text-muted/70 '
        .'focus:border-accent focus:outline-2 focus:outline-offset-0 focus:outline-accent aria-[invalid=true]:border-red-600';
@endphp

<section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8" aria-labelledby="{{ $headingId }}">
    <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
        <div class="lg:col-span-5">
            {{-- Phase 11 redesign: the details as rows (icon, label, value) that stay in view beside the form. --}}
            <div class="lg:sticky lg:top-32">
                @include('blocks.partials.heading', ['data' => $data, 'number' => $number, 'id' => $headingId])

                <dl class="contact-rows mt-8">
                    <div class="contact-row">
                        <dt class="cta-route-icon"><x-line-icon name="mail" class="size-[1.125rem]" /><span class="sr-only">{{ __('ui.footer.email') }}</span></dt>
                        <dd class="min-w-0">
                            <span class="cta-route-label" aria-hidden="true">{{ __('ui.footer.email') }}</span>
                            <a href="mailto:{{ $settings->contact_email }}" class="contact-row-value">{{ $settings->contact_email }}</a>
                        </dd>
                    </div>
                    @if ($settings->phone)
                        <div class="contact-row">
                            <dt class="cta-route-icon"><x-line-icon name="phone" class="size-[1.125rem]" /><span class="sr-only">{{ __('ui.footer.phone') }}</span></dt>
                            <dd class="min-w-0">
                                <span class="cta-route-label" aria-hidden="true">{{ __('ui.footer.phone') }}</span>
                                <a href="{{ $settings->phoneHref() }}" class="contact-row-value">{{ $settings->phone }}</a>
                            </dd>
                        </div>
                    @endif
                    @if ($settings->whatsapp_number)
                        <div class="contact-row">
                            <dt class="cta-route-icon"><x-line-icon name="message" class="size-[1.125rem]" /><span class="sr-only">{{ __('ui.footer.whatsapp') }}</span></dt>
                            <dd class="min-w-0">
                                <span class="cta-route-label" aria-hidden="true">{{ __('ui.footer.whatsapp') }}</span>
                                <a href="{{ $settings->whatsappUrl() }}" class="contact-row-value" rel="noopener" target="_blank">{{ __('contact.whatsapp_link') }}</a>
                            </dd>
                        </div>
                    @endif
                    @if ($settings->address)
                        <div class="contact-row">
                            <dt class="cta-route-icon"><x-line-icon name="map-pin" class="size-[1.125rem]" /><span class="sr-only">{{ __('contact.address') }}</span></dt>
                            <dd class="min-w-0">
                                <span class="cta-route-label" aria-hidden="true">{{ __('contact.address') }}</span>
                                <span class="mt-0.5 block leading-relaxed text-fg">{!! nl2br(e($settings->address)) !!}</span>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>

        <div class="lg:col-span-7">
            <div id="contact-form" class="glass scroll-mt-28 p-6 sm:p-8">
                @if (session('contact_sent'))
                    <div class="flex gap-3 rounded-md border border-accent/40 bg-accent/10 p-4 text-fg" role="status">
                        <x-line-icon name="check" class="size-5 text-accent" />
                        <p>{{ __('contact.sent') }}</p>
                    </div>
                @else
                    <h2 class="text-xl font-semibold text-fg">{{ $data['form_heading'] ?? __('contact.form_heading') }}</h2>
                    <p class="mt-2 text-sm text-muted">{{ __('contact.required_note') }}</p>

                    @error('form')
                        <p class="mt-4 rounded-md border border-red-600/40 bg-red-600/10 p-4 text-sm text-fg" role="alert">{{ $message }}</p>
                    @enderror

                    <form method="POST" action="{{ route('contact.send') }}" class="mt-6 space-y-5" novalidate>
                        @csrf

                        {{-- Honeypot: hidden from people, filled in by bots. --}}
                        <div class="sr-only" aria-hidden="true">
                            <label for="contact-website">{{ __('contact.honeypot') }}</label>
                            <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="contact-name" class="text-sm font-semibold text-fg">{{ __('contact.fields.name') }}</label>
                                <input type="text" id="contact-name" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"
                                    class="{{ $fieldClasses }}" @error('name') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                                @error('name')<p id="contact-name-error" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="contact-email" class="text-sm font-semibold text-fg">{{ __('contact.fields.email') }}</label>
                                <input type="email" id="contact-email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email" inputmode="email"
                                    class="{{ $fieldClasses }}" @error('email') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                                @error('email')<p id="contact-email-error" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="contact-topic" class="text-sm font-semibold text-fg">{{ __('contact.fields.topic') }}</label>
                            <select id="contact-topic" name="topic" required class="{{ $fieldClasses }}" @error('topic') aria-invalid="true" aria-describedby="contact-topic-error" @enderror>
                                <option value="" disabled @selected(! $selectedTopic)>{{ __('contact.choose_topic') }}</option>
                                @foreach (\App\Support\ContactTopic::cases() as $topic)
                                    <option value="{{ $topic->value }}" @selected($selectedTopic === $topic->value)>{{ $topic->publicLabel() }}</option>
                                @endforeach
                            </select>
                            @error('topic')<p id="contact-topic-error" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="contact-message" class="text-sm font-semibold text-fg">{{ __('contact.fields.message') }}</label>
                            <textarea id="contact-message" name="message" rows="6" required minlength="20" maxlength="5000"
                                class="{{ $fieldClasses }}" @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                            @error('message')<p id="contact-message-error" class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                        </div>

                        @if ($turnstile->enabled())
                            <div>
                                <div class="cf-turnstile" data-sitekey="{{ $turnstile->siteKey() }}" data-theme="auto" data-language="{{ app()->getLocale() }}" data-size="flexible"></div>
                                @error('turnstile')<p class="mt-2 text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <p class="text-sm text-muted">
                            {!! __('contact.privacy_note', ['link' => '<a href="'.e(route('privacy')).'" class="font-semibold text-accent hover:underline">'.e(__('ui.legal.privacy')).'</a>']) !!}
                        </p>

                        <x-button type="submit" size="lg">{{ __('contact.submit') }}</x-button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>

@if ($turnstile->enabled() && ! session('contact_sent'))
    <script src="{{ \App\Services\Turnstile::SCRIPT_URL }}" async defer></script>
@endif
