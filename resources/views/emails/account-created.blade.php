<x-mail::message>
# Akun Antropometri Anda Telah Dibuat

Halo, **{{ $userName }}**,

Administrator (**{{ $adminName }}**) telah mendaftarkan akun Anda pada sistem **Antropometri Indonesia** (standar WHO Child Growth 2006 &amp; Permenkes RI No. 2 Tahun 2020).

<x-mail::table>
| Informasi Akun | Detail |
| :--- | :--- |
| **Nama Lengkap** | {{ $userName }} |
| **Email Login** | {{ $userEmail }} |
| **Peran Akses** | {{ ucfirst($userRole) }} |
| **Didaftarkan Oleh** | {{ $adminName }} |
| **Waktu Pembuatan** | {{ $createdAt }} WIB |
</x-mail::table>

@if(!empty($initialPassword))
<x-mail::panel>
**Kata Sandi Awal Sementara:**

`{{ $initialPassword }}`
</x-mail::panel>

> **Demi Keamanan Akun:** Segera ubah kata sandi awal ini setelah login melalui menu **Profil &rarr; Ubah Kata Sandi**.
@endif

<x-mail::button :url="$loginUrl" color="primary">
Masuk ke Aplikasi Antropometri
</x-mail::button>

<x-slot:subcopy>
Jika Anda belum memiliki aplikasi Antropometri, unduh melalui tautan Google Play di bagian bawah email ini.
</x-slot:subcopy>
</x-mail::message>
