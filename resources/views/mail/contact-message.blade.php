<x-mail::message>
# {{ __('mail.contact.heading') }}

**{{ __('mail.contact.topic') }}:** {{ $topic->label() }}<br>
**{{ __('mail.contact.name') }}:** {{ $senderName }}<br>
**{{ __('mail.contact.email') }}:** {{ $senderEmail }}<br>
**{{ __('mail.contact.language') }}:** {{ strtoupper($siteLocale) }}

{{-- The visitor's text is escaped for both HTML and Markdown, so it can't add links or images. --}}
<x-mail::panel>
{!! nl2br(e(preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', $body))) !!}
</x-mail::panel>

{{ __('mail.contact.reply_hint') }}
</x-mail::message>
