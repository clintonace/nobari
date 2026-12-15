@props(['url'])
{{--
    NOBARI wordmark: text, not an image, so it shows even when images are blocked.
    Phase 11 addition: with a PNG or JPEG logo uploaded in Admin → Settings, the
    logo is shown instead, with the name as its alt text.
--}}
@php($logo = app(\App\Settings\SiteSettings::class)->emailLogoUrl())
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if ($logo)
<img src="{{ $logo }}" alt="{{ __('ui.brand.legal_name') }}" height="40" style="display: block; height: 40px; width: auto; max-width: 240px; border: 0;">
@else
NOBARI<span class="tagline">PRO SERVICES</span>
@endif
</a>
</td>
</tr>
