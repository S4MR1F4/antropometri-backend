@php
    $appBase = rtrim(config('app.mobile_app_link_base', config('app.url')), '/');
@endphp
<tr>
<td>
<table class="footer" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="content-cell footer-cell" align="center">
<p class="footer-links">
<a href="{{ $appBase }}">Beranda</a>
&nbsp;&bull;&nbsp;
<a href="{{ $appBase }}/privacy-policy">Kebijakan Privasi</a>
&nbsp;&bull;&nbsp;
<a href="{{ $appBase }}/terms">Syarat &amp; Ketentuan</a>
&nbsp;&bull;&nbsp;
<a href="{{ config('app.mobile_play_store_url', 'https://play.google.com/store/apps/details?id=com.samrifa.antropometri') }}">Google Play</a>
</p>
{{ Illuminate\Mail\Markdown::parse($slot) }}
<p class="footer-note">Email ini dikirim secara otomatis oleh sistem Antropometri. Mohon tidak membalas langsung ke alamat email ini.</p>
</td>
</tr>
</table>
</td>
</tr>
