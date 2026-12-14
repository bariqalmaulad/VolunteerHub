<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('organisasi');
$kid = (int) get('id'); $baru = $kid === 0;
$k = $baru ? [] : kegiatan_milik($kid, $u);
if ($baru && $u['status_verifikasi'] !== 'Terverifikasi') {       // alur alternatif UC-06
    flash('Organisasi Anda belum terverifikasi oleh admin, sehingga belum dapat membuat kegiatan.', 'error'); redirect('org/index.php');
}
if (!$baru && $k['status'] === 'Selesai') { flash('Kegiatan yang sudah selesai tidak dapat diubah.', 'error'); redirect('org/kegiatan_view.php?id=' . $kid); }
$form = $k ? $k + ['tanggal' => dt_input($k['tanggal']), 'deadline_pendaftaran' => dt_input($k['deadline_pendaftaran'])] : [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
    [$d, $err] = validasi_kegiatan($_POST);                       // Kegiatan.validasiData()
    if (!$err && !$baru && $d['kuota'] < jumlah_diterima($kid)) $err = 'Kuota tidak boleh kurang dari jumlah volunteer yang sudah diterima (' . jumlah_diterima($kid) . ').';
    if ($err) flash($err, 'error');
    elseif ($baru) {                                              // Kegiatan.simpanKegiatan() + buatKodeQR()
        $id = ex_id("INSERT INTO kegiatan (organisasi_id, nama_kegiatan, kategori, lokasi, tanggal, durasi_jam, kuota, deadline_pendaftaran, persyaratan, deskripsi, kode_qr, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?, 'Menunggu Moderasi')",
            [$u['user_id'], $d['nama_kegiatan'], $d['kategori'], $d['lokasi'], $d['tanggal'], $d['durasi_jam'], $d['kuota'], $d['deadline_pendaftaran'], $d['persyaratan'], $d['deskripsi'], buat_kode_qr()]);
        flash('Kegiatan tersimpan dan QR Code dibuat. Kegiatan akan tampil ke volunteer setelah disetujui admin.', 'ok');
        redirect('org/kegiatan_view.php?id=' . $id);
    } else {                                                      // Kegiatan.ubahKegiatan()
        $status = $k['status'] === 'Ditolak' ? 'Menunggu Moderasi' : $k['status'];
        ex('UPDATE kegiatan SET nama_kegiatan=?, kategori=?, lokasi=?, tanggal=?, durasi_jam=?, kuota=?, deadline_pendaftaran=?, persyaratan=?, deskripsi=?, status=? WHERE kegiatan_id=?',
           [$d['nama_kegiatan'], $d['kategori'], $d['lokasi'], $d['tanggal'], $d['durasi_jam'], $d['kuota'], $d['deadline_pendaftaran'], $d['persyaratan'], $d['deskripsi'], $status, $kid]);
        flash('Perubahan kegiatan disimpan.', 'ok'); redirect('org/kegiatan_view.php?id=' . $kid);
    }
}
page_header($baru ? 'Buat Kegiatan' : 'Ubah Kegiatan', 'org'); ?>
<div class="page"><div class="container" style="padding:0;max-width:720px">
  <h1><?= $baru ? 'Buat kegiatan' : 'Ubah kegiatan' ?></h1>
  <form class="card" method="post"><?= csrf_field() ?>
    <div class="field"><label>Nama kegiatan</label><input name="nama_kegiatan" value="<?= e($form['nama_kegiatan'] ?? '') ?>" required></div>
    <div class="row">
      <div class="field"><label>Kategori</label><select name="kategori"><?php foreach (KATEGORI as $c): ?><option <?= ($form['kategori'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Lokasi</label><input name="lokasi" value="<?= e($form['lokasi'] ?? '') ?>" required></div></div>
    <div class="row3">
      <div class="field"><label>Tanggal & waktu mulai</label><input type="datetime-local" name="tanggal" value="<?= e($form['tanggal'] ?? '') ?>" required></div>
      <div class="field"><label>Durasi (jam)</label><input type="number" min="1" max="240" name="durasi_jam" value="<?= e($form['durasi_jam'] ?? '') ?>" required></div>
      <div class="field"><label>Kuota</label><input type="number" min="1" name="kuota" value="<?= e($form['kuota'] ?? '') ?>" required></div></div>
    <div class="field"><label>Deadline pendaftaran</label><input type="datetime-local" name="deadline_pendaftaran" value="<?= e($form['deadline_pendaftaran'] ?? '') ?>" required></div>
    <div class="field"><label>Persyaratan / skill</label><input name="persyaratan" value="<?= e($form['persyaratan'] ?? '') ?>" placeholder="mis. mengajar, komunikasi, P3K"><div class="hint">Pisahkan dengan koma. Dipakai volunteer untuk memfilter berdasarkan skill.</div></div>
    <div class="field"><label>Deskripsi</label><textarea name="deskripsi"><?= e($form['deskripsi'] ?? '') ?></textarea></div>
    <div class="actions"><button class="btn">Simpan</button><a class="btn ghost" href="<?= e(url($baru ? 'org/index.php' : 'org/kegiatan_view.php?id=' . $kid)) ?>">Batal</a></div>
    <?php if ($baru): ?><p class="small muted mt" style="margin:14px 0 0">QR Code dibuat otomatis saat kegiatan disimpan. Kegiatan tampil ke volunteer setelah disetujui admin.</p><?php endif; ?>
  </form></div></div>
<?php page_footer();
