# Changelog - Antropometri Backend (API & Web)

Semua perubahan penting pada platform **Antropometri Backend (Laravel 12)** didokumentasikan pada berkas ini.

## [v2.2.5] - 2026-12-16

### Redesain Halaman Detail Kartu Pasien Web, Perbaikan Ekspor/Impor, & API Cek Versi
- Merancang ulang penuh halaman detail hasil scan QR kartu pasien (`patient-card.blade.php` & `app-link-fallback.blade.php`) dengan gaya klinis bersih, responsif penuh di HP/desktop/cetak A4, indikator selisih pertumbuhan, deep-link token aman, serta penyangkalan independen.
- Memperbaiki alur ekspor PDF & Excel (`ExportController`, `ExportService`, `StatisticsService`, `reports/summary.blade.php`): normalisasi kategori `Ibu Hamil` -> `bumil`, isolasi data statistik Petugas vs Admin, proteksi null subject, dan warna grafik status KEK.
- Memperbaiki impor Excel (`MeasurementsImport`) untuk format tanggal Indonesia `dd/mm/yyyy` dan flag hamil `IYA`.
- Meningkatkan `VersionController` (`/api/version/check`) agar menerima `current_version` dan mengembalikan `update_available` & `must_update` untuk integrasi deteksi versi v2.2.5.

## [v2.2.4] - 2026-12-15

### Penyeragaman Nama Aplikasi & Sinkronisasi Versi v2.2.4
- Menyeragamkan seluruh penamaan aplikasi pada halaman publik (`/`, `/privacy-policy`, `/terms`, kartu pasien web), template email, notifikasi, dan konfigurasi (`config/app.php`, `config/mail.php`) menjadi `Antropometri`.
- Memperbarui versi default terbaru pada `config/app.php` dan tautan unduhan landing page ke `v2.2.4`.

## [v2.2.3] - 2026-12-15

### Kepatuhan Kebijakan Klaim Menyesatkan Google Play (Status Independen & Sumber Referensi)
- Menambahkan bagian **Penyangkalan Status Independen (Non-Pemerintah)** dan tautan langsung sumber referensi publik (`peraturan.bpk.go.id`, `kemkes.go.id`, `ayosehat.kemkes.go.id`, `who.int`) pada halaman publik `/privacy-policy`, `/terms`, dan landing page `/`.
- Memperbarui catatan footer pada email notifikasi klinis (`emails/clinical-notification.blade.php`) agar jelas menyatakan status platform independen non-pemerintah.
- Memperbarui versi default terbaru pada `config/app.php` ke `2.2.3`.

## [v2.2.2] - 2026-12-14

### Pembaruan Menyeluruh Sistem Email & Notifikasi (Admin & Petugas)
- Desain ulang penuh tema & layout email HTML dan plain-text dengan identitas **Clinical Emerald (`#1B4332` / `#2D6A4F`)**, logo resmi, tabel ringkasan klinis terstruktur, blok peringatan merah kasus kritis, dan 0 emoji mentah.
- **7 Template Markdown Email & 10 Alur Aktif** untuk Admin dan Petugas:
  1. Registrasi Mandiri (`WelcomeNotification`).
  2. Pembuatan Akun oleh Admin (`AccountCreatedNotification` - DB + Email).
  3. Pemulihan Lupa Kata Sandi berbasis Token Aman (`ResetPasswordNotification`).
  4. Reset Kata Sandi oleh Admin (`PasswordResetNotification` - DB + Email + cabut sesi lama).
  5. Konfirmasi Keamanan Ubah/Reset Sandi (`PasswordChangedNotification` - DB + Email + cabut sesi perangkat lain).
  6. Simpan Pemeriksaan Baru: notifikasi Admin + tindak lanjut klinis ke Petugas bila terdeteksi kasus kritis (mencakup seluruh kategori: Balita, Remaja, Dewasa, Obesitas Sentral, dan Ibu Hamil/KEK).
  7. Pembaruan Pemeriksaan Berstatus Kritis (`notifyOnUpdate`).
  8. Sinkronisasi Batch Offline (`summarizeBatch`): 1 ringkasan konsolidasi anti-spam ke Admin & Petugas.
  9. Import Excel Massal (`notifyImportCompleted`).
  10. **Laporan Ringkasan Berkala & On-Demand** (`PeriodicReportNotification`): terjadwal otomatis setiap Senin 07:00 WIB (`php artisan report:send-summary`) dan dapat dipicu kapan saja oleh Admin via `POST /api/admin/reports/send-email`.
- Hardening konfigurasi `config/mail.php` (default pengirim resmi & SMTP timeout 15 detik).

### Keamanan, Sync, & Performa API
- Penutupan celah keamanan kritis pada `POST /api/auth/forgot-password`: rate-limit `throttle:5,1`, anti-enumeration, penggunaan Laravel Password Broker Token (tidak lagi menimpa password sebelum verifikasi maupun membocorkan password di JSON).
- Penambahan route deep-link fallback `GET /notifications` (memperbaiki HTTP 403 saat membuka tautan dari email) dan perbaikan redirect pada `app-link-fallback.blade.php`.
- Pemindahan seluruh panggilan `env()` langsung di controller & command ke `config/app.php` agar 100% aman saat `php artisan config:cache`.
- Validasi kepemilikan `Subject` (`BelongsToUser`) pada `SyncService`, perbaikan perbandingan timestamp Carbon & false-conflict sync, serta penghapusan kebocoran pesan error mentah pada HTTP 500.
- Optimasi query `MeasurementService::getGroupedHistory()` (hapus over-fetching koleksi `measurements`), bulk SQL `markAllAsRead()`, kalkulasi ulang `pregnancy_weight_gain` saat update, dan penghapusan view boilerplate mati `welcome.blade.php`.
- Penambahan workflow CI/CD GitHub Release otomatis (`.github/workflows/release.yml`).

## [v2.2.0] - 2026-09-16
- Rilis API v2.2.0, landing page telemetri anonim zero-PII, kartu pasien QR bertoken aman, dan perlindungan CVE-2024-4577.
