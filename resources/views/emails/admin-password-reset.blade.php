<x-mail::message>
# Kata Sandi Akun Diatur Ulang oleh Administrator

Halo, **{{ $userName }}**,

Administrator sistem (**{{ $adminName }}**) telah mengatur ulang kata sandi akun Antropometri Anda pada **{{ $resetAt }} WIB**.

Gunakan kata sandi sementara di bawah ini untuk masuk ke aplikasi:

<x-mail::panel>
**Kata Sandi Sementara:**

`{{ $newPassword }}`
</x-mail::panel>

<x-mail::table>
| Detail Akun | Informasi |
| :--- | :--- |
| **Email Akun** | {{ $userEmail }} |
| **Diatur Ulang Oleh** | {{ $adminName }} |
| **Waktu Reset** | {{ $resetAt }} WIB |
</x-mail::table>

> **Demi Keamanan Akun:** Segera ubah kata sandi sementara ini melalui menu **Profil &rarr; Ubah Kata Sandi** setelah Anda berhasil masuk.

<x-mail::button :url="$loginUrl" color="primary">
Masuk ke Aplikasi Antropometri
</x-mail::button>

<x-slot:subcopy>
Jika Anda tidak mengenali perubahan ini, segera hubungi administrator fasilitas kesehatan Anda.
</x-slot:subcopy>
</x-mail::message>
