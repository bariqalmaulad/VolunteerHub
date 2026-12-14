<?php require __DIR__ . '/includes/bootstrap.php';
// Volunteer.cariKegiatan() → Kegiatan.getDaftarKegiatan()
$a = $_GET;
$where = ["k.status = 'Dipublikasikan'", end_expr() . ' >= ?']; $p = [now_str()];
if (get('q') !== '') { $like = '%' . get('q') . '%'; $where[] = '(k.nama_kegiatan LIKE ? OR k.deskripsi LIKE ? OR o.nama_organisasi LIKE ?)'; array_push($p, $like, $like, $like); }
if (in_array(get('kategori'), KATEGORI, true)) { $where[] = 'k.kategori = ?'; $p[] = get('kategori'); }
if (get('lokasi') !== '') { $where[] = 'k.lokasi LIKE ?'; $p[] = '%' . get('lokasi') . '%'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', get('tanggal'))) { $where[] = 'k.tanggal >= ?'; $p[] = get('tanggal') . ' 00:00:00'; }
if (ctype_digit(get('durasi')) && get('durasi') !== '') { $where[] = 'k.durasi_jam <= ?'; $p[] = (int) get('durasi'); }
if (get('skill') !== '') { $where[] = 'k.persyaratan LIKE ?'; $p[] = '%' . get('skill') . '%'; }
$rows = qa("SELECT k.*, o.nama_organisasi,
            (SELECT COUNT(*) FROM pendaftaran d WHERE d.kegiatan_id = k.kegiatan_id AND d.status = 'Diterima') AS terisi
            FROM kegiatan k JOIN organisasi o ON o.user_id = k.organisasi_id WHERE " . implode(' AND ', $where) . ' ORDER BY k.tanggal', $p);
page_header('Cari Kegiatan', 'kegiatan'); ?>
<div class="page">
  <div class="page-head"><div><h1>Cari Kegiatan</h1><p class="muted">Temukan kegiatan volunteer yang sesuai dengan minat dan kemampuanmu.</p></div></div>
  <form class="card filter mb" method="get">
    <div class="field"><label>Kata kunci</label><input name="q" value="<?= e($a['q'] ?? '') ?>" placeholder="Nama kegiatan / organisasi"></div>
    <div class="field"><label>Kategori</label><select name="kategori"><option value="">Semua</option><?php foreach (KATEGORI as $c): ?><option <?= ($a['kategori'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Lokasi</label><input name="lokasi" value="<?= e($a['lokasi'] ?? '') ?>" placeholder="Kota"></div>
    <div class="field"><label>Mulai tanggal</label><input type="date" name="tanggal" value="<?= e($a['tanggal'] ?? '') ?>"></div>
    <div class="field"><label>Durasi maks. (jam)</label><input type="number" min="1" name="durasi" value="<?= e($a['durasi'] ?? '') ?>"></div>
    <div class="field"><label>Skill</label><input name="skill" value="<?= e($a['skill'] ?? '') ?>" placeholder="mis. mengajar"></div>
    <button class="btn">Cari</button>
  </form>
  <?php if ($rows): ?><div class="grid"><?php foreach ($rows as $k) render_kcard($k); ?></div>
  <?php else: ?><div class="card empty"><h3>Kegiatan tidak ditemukan</h3><p>Coba ubah kata kunci atau filter pencarian Anda.</p><a class="btn ghost sm" href="<?= e(url('kegiatan.php')) ?>">Reset filter</a></div><?php endif; ?>
</div>
<?php page_footer();
