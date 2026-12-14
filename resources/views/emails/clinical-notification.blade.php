<x-mail::message>
# {{ $title }}

Yth. **{{ $recipientName }}**,

@if($isCritical)
> **PERINGATAN KLINIS PRIORITAS TINGGI** — Sistem mendeteksi hasil antropometri yang memerlukan perhatian segera dan tindak lanjut intervensi gizi.
@endif

{{ $bodyMessage }}

@if(!empty($details) && is_array($details))
## Ringkasan Data Pemeriksaan

<x-mail::table>
| Parameter | Keterangan |
| :--- | :--- |
@foreach($details as $label => $value)
@if($value !== null && $value !== '')
| **{{ $label }}** | {{ $value }} |
@endif
@endforeach
</x-mail::table>
@endif

@if(!empty($recommendation))
<x-mail::panel>
**Rekomendasi Tindakan Klinis:**

{{ $recommendation }}
</x-mail::panel>
@endif

<x-mail::button :url="$actionUrl" :color="$isCritical ? 'error' : 'primary'">
{{ $actionLabel }}
</x-mail::button>

<x-slot:subcopy>
Waktu pengiriman: {{ $sentAt }} WIB. Pemberitahuan resmi ini dikirim melalui Sistem Informasi Antropometri &amp; Status Gizi Nasional sesuai standar WHO 2006 dan Permenkes RI No. 2 Tahun 2020.
</x-slot:subcopy>
</x-mail::message>
