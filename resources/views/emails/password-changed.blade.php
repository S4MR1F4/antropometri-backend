<x-mail::message>
# Konfirmasi Perubahan Kata Sandi

Halo, **{{ $userName }}**,

Kata sandi untuk akun Antropometri Anda (**{{ $userEmail }}**) telah berhasil diperbarui.

<x-mail::table>
| Informasi Aktivitas | Detail |
| :--- | :--- |
| **Akun** | {{ $userEmail }} |
| **Metode** | {{ $methodLabel }} |
| **Waktu Perubahan** | {{ $changedAt }} WIB |
@if(!empty($ipAddress))
| **Alamat IP** | {{ $ipAddress }} |
@endif
</x-mail::table>

<x-mail::panel>
Sebagai langkah perlindungan tambahan, seluruh sesi login pada perangkat lain telah dikeluarkan secara otomatis.
</x-mail::panel>

> Jika Anda **tidak** melakukan perubahan ini, segera lakukan pemulihan akun melalui menu **Lupa Password** atau hubungi administrator sistem Anda.

<x-mail::button :url="$loginUrl" color="primary">
Buka Aplikasi Antropometri
</x-mail::button>

<x-slot:subcopy>
Notifikasi keamanan ini dikirim otomatis setiap kali kata sandi akun diubah.
</x-slot:subcopy>
</x-mail::message>
