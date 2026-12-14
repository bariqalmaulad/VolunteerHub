<?php
/** Pembuatan akun admin & data demo. Dipakai setup.php. */
function seed_admin(string $email, string $pw): bool {
    if (q1("SELECT 1 x FROM `user` WHERE role = 'admin'")) return false;     // akun admin dibuat pengembang, bukan lewat registrasi (SRS 2.3)
    ex("INSERT INTO `user` (nama, email, password_hash, role, created_at) VALUES ('Administrator', ?, ?, 'admin', ?)", [$email, password_hash($pw, PASSWORD_DEFAULT), now_str()]);
    return true;
}

function seed_demo(): bool {
    if (q1("SELECT 1 x FROM `user` WHERE email = 'org@demo.id'")) return false;
    $pw = password_hash('demo123', PASSWORD_DEFAULT); $now = now_str();
    $user = fn($n, $e, $r) => ex_id('INSERT INTO `user` (nama, email, password_hash, role, created_at) VALUES (?,?,?,?,?)', [$n, $e, $pw, $r, $now]);
    $vol = function ($n, $e, $dom, $skill, $minat, $bio) use ($user) {
        $id = $user($n, $e, 'volunteer');
        ex('INSERT INTO volunteer (user_id, domisili, skill, minat, bio) VALUES (?,?,?,?,?)', [$id, $dom, $skill, $minat, $bio]);
        ex('INSERT INTO riwayat_kontribusi (volunteer_id) VALUES (?)', [$id]);
        return $id;
    };
    $sari = $vol('Sari Wulandari', 'sari@demo.id', 'Bandung', 'mengajar, komunikasi', 'pendidikan, anak', 'Mahasiswa yang suka berbagi ilmu.');
    $budi = $vol('Budi Santoso', 'budi@demo.id', 'Jakarta', 'fotografi, P3K', 'kesehatan, lingkungan', '');
    $o1 = $user('Rina Pratama', 'org@demo.id', 'organisasi');
    ex("INSERT INTO organisasi (user_id, nama_organisasi, deskripsi, alamat, status_verifikasi) VALUES (?,?,?,?,'Terverifikasi')", [$o1, 'Yayasan Cerdas Bersama', 'Yayasan pendidikan untuk anak-anak kurang mampu.', 'Jl. Merdeka 10, Bandung']);
    $o2 = $user('Dewi Lestari', 'org2@demo.id', 'organisasi');
    ex("INSERT INTO organisasi (user_id, nama_organisasi, deskripsi, alamat, status_verifikasi) VALUES (?,?,?,?,'Menunggu')", [$o2, 'Komunitas Hijau Kota', 'Komunitas peduli lingkungan perkotaan.', 'Jl. Pelita 5, Jakarta']);

    $t = fn($mod) => date('Y-m-d H:i:00', strtotime($mod));
    $keg = fn($nama, $kat, $lok, $mulai, $jam, $kuota, $dl, $syarat, $desk, $status, $kode) => ex_id(
        'INSERT INTO kegiatan (organisasi_id, nama_kegiatan, kategori, lokasi, tanggal, durasi_jam, kuota, deadline_pendaftaran, persyaratan, deskripsi, kode_qr, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
        [$o1, $nama, $kat, $lok, $mulai, $jam, $kuota, $dl, $syarat, $desk, $kode, $status]);
    $kNow = $keg('Mengajar Calistung untuk Anak Desa', 'Pendidikan', 'Bandung', $t('-1 hour'), 6, 15, $t('-1 day'), 'mengajar, sabar', 'Membantu adik-adik belajar membaca, menulis, dan berhitung.', 'Dipublikasikan', 'demoqrnow01');
    $kSoon = $keg('Bersih Pantai & Penanaman Mangrove', 'Lingkungan', 'Jakarta', $t('+6 days 2 hours'), 5, 30, $t('+4 days'), 'fisik sehat', 'Aksi bersih pantai dan penanaman 500 bibit mangrove.', 'Dipublikasikan', 'demoqrsoon1');
    $keg('Donor Darah & Cek Kesehatan Gratis', 'Kesehatan', 'Bandung', $t('+12 days'), 4, 40, $t('+10 days'), 'P3K, komunikasi', 'Layanan kesehatan gratis untuk warga sekitar.', 'Dipublikasikan', 'demoqrsoon2');
    $keg('Pelatihan Fotografi Dokumentasi Sosial', 'Sosial', 'Bandung', $t('+20 days'), 3, 10, $t('+18 days'), 'fotografi', 'Menunggu persetujuan admin.', 'Menunggu Moderasi', 'demoqrpend1');
    $kDone = $keg('Taman Baca Akhir Pekan', 'Pendidikan', 'Bandung', $t('-14 days'), 3, 10, $t('-16 days'), 'komunikasi', 'Kegiatan membaca bersama anak-anak.', 'Selesai', 'demoqrdone1');

    $reg = function ($v, $k, $st) { return ex_id('INSERT INTO pendaftaran (volunteer_id, kegiatan_id, tanggal_daftar, status) VALUES (?,?,?,?)', [$v, $k, now_str(), $st]); };
    $reg($sari, $kNow, 'Diterima'); $reg($budi, $kNow, 'Menunggu Verifikasi'); $reg($budi, $kSoon, 'Diterima');
    $p = $reg($sari, $kDone, 'Diterima');
    ex("INSERT INTO absensi (pendaftaran_id, waktu_check_in, status_kehadiran) VALUES (?,?, 'Hadir')", [$p, $t('-14 days')]);
    ex('INSERT INTO sertifikat (pendaftaran_id, nomor_sertifikat, tanggal_terbit) VALUES (?,?,?)', [$p, sprintf('VH/%s/%04d/%05d', date('Y'), $kDone, $p), now_str()]);
    perbarui_riwayat($sari);
    return true;
}
