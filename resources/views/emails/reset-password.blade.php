<x-mail::message>
# Permintaan Pemulihan Kata Sandi

Halo, **{{ $userName }}**,

Kami menerima permintaan untuk mengatur ulang kata sandi akun Antropometri yang terdaftar atas alamat email **{{ $userEmail }}**.

Gunakan tombol di bawah ini untuk membuka halaman pemulihan langsung di aplikasi Antropometri, atau salin kode token berikut secara manual:

<x-mail::panel>
**Token Pemulihan Kata Sandi:**

`{{ $token }}`

*Berlaku selama {{ $expiresMinutes }} menit sejak email ini dikirim ({{ $requestedAt }} WIB).*
</x-mail::panel>

<x-mail::button :url="$resetUrl" color="primary">
Atur Ulang Kata Sandi Sekarang
</x-mail::button>

<x-mail::table>
| Detail Keamanan | Informasi |
| :--- | :--- |
| **Akun** | {{ $userEmail }} |
| **Waktu Permintaan** | {{ $requestedAt }} WIB |
| **Masa Berlaku Token** | {{ $expiresMinutes }} menit |
</x-mail::table>

> Jika Anda tidak merasa mengajukan permintaan ini, abaikan email ini. Kata sandi akun Anda **tidak akan berubah** selama token tidak digunakan.

<x-slot:subcopy>
Jika tombol di atas tidak dapat dibuka, salin token di atas lalu buka menu Lupa Password / Reset Kata Sandi pada aplikasi Antropometri.
</x-slot:subcopy>
</x-mail::message>
