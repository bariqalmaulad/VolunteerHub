<?php require __DIR__ . '/includes/bootstrap.php';
$k = q1('SELECT k.*, o.nama_organisasi FROM kegiatan k JOIN organisasi o ON o.user_id = k.organisasi_id WHERE k.kegiatan_id = ?', [(int) get('id')]);
if (!$k) not_found();
$u = me();
$owner = $u && ((int) $u['user_id'] === (int) $k['organisasi_id'] || $u['role'] === 'admin');
if (!in_array($k['status'], ['Dipublikasikan', 'Selesai'], true) && !$owner) not_found();
$reg = ($u && $u['role'] === 'volunteer') ? q1('SELECT * FROM pendaftaran WHERE volunteer_id = ? AND kegiatan_id = ?', [$u['user_id'], $k['kegiatan_id']]) : null;
$n = jumlah_diterima((int) $k['kegiatan_id']);
$dibuka = $k['status'] === 'Dipublikasikan' && time() <= strtotime($k['deadline_pendaftaran']);
$pct = min(100, (int) round($n / max(1, $k['kuota']) * 100));
page_header($k['nama_kegiatan'], 'kegiatan'); ?>
<div class="page"><div class="split">
  <div class="card">
    <div class="chips mb"><span class="chip"><?= e($k['kategori']) ?></span><?= badge($k['status']) ?></div>
    <h1><?= e($k['nama_kegiatan']) ?></h1><p class="muted">oleh <b><?= e($k['nama_organisasi']) ?></b></p>
    <?php if ($k['deskripsi']): ?><p><?= nl2br(e($k['deskripsi'])) ?></p><?php endif; ?>
    <h3 class="mt">Persyaratan</h3>
    <?php if (chips($k['persyaratan'])): ?><div class="chips"><?php foreach (chips($k['persyaratan']) as $s): ?><span class="chip"><?= e($s) ?></span><?php endforeach; ?></div>
    <?php else: ?><p class="muted">Tidak ada persyaratan khusus.</p><?php endif; ?>
    <?php if ($k['alasan_moderasi'] && $owner): ?><div class="flash error">Catatan moderasi: <?= e($k['alasan_moderasi']) ?></div><?php endif; ?>
  </div>
  <div class="card">
    <div class="meta" style="gap:10px;font-size:.95rem">
      <span>Jadwal<br><b><?= fmt_tgl($k['tanggal']) ?></b></span><span>Durasi<br><b><?= (int) $k['durasi_jam'] ?> jam</b></span>
      <span>Lokasi<br><b><?= e($k['lokasi']) ?></b></span><span>Batas pendaftaran<br><b><?= fmt_tgl($k['deadline_pendaftaran']) ?></b></span>
      <span>Kuota<br><b><?= $n ?> / <?= (int) $k['kuota'] ?> terisi</b></span></div>
    <div class="bar mt"><i style="width:<?= $pct ?>%"></i></div>
    <div class="mt">
    <?php if ($u && $u['role'] === 'organisasi'): if ($owner): ?><a class="btn block" href="<?= e(url('org/kegiatan_view.php?id=' . $k['kegiatan_id'])) ?>">Kelola kegiatan</a><?php endif;
    elseif ($u && $u['role'] === 'admin'): ?><a class="btn ghost block" href="<?= e(url('admin/index.php?tab=keg')) ?>">Ke panel moderasi</a>
    <?php elseif ($reg): ?><?= badge($reg['status']) ?> <span class="small muted">Status pendaftaran Anda</span>
      <p class="small muted mt" style="margin:8px 0 0">Pantau di <a href="<?= e(url('akun.php')) ?>">Akun Saya</a>.</p>
    <?php elseif ($dibuka): ?>
      <form method="post" action="<?= e(url('daftar.php')) ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $k['kegiatan_id'] ?>">
        <button class="btn block" <?= $n >= $k['kuota'] ? 'disabled' : '' ?>><?= $n >= $k['kuota'] ? 'Kuota penuh' : 'Daftar' ?></button></form>
      <?php if (!$u): ?><p class="small muted mt" style="margin:8px 0 0">Anda akan diarahkan untuk login.</p><?php endif; ?>
    <?php else: ?><button class="btn block" disabled>Pendaftaran ditutup</button><?php endif; ?>
    </div>
  </div>
</div></div>
<?php page_footer();
