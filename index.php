<?php require __DIR__ . '/includes/bootstrap.php';
if ($u = me()) redirect(home_for($u));
$stat = [
  'kegiatan'   => q1("SELECT COUNT(*) c FROM kegiatan WHERE status IN ('Dipublikasikan','Selesai')")['c'],
  'volunteer'  => q1("SELECT COUNT(*) c FROM `user` WHERE role = 'volunteer'")['c'],
  'organisasi' => q1("SELECT COUNT(*) c FROM organisasi WHERE status_verifikasi = 'Terverifikasi'")['c'],
];
$terbaru = qa("SELECT k.*, o.nama_organisasi FROM kegiatan k JOIN organisasi o ON o.user_id = k.organisasi_id
               WHERE k.status = 'Dipublikasikan' AND k.tanggal >= ? ORDER BY k.tanggal LIMIT 3", [now_str()]);
page_header('Beranda'); ?>
<section class="hero">
  <h1>Temukan kegiatan sosial, catat setiap kontribusimu.</h1>
  <p>VolunteerHub mempertemukan organisasi sosial dengan volunteer — dari pendaftaran, absensi QR, hingga sertifikat dan riwayat kontribusi otomatis.</p>
  <div class="actions"><a class="btn" href="<?= e(url('kegiatan.php')) ?>">Jelajahi Kegiatan</a><a class="btn ghost" href="<?= e(url('register.php')) ?>">Buat Akun</a></div>
</section>
<section class="stats mb">
  <div class="stat"><b><?= (int) $stat['kegiatan'] ?></b><span>Kegiatan</span></div>
  <div class="stat"><b><?= (int) $stat['volunteer'] ?></b><span>Volunteer</span></div>
  <div class="stat"><b><?= (int) $stat['organisasi'] ?></b><span>Organisasi terverifikasi</span></div>
</section>
<section class="mb"><h2>Bagaimana cara kerjanya</h2>
  <div class="steps">
    <div class="card flat step"><b>1</b><h3>Temukan</h3><p class="muted small">Cari dan filter kegiatan sesuai kategori, lokasi, tanggal, durasi, dan skill.</p></div>
    <div class="card flat step"><b>2</b><h3>Daftar</h3><p class="muted small">Ajukan diri dan tunggu verifikasi dari organisasi penyelenggara.</p></div>
    <div class="card flat step"><b>3</b><h3>Check-in</h3><p class="muted small">Pindai QR Code di lokasi untuk mencatat kehadiranmu.</p></div>
    <div class="card flat step"><b>4</b><h3>Dapat sertifikat</h3><p class="muted small">Sertifikat dan riwayat kontribusi masuk otomatis ke akunmu.</p></div>
  </div></section>
<?php if ($terbaru): ?><section class="page">
  <div class="page-head"><h2 style="margin:0">Kegiatan mendatang</h2><a href="<?= e(url('kegiatan.php')) ?>">Lihat semua →</a></div>
  <div class="grid"><?php foreach ($terbaru as $k) render_kcard($k); ?></div></section><?php endif; ?>
<?php page_footer();
