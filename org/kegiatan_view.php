<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('organisasi');
$k = kegiatan_milik((int) get('id'), $u); $kid = (int) $k['kegiatan_id'];
$pend = qa("SELECT p.*, v.nama, v.email, vo.domisili, vo.skill, a.waktu_check_in, s.sertifikat_id FROM pendaftaran p
            JOIN `user` v ON v.user_id = p.volunteer_id JOIN volunteer vo ON vo.user_id = p.volunteer_id
            LEFT JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id LEFT JOIN sertifikat s ON s.pendaftaran_id = p.pendaftaran_id
            WHERE p.kegiatan_id = ? ORDER BY p.pendaftaran_id", [$kid]);
page_header($k['nama_kegiatan'], 'org'); ?>
<div class="page">
  <div class="page-head"><div><p class="small"><a href="<?= e(url('org/index.php')) ?>">← Kegiatan saya</a></p>
    <h1><?= e($k['nama_kegiatan']) ?> <span style="vertical-align:middle"><?= badge($k['status']) ?></span></h1>
    <p class="muted"><?= fmt_tgl($k['tanggal']) ?> · <?= (int) $k['durasi_jam'] ?> jam · <?= e($k['lokasi']) ?> · <?= jumlah_diterima($kid) ?>/<?= (int) $k['kuota'] ?> diterima</p></div>
    <div class="actions"><?php if ($k['status'] !== 'Selesai'): ?><a class="btn ghost" href="<?= e(url('org/kegiatan_form.php?id=' . $kid)) ?>">Ubah</a><?php endif; ?>
      <a class="btn ghost" href="<?= e(url('org/pendaftar.php?id=' . $kid)) ?>">Kelola pendaftar</a>
      <?php if ($k['status'] === 'Dipublikasikan'): ?><form method="post" action="<?= e(url('org/sertifikat.php')) ?>" class="inline" onsubmit="return confirm('Tandai kegiatan ini sebagai selesai?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aksi" value="selesai"><button class="btn">Tandai selesai</button></form><?php endif; ?></div></div>
  <?php if ($k['status'] === 'Menunggu Moderasi'): ?><div class="flash info mb">Kegiatan menunggu moderasi admin dan belum tampil ke volunteer.</div><?php endif; ?>
  <?php if (in_array($k['status'], ['Ditolak', 'Nonaktif'], true)): ?><div class="flash error mb">Kegiatan <?= e(strtolower($k['status'])) ?>. Alasan: <?= e($k['alasan_moderasi'] ?: '-') ?><?= $k['status'] === 'Ditolak' ? ' — ubah kegiatan untuk mengajukan ulang.' : '' ?></div><?php endif; ?>
  <div class="split">
    <div class="card"><h2>Pendaftar</h2>
      <?php if ($pend): ?><div class="table-wrap"><table><tr><th>Volunteer</th><th>Skill</th><th>Status</th><th>Hadir</th></tr>
        <?php foreach ($pend as $p): ?><tr><td><b><?= e($p['nama']) ?></b><div class="small muted"><?= e($p['domisili'] ?: $p['email']) ?></div></td>
          <td><?php foreach (chips($p['skill']) as $s): ?><span class="chip"><?= e($s) ?></span> <?php endforeach; if (!chips($p['skill'])) echo '<span class="muted">–</span>'; ?></td>
          <td><?= badge($p['status']) ?></td><td><?= $p['waktu_check_in'] ? '<span class="badge ok">' . e(date('H:i', strtotime($p['waktu_check_in']))) . '</span>' : '<span class="muted">–</span>' ?></td></tr><?php endforeach; ?>
      </table></div><?php else: ?><div class="empty">Belum ada pendaftar.</div><?php endif; ?></div>
    <div><div class="card qr-box"><h3>QR Code check-in</h3>
      <img src="<?= e(url('qr.php?id=' . $kid)) ?>" alt="QR Code kegiatan">
      <p class="small muted mt" style="margin-bottom:6px">Tampilkan di lokasi. Berlaku saat kegiatan berlangsung.</p>
      <p class="small" style="margin:0">Kode manual:<br><span class="code"><?= e($k['kode_qr']) ?></span></p>
      <a class="btn ghost sm mt noprint" href="<?= e(url('qr.php?id=' . $kid)) ?>" target="_blank">Buka / cetak</a></div></div>
  </div>
</div>
<?php page_footer();
