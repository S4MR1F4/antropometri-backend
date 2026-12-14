<x-mail::message>
# {{ $reportTitle }}

Yth. **{{ $recipientName }}** ({{ $roleLabel }}),

Berikut adalah laporan ringkasan operasional dan status gizi **Antropometri Indonesia** untuk periode **{{ $periodLabel }}**.

@if($criticalCount > 0)
> **PERHATIAN KLINIS:** Terdapat **{{ $criticalCount }} pemeriksaan berisiko tinggi** (Gizi Buruk, Gizi Kurang, Stunting, KEK, atau Obesitas) pada periode ini yang memerlukan pemantauan dan intervensi lanjutan.
@endif

## Ringkasan Kinerja &amp; Pemeriksaan

<x-mail::table>
| Indikator | Nilai |
| :--- | :--- |
| **Periode Laporan** | {{ $periodLabel }} |
| **Cakupan Data** | {{ $scopeLabel }} |
| **Total Pemeriksaan** | {{ $totalMeasurements }} pemeriksaan |
| **Total Pasien Unik** | {{ $uniqueSubjects }} pasien |
| **Status Normal / Gizi Baik** | {{ $normalCount }} ({{ $normalPercent }}%) |
| **Kasus Perlu Perhatian Klinis** | {{ $criticalCount }} kasus |
</x-mail::table>

@if(!empty($categoryBreakdown))
## Distribusi per Kategori

<x-mail::table>
| Kategori | Jumlah Pemeriksaan |
| :--- | :--- |
@foreach($categoryBreakdown as $cat => $count)
| **{{ $cat }}** | {{ $count }} |
@endforeach
</x-mail::table>
@endif

@if(!empty($topContributors))
## Kontribusi Petugas Lapangan

<x-mail::table>
| Nama Petugas | Pemeriksaan |
| :--- | :--- |
@foreach($topContributors as $contributor)
| **{{ $contributor['name'] }}** | {{ $contributor['count'] }} |
@endforeach
</x-mail::table>
@endif

@if(!empty($criticalPreview))
<x-mail::panel>
**Daftar Prioritas Kasus Klinis Terbaru (Maks. 5):**

@foreach($criticalPreview as $line)
- {{ $line }}
@endforeach
</x-mail::panel>
@endif

<x-mail::button :url="$actionUrl" :color="$criticalCount > 0 ? 'error' : 'primary'">
Buka Dashboard &amp; Notifikasi di Aplikasi
</x-mail::button>

<x-slot:subcopy>
Laporan dibuat otomatis pada {{ $generatedAt }} WIB oleh Sistem Informasi Antropometri Indonesia.
</x-slot:subcopy>
</x-mail::message>
