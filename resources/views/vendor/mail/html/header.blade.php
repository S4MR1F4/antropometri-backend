@props(['url'])
@php
    $appBase = rtrim(config('app.mobile_app_link_base', config('app.url')), '/');
    $logoUrl = $appBase . '/landing-assets/images/icon.png';
    $brandName = trim((string) $slot);
    if ($brandName === '' || strtolower($brandName) === 'laravel') {
        $brandName = 'Antropometri Indonesia';
    }
@endphp
<tr>
<td class="header">
<table align="center" width="600" cellpadding="0" cellspacing="0" role="presentation" class="header-inner">
<tr>
<td align="center" style="padding: 8px 16px 20px 16px;">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<table cellpadding="0" cellspacing="0" role="presentation" align="center">
<tr>
<td style="padding-right: 12px; vertical-align: middle;">
<img src="{{ $logoUrl }}" width="44" height="44" class="logo" alt="Logo Antropometri" style="width: 44px; height: 44px; border-radius: 10px; display: block; border: 2px solid #D8F3DC;">
</td>
<td align="left" style="vertical-align: middle;">
<div class="brand-title">{{ $brandName }}</div>
<div class="brand-subtitle">Sistem Pemantauan Status Gizi &amp; Antropometri Klinis</div>
</td>
</tr>
</table>
</a>
</td>
</tr>
</table>
</td>
</tr>
