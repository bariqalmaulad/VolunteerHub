# VolunteerHub (PHP + MySQL untuk XAMPP)

Implementasi SRS VolunteerHub v1.2 dengan **PHP murni + HTML/CSS + MySQL**, tanpa framework. Tema biru-putih minimalis, responsif.

## Cara menjalankan di XAMPP
1. buat folder `volunteerhub` dan salin file-file yang tertera di repository ke foldernya, kemudian salin ke `C:\xampp\htdocs\` (macOS/Linux: `htdocs` XAMPP).
2. Buka **XAMPP Control Panel**, klik **Start** pada **Apache** dan **MySQL**.
3. Buka **http://localhost/volunteerhub/setup.php**, isi email/password admin, biarkan "data demo" tercentang bila ingin contoh data, klik **Pasang database**.
   Database `volunteerhub` dan semua tabel dibuat otomatis (bisa dilihat di phpMyAdmin).
4. Buka **http://localhost/volunteerhub/** dan login. Setelah selesai, **hapus atau ganti nama `setup.php`**.

*Alternatif tanpa setup.php:* di phpMyAdmin buat database `volunteerhub`, lalu Import `database/volunteerhub.sql`. Akun admin lalu perlu dibuat lewat setup.php atau SQL manual.

Pengaturan koneksi ada di `config.php` (default XAMPP: host `localhost`, user `root`, password kosong). PHP minimal **8.1**.

## Akun demo (bila data demo dipilih)
| Peran | Email | Password |
|---|---|---|
| Admin | (yang Anda isi di setup, default admin@volunteerhub.id) | admin123 |
| Organisasi terverifikasi | org@demo.id | demo123 |
| Organisasi menunggu verifikasi | org2@demo.id | demo123 |
| Volunteer | sari@demo.id, budi@demo.id | demo123 |

Kegiatan "Mengajar Calistung" sedang berlangsung dan Sari sudah diterima: login sebagai Sari, buka **Check-in**, dan masukkan kode `demoqrnow01`.

## Pemetaan ke SRS
| Use case | Halaman |
|---|---|
| UC-01 Registrasi & Login | `register.php`, `login.php`, `logout.php` |
| UC-02 Kelola Akun | `akun.php` (profil, status pendaftaran, riwayat kontribusi, sertifikat) |
| UC-03 Cari & Filter Kegiatan | `kegiatan.php`, `kegiatan_detail.php` |
| UC-04 Daftar Kegiatan | tombol Daftar → `daftar.php` |
| UC-05 Check-in / Absensi | `checkin.php` (kamera/QR atau kode manual) |
| UC-06 Buat & Kelola Kegiatan | `org/index.php`, `org/kegiatan_form.php`, `org/kegiatan_view.php` |
| UC-07 Verifikasi Pendaftar | `org/pendaftar.php` |
| UC-08 Kirim Sertifikat | `org/sertifikat.php` |
| UC-09 Verifikasi Organisasi, UC-10 Moderasi | `admin/index.php` |

Tabel database persis mengikuti ERD (4.14). Sesuai SRS, **tidak ada tabel notifikasi**: perubahan status dipasang pada atribut `status` dan langsung tampil di halaman pengguna terkait (akun volunteer, dashboard organisasi). Satu-satunya tambahan di luar ERD adalah dua kolom teks untuk menyimpan alasan penolakan admin (`organisasi.alasan_penolakan`, `kegiatan.alasan_moderasi`), karena SRS mewajibkan admin menyertakan alasan.

## Catatan
- **QR Code** dibuat oleh kode PHP sendiri (`includes/qr.php`), tanpa pustaka atau internet. QR berisi tautan check-in dengan alamat yang dipakai saat membuka aplikasi. Bila memakai `localhost`, HP tidak bisa membukanya; akses lewat IP laptop (mis. `http://192.168.1.5/volunteerhub/`) agar QR bisa dipindai HP.
- Kamera browser hanya aktif di HTTPS atau `localhost`. Di luar itu pakai kode manual atau kamera bawaan HP.
- Keamanan: password di-hash (bcrypt), query memakai prepared statement, semua form ber-token CSRF, semua output di-escape.
- Folder `includes/` dan `database/` diblokir lewat `.htaccess` (butuh Apache bawaan XAMPP).
- Uji otomatis: `python3 tests/test_flow.py` (butuh PHP CLI dan Python; memakai SQLite sementara).
