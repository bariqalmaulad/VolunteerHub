<?php require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipe = post('tipe'); $id = (int) post('id'); $aksi = post('aksi'); $alasan = post('alasan');
    if ($tipe === 'org' && in_array($aksi, ['verifikasi', 'tolak'], true) && q1('SELECT 1 x FROM organisasi WHERE user_id = ?', [$id])) {   // Admin.verifikasiOrganisasi() → Organisasi.updateStatusVerifikasi()
        if ($aksi === 'tolak' && $alasan === '') flash('Sertakan alasan penolakan.', 'error');
        else {
            ex('UPDATE organisasi SET status_verifikasi = ?, alasan_penolakan = ? WHERE user_id = ?', [$aksi === 'verifikasi' ? 'Terverifikasi' : 'Ditolak', $aksi === 'verifikasi' ? '' : $alasan, $id]);
            flash('Status verifikasi organisasi diperbarui. Organisasi dapat melihatnya di dashboard-nya.', 'ok');
        }
        redirect('admin/index.php?tab=org');
    }
    if ($tipe === 'keg' && in_array($aksi, ['setujui', 'tolak', 'nonaktifkan'], true) && ($k = q1('SELECT * FROM kegiatan WHERE kegiatan_id = ?', [$id]))) {   // Admin.moderasiKegiatan() → Kegiatan.updateStatus()
        if ($k['status'] === 'Selesai') flash('Kegiatan yang sudah selesai tidak dapat dimoderasi.', 'error');
        elseif ($aksi !== 'setujui' && $alasan === '') flash('Sertakan alasan.', 'error');
        else {
            $status = ['setujui' => 'Dipublikasikan', 'tolak' => 'Ditolak', 'nonaktifkan' => 'Nonaktif'][$aksi];
            ex('UPDATE kegiatan SET status = ?, alasan_moderasi = ? WHERE kegiatan_id = ?', [$status, $aksi === 'setujui' ? '' : $alasan, $id]);
            flash('Kegiatan ' . strtolower($status) . '.', 'ok');
        }
        redirect('admin/index.php?tab=keg');
    }
    not_found();
}
$tab = get('tab') === 'keg' ? 'keg' : 'org';
$orgs = qa("SELECT o.*, u.email, u.nama FROM organisasi o JOIN `user` u ON u.user_id = o.user_id
            ORDER BY CASE o.status_verifikasi WHEN 'Menunggu' THEN 0 ELSE 1 END, u.created_at DESC");               // Organisasi.getOrganisasiMenunggu()
$keg = qa("SELECT k.*, o.nama_organisasi FROM kegiatan k JOIN organisasi o ON o.user_id = k.organisasi_id
           ORDER BY CASE k.status WHEN 'Menunggu Moderasi' THEN 0 WHEN 'Dipublikasikan' THEN 1 ELSE 2 END, k.tanggal DESC");   // Kegiatan.getKegiatanModerasi()
$nOrg = count(array_filter($orgs, fn($o) => $o['status_verifikasi'] === 'Menunggu'));
$nKeg = count(array_filter($keg, fn($k) => $k['status'] === 'Menunggu Moderasi'));
function admin_btn(string $tipe, int $id, string $aksi, string $label, string $cls = 'btn sm'): void { ?>
  <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= $tipe ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="<?= $aksi ?>"><button class="<?= $cls ?>"><?= $label ?></button></form>
<?php }
function admin_reject(string $tipe, int $id, string $aksi, string $label, string $ph): void { ?>
  <details class="reject"><summary class="btn danger sm"><?= $label ?></summary>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= $tipe ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="<?= $aksi ?>"><input name="alasan" placeholder="<?= e($ph) ?>" required><button class="btn sm">Kirim</button></form></details>
<?php }
page_header('Panel Admin', 'admin'); ?>
<div class="page"><h1>Panel Admin</h1>
  <div class="tabs"><a href="?tab=org" class="<?= $tab === 'org' ? 'on' : '' ?>">Verifikasi Organisasi (<?= $nOrg ?>)</a><a href="?tab=keg" class="<?= $tab === 'keg' ? 'on' : '' ?>">Moderasi Kegiatan (<?= $nKeg ?>)</a></div>
  <div class="card">
  <?php if ($tab === 'org'): if ($orgs): ?><div class="table-wrap"><table><tr><th>Organisasi</th><th>Kontak</th><th>Alamat</th><th>Status</th><th></th></tr>
    <?php foreach ($orgs as $o): ?><tr><td><b><?= e($o['nama_organisasi']) ?></b><div class="small muted" style="max-width:300px"><?= e($o['deskripsi']) ?></div></td>
      <td><?= e($o['nama']) ?><div class="small muted"><?= e($o['email']) ?></div></td><td><?= e($o['alamat'] ?: '–') ?></td>
      <td><?= badge($o['status_verifikasi']) ?><?php if ($o['alasan_penolakan']): ?><div class="small muted"><?= e($o['alasan_penolakan']) ?></div><?php endif; ?></td>
      <td class="right"><div class="actions" style="justify-content:flex-end;flex-wrap:nowrap">
        <?php if ($o['status_verifikasi'] !== 'Terverifikasi') admin_btn('org', (int) $o['user_id'], 'verifikasi', 'Verifikasi');
              if ($o['status_verifikasi'] !== 'Ditolak') admin_reject('org', (int) $o['user_id'], 'tolak', 'Tolak', 'Alasan penolakan'); ?></div></td></tr><?php endforeach; ?>
    </table></div><?php else: ?><div class="empty">Belum ada organisasi.</div><?php endif; ?>
  <?php else: if ($keg): ?><div class="table-wrap"><table><tr><th>Kegiatan</th><th>Penyelenggara</th><th>Jadwal</th><th>Status</th><th></th></tr>
    <?php foreach ($keg as $k): ?><tr><td><a href="<?= e(url('kegiatan_detail.php?id=' . $k['kegiatan_id'])) ?>"><b><?= e($k['nama_kegiatan']) ?></b></a><div class="small muted"><?= e($k['kategori']) ?> · <?= e($k['lokasi']) ?> · kuota <?= (int) $k['kuota'] ?></div></td>
      <td><?= e($k['nama_organisasi']) ?></td><td><?= fmt_tgl($k['tanggal']) ?></td>
      <td><?= badge($k['status']) ?><?php if ($k['alasan_moderasi']): ?><div class="small muted"><?= e($k['alasan_moderasi']) ?></div><?php endif; ?></td>
      <td class="right"><div class="actions" style="justify-content:flex-end;flex-wrap:nowrap">
        <?php if (in_array($k['status'], ['Menunggu Moderasi', 'Ditolak', 'Nonaktif'], true)) admin_btn('keg', (int) $k['kegiatan_id'], 'setujui', 'Setujui');
              if ($k['status'] === 'Menunggu Moderasi') admin_reject('keg', (int) $k['kegiatan_id'], 'tolak', 'Tolak', 'Alasan penolakan');
              if ($k['status'] === 'Dipublikasikan') admin_reject('keg', (int) $k['kegiatan_id'], 'nonaktifkan', 'Nonaktifkan', 'Alasan'); ?></div></td></tr><?php endforeach; ?>
    </table></div><?php else: ?><div class="empty">Belum ada kegiatan.</div><?php endif; endif; ?>
  </div></div>
<?php page_footer();
