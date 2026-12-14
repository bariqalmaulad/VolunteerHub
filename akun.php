<?php require __DIR__ . '/includes/bootstrap.php';
$u = require_role('volunteer'); $uid = (int) $u['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // User.ubahProfil() / Volunteer.kelolaAkun()
    if (post('nama') === '' || strlen(post('bio')) > 500) flash('Data profil tidak valid. Nama wajib diisi dan bio maksimal 500 karakter.', 'error');
    else {
        ex('UPDATE `user` SET nama = ? WHERE user_id = ?', [post('nama'), $uid]);
        ex('UPDATE volunteer SET domisili = ?, skill = ?, minat = ?, bio = ? WHERE user_id = ?', [post('domisili'), post('skill'), post('minat'), post('bio'), $uid]);
        flash('Profil berhasil disimpan.', 'ok');
    }
    redirect('akun.php#profil');
}
perbarui_riwayat($uid);
$prof = q1('SELECT * FROM volunteer WHERE user_id = ?', [$uid]);                 // User.getProfil()
$riw = q1('SELECT * FROM riwayat_kontribusi WHERE volunteer_id = ?', [$uid]);   // RiwayatKontribusi.getRiwayat()
$regs = qa("SELECT p.*, k.nama_kegiatan, k.tanggal, k.lokasi, k.durasi_jam, a.waktu_check_in, s.sertifikat_id, k.alasan_moderasi, k.status AS status_kegiatan
            FROM pendaftaran p JOIN kegiatan k ON k.kegiatan_id = p.kegiatan_id
            LEFT JOIN absensi a ON a.pendaftaran_id = p.pendaftaran_id LEFT JOIN sertifikat s ON s.pendaftaran_id = p.pendaftaran_id
            WHERE p.volunteer_id = ? ORDER BY p.pendaftaran_id DESC", [$uid]);  // Pendaftaran.getStatusPendaftaran()
$certs = qa("SELECT s.*, k.nama_kegiatan, k.durasi_jam, o.nama_organisasi FROM sertifikat s
             JOIN pendaftaran p ON p.pendaftaran_id = s.pendaftaran_id JOIN kegiatan k ON k.kegiatan_id = p.kegiatan_id
             JOIN organisasi o ON o.user_id = k.organisasi_id WHERE p.volunteer_id = ? ORDER BY s.sertifikat_id DESC", [$uid]);  // Sertifikat.getSertifikat()
page_header('Akun Saya', 'akun'); ?>
<div class="page">
  <div class="page-head"><div><h1>Akun Saya</h1><p class="muted"><?= e($u['nama']) ?> · <?= e($u['email']) ?></p></div></div>
  <div class="stats mb">
    <div class="stat"><b><?= (int) $riw['jumlah_kegiatan'] ?></b><span>Kegiatan diikuti</span></div>
    <div class="stat"><b><?= (int) $riw['total_jam'] ?></b><span>Total jam kontribusi</span></div>
    <div class="stat"><b><?= (int) $riw['jumlah_sertifikat'] ?></b><span>Sertifikat</span></div>
  </div>
  <div class="tabs"><a href="#status" class="on" data-tab="status">Status Pendaftaran</a><a href="#sertifikat" data-tab="sertifikat">Sertifikat</a><a href="#profil" data-tab="profil">Profil</a></div>
  <section id="status" data-pane><div class="card">
  <?php if ($regs): ?><div class="table-wrap"><table>
    <tr><th>Kegiatan</th><th>Jadwal</th><th>Pendaftaran</th><th>Kehadiran</th><th></th></tr>
    <?php foreach ($regs as $r): ?><tr>
      <td><a href="<?= e(url('kegiatan_detail.php?id=' . $r['kegiatan_id'])) ?>"><b><?= e($r['nama_kegiatan']) ?></b></a><div class="small muted"><?= e($r['lokasi']) ?></div></td>
      <td><?= fmt_tgl($r['tanggal']) ?><div class="small muted"><?= (int) $r['durasi_jam'] ?> jam</div></td>
      <td><?= badge($r['status']) ?><?php if (in_array($r['status_kegiatan'], ['Nonaktif'], true)): ?><div class="small muted">Kegiatan dinonaktifkan</div><?php endif; ?></td>
      <td><?php if ($r['waktu_check_in']): ?><span class="badge ok">Hadir</span><div class="small muted"><?= fmt_tgl($r['waktu_check_in']) ?></div><?php else: ?><span class="muted">–</span><?php endif; ?></td>
      <td class="right"><?php if ($r['sertifikat_id']): ?><a class="btn ghost sm" href="<?= e(url('sertifikat.php?id=' . $r['sertifikat_id'])) ?>">Sertifikat</a><?php endif; ?></td></tr><?php endforeach; ?>
  </table></div><?php else: ?><div class="empty">Belum ada pendaftaran. <a href="<?= e(url('kegiatan.php')) ?>">Cari kegiatan</a> untuk memulai.</div><?php endif; ?>
  </div></section>
  <section id="sertifikat" data-pane hidden><div class="card">
  <?php if ($certs): ?><div class="table-wrap"><table>
    <tr><th>No. Sertifikat</th><th>Kegiatan</th><th>Penyelenggara</th><th>Terbit</th><th></th></tr>
    <?php foreach ($certs as $c): ?><tr><td><span class="code"><?= e($c['nomor_sertifikat']) ?></span></td>
      <td><b><?= e($c['nama_kegiatan']) ?></b><div class="small muted"><?= (int) $c['durasi_jam'] ?> jam</div></td><td><?= e($c['nama_organisasi']) ?></td>
      <td><?= fmt_tgl($c['tanggal_terbit'], false) ?></td><td class="right"><a class="btn ghost sm" href="<?= e(url('sertifikat.php?id=' . $c['sertifikat_id'])) ?>">Lihat</a></td></tr><?php endforeach; ?>
  </table></div><?php else: ?><div class="empty">Belum ada sertifikat. Sertifikat dikirim organisasi setelah kegiatan selesai.</div><?php endif; ?>
  </div></section>
  <section id="profil" data-pane hidden>
    <form class="card" method="post" style="max-width:640px"><?= csrf_field() ?>
      <div class="row"><div class="field"><label>Nama</label><input name="nama" value="<?= e($u['nama']) ?>" required></div>
      <div class="field"><label>Domisili</label><input name="domisili" value="<?= e($prof['domisili']) ?>"></div></div>
      <div class="field"><label>Skill</label><input name="skill" value="<?= e($prof['skill']) ?>" placeholder="mis. mengajar, fotografi, P3K"><div class="hint">Pisahkan dengan koma</div></div>
      <div class="field"><label>Minat</label><input name="minat" value="<?= e($prof['minat']) ?>" placeholder="mis. pendidikan, lingkungan"></div>
      <div class="field"><label>Bio</label><textarea name="bio" maxlength="500"><?= e($prof['bio']) ?></textarea></div>
      <button class="btn">Simpan profil</button></form>
  </section>
</div>
<?php page_footer('<script>(function(){var t=document.querySelectorAll("[data-tab]"),p=document.querySelectorAll("[data-pane]");
function s(n){t.forEach(function(x){x.classList.toggle("on",x.dataset.tab===n)});p.forEach(function(x){x.hidden=x.id!==n})}
t.forEach(function(x){x.addEventListener("click",function(e){e.preventDefault();history.replaceState(null,"","#"+x.dataset.tab);s(x.dataset.tab)})});
var h=location.hash.slice(1);if(document.getElementById(h))s(h)})();</script>');
