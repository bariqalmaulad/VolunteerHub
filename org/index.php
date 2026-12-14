<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('organisasi');
$org = q1('SELECT * FROM organisasi WHERE user_id = ?', [$u['user_id']]);
$rows = qa("SELECT k.*,
   (SELECT COUNT(*) FROM pendaftaran p WHERE p.kegiatan_id = k.kegiatan_id AND p.status = 'Menunggu Verifikasi') AS menunggu,
   (SELECT COUNT(*) FROM pendaftaran p WHERE p.kegiatan_id = k.kegiatan_id AND p.status = 'Diterima') AS terisi
   FROM kegiatan k WHERE k.organisasi_id = ? ORDER BY k.tanggal DESC", [$u['user_id']]);
page_header('Kegiatan Saya', 'org'); ?>
<div class="page">
  <div class="page-head"><div><h1><?= e($org['nama_organisasi']) ?></h1>
    <p class="muted">Status verifikasi: <?= badge($org['status_verifikasi']) ?></p></div>
    <?php if ($org['status_verifikasi'] === 'Terverifikasi'): ?><a class="btn" href="<?= e(url('org/kegiatan_form.php')) ?>">+ Buat Kegiatan</a><?php endif; ?></div>
  <?php if ($org['status_verifikasi'] === 'Menunggu'): ?><div class="flash info mb">Akun Anda sedang ditinjau admin. Anda dapat membuat kegiatan setelah organisasi terverifikasi.</div><?php endif; ?>
  <?php if ($org['status_verifikasi'] === 'Ditolak'): ?><div class="flash error mb">Verifikasi ditolak. Alasan: <?= e($org['alasan_penolakan'] ?: '-') ?></div><?php endif; ?>
  <div class="card">
  <?php if ($rows): ?><div class="table-wrap"><table>
    <tr><th>Kegiatan</th><th>Jadwal</th><th>Terisi</th><th>Menunggu</th><th>Status</th><th></th></tr>
    <?php foreach ($rows as $k): ?><tr>
      <td><a href="<?= e(url('org/kegiatan_view.php?id=' . $k['kegiatan_id'])) ?>"><b><?= e($k['nama_kegiatan']) ?></b></a><div class="small muted"><?= e($k['kategori']) ?> · <?= e($k['lokasi']) ?></div></td>
      <td><?= fmt_tgl($k['tanggal']) ?></td><td><?= (int) $k['terisi'] ?> / <?= (int) $k['kuota'] ?></td>
      <td><?= $k['menunggu'] ? '<span class="badge wait">' . (int) $k['menunggu'] . '</span>' : '<span class="muted">0</span>' ?></td>
      <td><?= badge($k['status']) ?><?php if ($k['alasan_moderasi'] && in_array($k['status'], ['Ditolak', 'Nonaktif'], true)): ?><div class="small muted">Alasan: <?= e($k['alasan_moderasi']) ?></div><?php endif; ?></td>
      <td class="right"><a class="btn ghost sm" href="<?= e(url('org/kegiatan_view.php?id=' . $k['kegiatan_id'])) ?>">Kelola</a></td></tr><?php endforeach; ?>
  </table></div><?php else: ?><div class="empty">Belum ada kegiatan.</div><?php endif; ?>
  </div>
</div>
<?php page_footer();
