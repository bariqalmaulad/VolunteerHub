<?php require __DIR__ . '/includes/bootstrap.php';
$u = require_role();
$s = q1("SELECT s.*, k.nama_kegiatan, k.tanggal, k.durasi_jam, k.lokasi, k.organisasi_id, o.nama_organisasi, p.volunteer_id, v.nama AS nama_volunteer
         FROM sertifikat s JOIN pendaftaran p ON p.pendaftaran_id = s.pendaftaran_id JOIN kegiatan k ON k.kegiatan_id = p.kegiatan_id
         JOIN organisasi o ON o.user_id = k.organisasi_id JOIN `user` v ON v.user_id = p.volunteer_id WHERE s.sertifikat_id = ?", [(int) get('id')]);
if (!$s) not_found();
if (!in_array((int) $u['user_id'], [(int) $s['volunteer_id'], (int) $s['organisasi_id']], true) && $u['role'] !== 'admin') { http_response_code(403); error_page(403, 'Anda tidak memiliki akses ke sertifikat ini.'); }
page_header('Sertifikat'); ?>
<div class="page"><div class="container" style="padding:0">
  <div class="actions noprint mb"><button class="btn" onclick="window.print()">Cetak / Simpan PDF</button><a class="btn ghost" href="javascript:history.back()">Kembali</a></div>
  <div class="cert"><p class="muted" style="letter-spacing:.2em;text-transform:uppercase;font-size:.8rem">VolunteerHub</p>
    <h1>Sertifikat Partisipasi</h1><p class="muted">Diberikan kepada</p><div class="name"><?= e($s['nama_volunteer']) ?></div>
    <p>atas partisipasinya sebagai volunteer dalam kegiatan<br><b style="font-size:1.2rem;color:var(--blue-900)"><?= e($s['nama_kegiatan']) ?></b></p>
    <p class="muted"><?= fmt_tgl($s['tanggal'], false) ?> · <?= e($s['lokasi']) ?> · <?= (int) $s['durasi_jam'] ?> jam kontribusi<br>Diselenggarakan oleh <?= e($s['nama_organisasi']) ?></p>
    <p class="small muted" style="margin-top:32px">No. <span class="code"><?= e($s['nomor_sertifikat']) ?></span> · Terbit <?= fmt_tgl($s['tanggal_terbit'], false) ?></p></div>
</div></div>
<?php page_footer();
