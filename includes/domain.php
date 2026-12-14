<?php
/** Logika domain VolunteerHub. Nama fungsi mengikuti method pada class diagram SRS (4.13). */

function waktu_selesai(array $k): int { return strtotime($k['tanggal']) + (int) $k['durasi_jam'] * 3600; }

function jumlah_diterima(int $kid): int {            // dipakai Kegiatan.cekKuota()
    return (int) q1("SELECT COUNT(*) c FROM pendaftaran WHERE kegiatan_id = ? AND status = 'Diterima'", [$kid])['c'];
}
function buat_kode_qr(): string { return bin2hex(random_bytes(6)); }          // Kegiatan.buatKodeQR()

function base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_PATH;
}
function checkin_url(string $kode): string { return base_url() . '/checkin.php?kode=' . urlencode($kode); }

/** RiwayatKontribusi.perbaruiRiwayat(): dihitung otomatis dari Absensi dan Sertifikat. */
function perbarui_riwayat(int $vid): void {
    $r = q1("SELECT COUNT(*) n, COALESCE(SUM(k.durasi_jam), 0) jam FROM absensi a
             JOIN pendaftaran p ON p.pendaftaran_id = a.pendaftaran_id JOIN kegiatan k ON k.kegiatan_id = p.kegiatan_id
             WHERE p.volunteer_id = ? AND a.status_kehadiran = 'Hadir'", [$vid]);
    $s = q1('SELECT COUNT(*) n FROM sertifikat s JOIN pendaftaran p ON p.pendaftaran_id = s.pendaftaran_id WHERE p.volunteer_id = ?', [$vid]);
    if (q1('SELECT 1 x FROM riwayat_kontribusi WHERE volunteer_id = ?', [$vid])) {
        ex('UPDATE riwayat_kontribusi SET jumlah_kegiatan = ?, total_jam = ?, jumlah_sertifikat = ? WHERE volunteer_id = ?',
           [$r['n'], $r['jam'], $s['n'], $vid]);
    } else {
        ex('INSERT INTO riwayat_kontribusi (volunteer_id, jumlah_kegiatan, total_jam, jumlah_sertifikat) VALUES (?,?,?,?)',
           [$vid, $r['n'], $r['jam'], $s['n']]);
    }
}

/** Volunteer.checkIn() → Kegiatan.validasiQR(), Pendaftaran.cekPendaftaran(), Absensi.catatHadir(). Mengembalikan [ok, pesan]. */
function proses_checkin(int $vid, string $input): array {
    $token = preg_match('/kode=([A-Za-z0-9_\-]+)/', $input, $m) ? $m[1] : trim($input);
    $k = $token !== '' ? q1('SELECT * FROM kegiatan WHERE kode_qr = ?', [$token]) : null;
    if (!$k || in_array($k['status'], ['Menunggu Moderasi', 'Ditolak', 'Nonaktif'], true)) return [false, 'QR Code tidak valid.'];
    $now = time();
    if ($k['status'] === 'Selesai' || $now > waktu_selesai($k)) return [false, 'QR Code sudah kedaluwarsa karena kegiatan telah berakhir.'];
    if ($now < strtotime($k['tanggal'])) return [false, 'Kegiatan belum berlangsung. Check-in dibuka mulai ' . fmt_tgl($k['tanggal']) . '.'];
    $p = q1('SELECT * FROM pendaftaran WHERE volunteer_id = ? AND kegiatan_id = ?', [$vid, $k['kegiatan_id']]);
    if (!$p) return [false, 'Anda tidak terdaftar pada kegiatan ini.'];
    if ($p['status'] !== 'Diterima') return [false, 'Pendaftaran Anda belum berstatus Diterima, check-in ditolak.'];
    if (q1('SELECT 1 x FROM absensi WHERE pendaftaran_id = ?', [$p['pendaftaran_id']])) return [false, 'Anda sudah melakukan check-in pada kegiatan ini.'];
    ex("INSERT INTO absensi (pendaftaran_id, waktu_check_in, status_kehadiran) VALUES (?, ?, 'Hadir')", [$p['pendaftaran_id'], now_str()]);
    perbarui_riwayat($vid);
    return [true, 'Check-in berhasil di "' . $k['nama_kegiatan'] . '" pukul ' . date('H:i') . '. Terima kasih sudah hadir!'];
}

/** Validasi Kegiatan.validasiData(). Mengembalikan [data|null, pesan error|null]. */
function validasi_kegiatan(array $f): array {
    $tanggal = dt_from_input(trim($f['tanggal'] ?? '')); $deadline = dt_from_input(trim($f['deadline_pendaftaran'] ?? ''));
    $durasi = filter_var($f['durasi_jam'] ?? '', FILTER_VALIDATE_INT); $kuota = filter_var($f['kuota'] ?? '', FILTER_VALIDATE_INT);
    if (!$tanggal || !$deadline || $durasi === false || $kuota === false) return [null, 'Data wajib belum lengkap atau format tanggal/angka tidak valid.'];
    if (trim($f['nama_kegiatan'] ?? '') === '' || trim($f['lokasi'] ?? '') === '' || !in_array($f['kategori'] ?? '', KATEGORI, true))
        return [null, 'Nama, kategori, dan lokasi wajib diisi.'];
    if ($kuota < 1 || $kuota > 10000) return [null, 'Kuota tidak valid (minimal 1).'];
    if ($durasi < 1 || $durasi > 240) return [null, 'Durasi harus antara 1 dan 240 jam.'];
    if (strtotime($deadline) > strtotime($tanggal)) return [null, 'Deadline pendaftaran tidak boleh setelah kegiatan dimulai.'];
    return [[
        'nama_kegiatan' => trim($f['nama_kegiatan']), 'kategori' => $f['kategori'], 'lokasi' => trim($f['lokasi']),
        'tanggal' => $tanggal, 'durasi_jam' => $durasi, 'kuota' => $kuota, 'deadline_pendaftaran' => $deadline,
        'persyaratan' => trim($f['persyaratan'] ?? ''), 'deskripsi' => trim($f['deskripsi'] ?? ''),
    ], null];
}

function kegiatan_milik(int $kid, array $u): array {
    $k = q1('SELECT * FROM kegiatan WHERE kegiatan_id = ?', [$kid]);
    if (!$k) not_found();
    if ((int) $k['organisasi_id'] !== (int) $u['user_id']) { http_response_code(403); error_page(403, 'Anda tidak memiliki akses ke kegiatan ini.'); }
    return $k;
}

/** Kartu ringkas kegiatan (dipakai di beranda & pencarian). */
function render_kcard(array $k): void {
    $pct = isset($k['terisi']) ? min(100, (int) round($k['terisi'] / max(1, $k['kuota']) * 100)) : null; ?>
<a class="card k-card" href="<?= e(url('kegiatan_detail.php?id=' . $k['kegiatan_id'])) ?>">
  <div class="chips"><span class="chip"><?= e($k['kategori']) ?></span></div>
  <h3><?= e($k['nama_kegiatan']) ?></h3>
  <div class="meta"><span><?= e($k['nama_organisasi']) ?></span>
    <span><b><?= fmt_tgl($k['tanggal']) ?></b> · <?= (int) $k['durasi_jam'] ?> jam</span><span><?= e($k['lokasi']) ?></span></div>
  <?php if ($pct !== null): ?><div><div class="bar"><i style="width:<?= $pct ?>%"></i></div>
  <span class="small muted"><?= (int) $k['terisi'] ?> / <?= (int) $k['kuota'] ?> terisi</span></div><?php endif; ?>
</a>
<?php }
