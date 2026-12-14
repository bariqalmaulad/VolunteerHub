<?php require __DIR__ . '/includes/bootstrap.php';
// UC-04 Volunteer.daftarKegiatan() → User.cekLogin(), Pendaftaran.cekPendaftaran(), Kegiatan.cekKuota(), Pendaftaran.buatPendaftaran()
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('kegiatan.php');
$kid = (int) post('id'); $back = 'kegiatan_detail.php?id=' . $kid;
$u = me();
if (!$u) { flash('Silakan login atau registrasi untuk mendaftar kegiatan.', 'info'); redirect('login.php?next=' . urlencode(url($back))); }
if ($u['role'] !== 'volunteer') { http_response_code(403); error_page(403, 'Hanya volunteer yang dapat mendaftar kegiatan.'); }
$k = q1('SELECT * FROM kegiatan WHERE kegiatan_id = ?', [$kid]);
if (!$k || $k['status'] !== 'Dipublikasikan') not_found();
if (time() > strtotime($k['deadline_pendaftaran'])) flash('Masa pendaftaran kegiatan ini sudah berakhir.', 'error');
elseif (q1('SELECT 1 x FROM pendaftaran WHERE volunteer_id = ? AND kegiatan_id = ?', [$u['user_id'], $kid])) flash('Anda sudah pernah mendaftar pada kegiatan ini.', 'error');
elseif (jumlah_diterima($kid) >= (int) $k['kuota']) flash('Mohon maaf, kuota kegiatan ini telah penuh.', 'error');
else {
    ex("INSERT INTO pendaftaran (volunteer_id, kegiatan_id, tanggal_daftar, status) VALUES (?,?,?,'Menunggu Verifikasi')", [$u['user_id'], $kid, now_str()]);
    flash('Pendaftaran berhasil dikirim dengan status Menunggu Verifikasi.', 'ok');
}
redirect($back);
