<x-mail::message>
# Selamat Datang di Antropometri Indonesia

Halo, **{{ $userName }}**,

Terima kasih telah bergabung dengan **Antropometri Indonesia** — platform pencatatan antropometri dan evaluasi status gizi berstandar **WHO Child Growth Standards 2006** dan **Permenkes RI No. 2 Tahun 2020**.

Akun Anda telah aktif dan siap digunakan untuk layanan pemantauan gizi secara online maupun offline.

<x-mail::table>
| Informasi Akun | Detail |
| :--- | :--- |
| **Nama Lengkap** | {{ $userName }} |
| **Email Terdaftar** | {{ $userEmail }} |
| **Peran Akses** | {{ ucfirst($userRole) }} |
| **Tanggal Registrasi** | {{ $registeredAt }} WIB |
</x-mail::table>

<x-mail::panel>
**Langkah Cepat Memulai:**

- Masuk ke aplikasi Antropometri pada perangkat Android Anda.
- Gunakan menu **Pemeriksaan** untuk input data Balita, Remaja, Dewasa, maupun Ibu Hamil (berjalan lancar tanpa internet).
- Aktifkan sinkronisasi otomatis saat koneksi tersedia dan ekspor laporan dua arah ke Excel/PDF kapan saja.
</x-mail::panel>

<x-mail::button :url="$loginUrl" color="primary">
Buka Aplikasi &amp; Masuk
</x-mail::button>

<x-slot:subcopy>
Jika Anda tidak merasa membuat akun ini, segera hubungi administrator fasilitas kesehatan Anda atau abaikan email ini.
</x-slot:subcopy>
</x-mail::message>
