<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('organisasi');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $k = kegiatan_milik((int) post('id'), $u); $kid = (int) $k['kegiatan_id']; $aksi = post('aksi');
    if ($aksi === 'selesai') {                                     // Kegiatan.updateStatus()
        if ($k['status'] !== 'Dipublikasikan') flash('Hanya kegiatan yang dipublikasikan yang dapat ditandai selesai.', 'error');
        else { ex("UPDATE kegiatan SET status = 'Selesai' WHERE kegiatan_id = ?", [$kid]); flash('Kegiatan ditandai selesai. Anda kini dapat mengirim sertifikat kepada volunteer yang hadir.', 'ok'); }
    } elseif ($aksi === 'kirim') {                                 // Organisasi.kirimSertifikat() → Absensi.getKehadiran(), Sertifikat.generateCertificate(), perbaruiRiwayat()
        if ($k['status'] !== 'Selesai') flash('Sertifikat hanya dapat dikirim setelah kegiatan berstatus Selesai.', 'error');
        else {
            $rows = qa("SELECT p.pendaftaran_id, p.volunteer_id FROM pendaftaran p JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id AND a.status_kehadiran = 'Hadir'
                        LEFT JOIN sertifikat s ON s.pendaftaran_id = p.pendaftaran_id WHERE p.kegiatan_id = ? AND s.sertifikat_id IS NULL", [$kid]);
            foreach ($rows as $r) {
                ex('INSERT INTO sertifikat (pendaftaran_id, nomor_sertifikat, tanggal_terbit) VALUES (?,?,?)',
                   [$r['pendaftaran_id'], sprintf('VH/%s/%04d/%05d', date('Y'), $kid, $r['pendaftaran_id']), now_str()]);
                perbarui_riwayat((int) $r['volunteer_id']);
            }
            if ($rows) flash(count($rows) . ' sertifikat dikirim ke akun volunteer.', 'ok'); else flash('Tidak ada volunteer hadir yang menunggu sertifikat.', 'info');
        }
    }
    redirect('org/sertifikat.php?id=' . $kid);
}
$daftar = qa("SELECT kegiatan_id, nama_kegiatan, status FROM kegiatan WHERE organisasi_id = ? AND status IN ('Dipublikasikan','Selesai') ORDER BY tanggal DESC", [$u['user_id']]);
$kid = (int) get('id') ?: (int) ($daftar[0]['kegiatan_id'] ?? 0);
$k = $kid ? kegiatan_milik($kid, $u) : null;
$hadir = $k ? qa("SELECT v.nama, v.email, a.waktu_check_in, s.sertifikat_id, s.nomor_sertifikat FROM pendaftaran p JOIN `user` v ON v.user_id = p.volunteer_id
                  JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id AND a.status_kehadiran = 'Hadir' LEFT JOIN sertifikat s ON s.pendaftaran_id = p.pendaftaran_id
                  WHERE p.kegiatan_id = ? ORDER BY a.waktu_check_in", [$kid]) : [];
$belum = count(array_filter($hadir, fn($h) => !$h['sertifikat_id']));
page_header('Sertifikat', 'sertifikat'); ?>
<div class="page">
  <div class="page-head"><div><h1>Sertifikat</h1><p class="muted">Tandai kegiatan selesai, lalu kirim sertifikat ke volunteer yang hadir.</p></div></div>
  <?php if (!$daftar): ?><div class="card empty">Belum ada kegiatan yang dipublikasikan.</div><?php else: ?>
  <form method="get" class="card mb" style="padding:14px 18px"><div class="actions"><label style="margin:0">Kegiatan</label>
    <select name="id" style="max-width:420px" onchange="this.form.submit()"><?php foreach ($daftar as $d): ?><option value="<?= (int) $d['kegiatan_id'] ?>" <?= $kid === (int) $d['kegiatan_id'] ? 'selected' : '' ?>><?= e($d['nama_kegiatan']) ?> (<?= e($d['status']) ?>)</option><?php endforeach; ?></select>
    <noscript><button class="btn sm">Tampilkan</button></noscript></div></form>
  <div class="card">
    <div class="page-head" style="margin-bottom:14px"><div><h3 style="margin:0"><?= e($k['nama_kegiatan']) ?> <?= badge($k['status']) ?></h3><p class="small muted"><?= fmt_tgl($k['tanggal']) ?> · <?= (int) $k['durasi_jam'] ?> jam · <?= count($hadir) ?> volunteer hadir</p></div>
      <div class="actions">
      <?php if ($k['status'] === 'Dipublikasikan'): ?><form method="post" class="inline" onsubmit="return confirm('Tandai kegiatan ini sebagai selesai?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aksi" value="selesai"><button class="btn">Tandai selesai</button></form>
      <?php elseif ($belum): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $kid ?>"><input type="hidden" name="aksi" value="kirim"><button class="btn">Kirim sertifikat (<?= $belum ?>)</button></form><?php endif; ?></div></div>
    <?php if ($hadir): ?><div class="table-wrap"><table><tr><th>Volunteer</th><th>Check-in</th><th>Sertifikat</th></tr>
      <?php foreach ($hadir as $h): ?><tr><td><b><?= e($h['nama']) ?></b><div class="small muted"><?= e($h['email']) ?></div></td><td><?= fmt_tgl($h['waktu_check_in']) ?></td>
        <td><?php if ($h['sertifikat_id']): ?><a href="<?= e(url('sertifikat.php?id=' . $h['sertifikat_id'])) ?>"><span class="code"><?= e($h['nomor_sertifikat']) ?></span></a><?php else: ?><span class="badge wait">Belum dikirim</span><?php endif; ?></td></tr><?php endforeach; ?>
    </table></div><?php else: ?><div class="empty">Belum ada volunteer yang check-in.</div><?php endif; ?>
    <?php if ($k['status'] === 'Dipublikasikan'): ?><p class="small muted mt" style="margin-bottom:0">Sertifikat dapat dikirim setelah kegiatan ditandai selesai. Volunteer yang tidak hadir tidak menerima sertifikat.</p><?php endif; ?>
  </div><?php endif; ?>
</div>
<?php page_footer();
