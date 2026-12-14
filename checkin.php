<?php require __DIR__ . '/includes/bootstrap.php';
$u = require_role('volunteer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { [$ok, $msg] = proses_checkin((int) $u['user_id'], post('kode')); flash($msg, $ok ? 'ok' : 'error'); redirect('checkin.php'); }
$kode = get('kode');
$aktif = qa("SELECT k.nama_kegiatan, k.tanggal, k.lokasi, a.waktu_check_in FROM pendaftaran p JOIN kegiatan k ON k.kegiatan_id = p.kegiatan_id
             LEFT JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id
             WHERE p.volunteer_id = ? AND p.status = 'Diterima' AND k.status IN ('Dipublikasikan','Selesai') ORDER BY k.tanggal DESC LIMIT 6", [$u['user_id']]);
page_header('Check-in', 'checkin'); ?>
<div class="page"><div class="container" style="padding:0;max-width:560px">
  <div class="card"><h1>Check-in kegiatan</h1>
    <p class="muted">Pindai QR Code kegiatan di lokasi, atau masukkan kode secara manual.</p>
    <div class="scan" id="scan"><video id="video" playsinline muted></video></div>
    <p class="small muted" id="scanmsg" hidden></p>
    <div class="actions mb"><button type="button" class="btn ghost" id="startScan">Pindai dengan kamera</button></div>
    <form method="post" id="ciform"><?= csrf_field() ?>
      <div class="field"><label for="kode">Kode / tautan QR</label><input id="kode" name="kode" value="<?= e($kode) ?>" placeholder="Tempel kode dari panitia" autocomplete="off"></div>
      <button class="btn block">Check-in</button></form></div>
  <div class="card"><h3>Kegiatan yang Anda ikuti</h3>
    <?php foreach ($aktif as $a): ?><div class="notif"><div style="flex:1"><b><?= e($a['nama_kegiatan']) ?></b><div class="small muted"><?= fmt_tgl($a['tanggal']) ?> · <?= e($a['lokasi']) ?></div></div>
      <?= $a['waktu_check_in'] ? '<span class="badge ok">Hadir</span>' : '<span class="badge muted">Belum check-in</span>' ?></div>
    <?php endforeach; if (!$aktif): ?><p class="muted" style="margin:0">Belum ada kegiatan yang diterima.</p><?php endif; ?></div>
</div></div>
<?php page_footer('<script src="' . e(url('assets/scan.js')) . '"></script>');
