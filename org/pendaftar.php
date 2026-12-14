<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('organisasi');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {      // UC-07 Organisasi.kelolaPendaftar() → Kegiatan.cekKuota(), Pendaftaran.updateStatus()
    $pid = (int) post('pid'); $aksi = post('aksi');
    $p = q1('SELECT * FROM pendaftaran WHERE pendaftaran_id = ?', [$pid]);
    if (!$p || !in_array($aksi, ['terima', 'tolak'], true)) not_found();
    $k = kegiatan_milik((int) $p['kegiatan_id'], $u);
    if ($k['status'] !== 'Dipublikasikan') flash('Pendaftar hanya dapat diverifikasi pada kegiatan yang sedang dipublikasikan.', 'error');
    elseif ($aksi === 'terima') {
        if ($p['status'] !== 'Diterima' && jumlah_diterima((int) $k['kegiatan_id']) >= (int) $k['kuota']) flash('Kuota kegiatan sudah terpenuhi, tidak dapat menerima pendaftar tambahan.', 'error');
        else { ex("UPDATE pendaftaran SET status = 'Diterima' WHERE pendaftaran_id = ?", [$pid]); flash('Pendaftar diterima. Status terbarunya tampil di akun volunteer.', 'ok'); }
    } elseif (q1('SELECT 1 x FROM absensi WHERE pendaftaran_id = ?', [$pid])) flash('Volunteer yang sudah check-in tidak dapat ditolak.', 'error');
    else { ex("UPDATE pendaftaran SET status = 'Ditolak' WHERE pendaftaran_id = ?", [$pid]); flash('Pendaftar ditolak. Status terbarunya tampil di akun volunteer.', 'ok'); }
    redirect('org/pendaftar.php?id=' . $k['kegiatan_id']);
}
$daftar = qa('SELECT kegiatan_id, nama_kegiatan, status FROM kegiatan WHERE organisasi_id = ? ORDER BY tanggal DESC', [$u['user_id']]);
$kid = (int) get('id') ?: (int) ($daftar[0]['kegiatan_id'] ?? 0);
$k = $kid ? kegiatan_milik($kid, $u) : null;
$pend = $k ? qa("SELECT p.*, v.nama, v.email, vo.domisili, vo.skill, vo.minat, a.waktu_check_in FROM pendaftaran p
                 JOIN `user` v ON v.user_id = p.volunteer_id JOIN volunteer vo ON vo.user_id = p.volunteer_id
                 LEFT JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id WHERE p.kegiatan_id = ? ORDER BY p.pendaftaran_id", [$kid]) : [];  // Kegiatan.getPendaftar()
page_header('Pendaftar', 'pendaftar'); ?>
<div class="page">
  <div class="page-head"><div><h1>Pendaftar</h1><p class="muted">Terima atau tolak volunteer yang mendaftar pada kegiatan Anda.</p></div></div>
  <?php if (!$daftar): ?><div class="card empty">Belum ada kegiatan.</div><?php else: ?>
  <form method="get" class="card mb" style="padding:14px 18px"><div class="actions"><label style="margin:0">Kegiatan</label>
    <select name="id" style="max-width:420px" onchange="this.form.submit()"><?php foreach ($daftar as $d): ?><option value="<?= (int) $d['kegiatan_id'] ?>" <?= $kid === (int) $d['kegiatan_id'] ? 'selected' : '' ?>><?= e($d['nama_kegiatan']) ?> (<?= e($d['status']) ?>)</option><?php endforeach; ?></select>
    <noscript><button class="btn sm">Tampilkan</button></noscript></div></form>
  <div class="card">
    <p class="muted small">Diterima: <b><?= jumlah_diterima($kid) ?> / <?= (int) $k['kuota'] ?></b> · Status kegiatan: <?= badge($k['status']) ?></p>
    <?php if ($pend): ?><div class="table-wrap"><table><tr><th>Volunteer</th><th>Skill & minat</th><th>Daftar</th><th>Status</th><th></th></tr>
      <?php foreach ($pend as $p): ?><tr><td><b><?= e($p['nama']) ?></b><div class="small muted"><?= e($p['domisili'] ?: $p['email']) ?></div></td>
        <td><?php foreach (chips($p['skill']) as $s): ?><span class="chip"><?= e($s) ?></span> <?php endforeach; ?><div class="small muted"><?= e($p['minat']) ?></div></td>
        <td class="small"><?= fmt_tgl($p['tanggal_daftar']) ?></td><td><?= badge($p['status']) ?><?= $p['waktu_check_in'] ? ' <span class="badge ok">Hadir</span>' : '' ?></td>
        <td class="right"><?php if ($k['status'] === 'Dipublikasikan' && !$p['waktu_check_in']): ?><div class="actions" style="justify-content:flex-end;flex-wrap:nowrap">
          <?php foreach ([['terima', 'Terima', 'btn sm', 'Diterima'], ['tolak', 'Tolak', 'btn danger sm', 'Ditolak']] as [$aksi, $lbl, $cls, $skip]) if ($p['status'] !== $skip): ?>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="pid" value="<?= (int) $p['pendaftaran_id'] ?>"><input type="hidden" name="aksi" value="<?= $aksi ?>"><button class="<?= $cls ?>"><?= $lbl ?></button></form>
          <?php endif; ?></div><?php endif; ?></td></tr><?php endforeach; ?>
    </table></div><?php else: ?><div class="empty">Belum ada pendaftar pada kegiatan ini.</div><?php endif; ?>
  </div><?php endif; ?>
</div>
<?php page_footer();
