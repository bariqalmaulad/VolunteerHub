<?php
// Installer sekali pakai: membuat database + tabel + akun admin (+ data demo opsional).
define('SKIP_CSRF', true);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/seed.php';
$log = []; $done = false; $err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (DB_DRIVER === 'mysql') {
            $root = db_connect(false);
            $root->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $log[] = 'Database "' . DB_NAME . '" siap.';
        }
        install_schema(db()); $log[] = 'Tabel berhasil dibuat.';
        $email = strtolower(post('admin_email', 'admin@volunteerhub.id')); $pw = $_POST['admin_password'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 6) throw new Exception('Email admin tidak valid atau password kurang dari 6 karakter.');
        $log[] = seed_admin($email, $pw) ? "Akun admin dibuat: $email" : 'Akun admin sudah ada (tidak diubah).';
        if (!empty($_POST['demo'])) $log[] = seed_demo() ? 'Data demo dimasukkan.' : 'Data demo sudah ada (dilewati).';
        $done = true;
    } catch (Throwable $ex) { $err = $ex->getMessage(); }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Setup · VolunteerHub</title>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>"></head><body>
<main class="container"><div class="page"><div class="container" style="padding:0;max-width:520px"><div class="card">
<h1>Setup VolunteerHub</h1>
<?php if ($done): ?>
  <?php foreach ($log as $l): ?><div class="flash ok"><?= e($l) ?></div><?php endforeach; ?>
  <p class="mt">Selesai. <b>Hapus atau ganti nama file <span class="code">setup.php</span></b> sebelum aplikasi dipakai umum.</p>
  <a class="btn block" href="<?= e(url('index.php')) ?>">Buka aplikasi</a>
<?php else: ?>
  <p class="muted">Pastikan <b>Apache</b> dan <b>MySQL</b> di XAMPP sudah <b>Start</b>. Database <span class="code" style="white-space:nowrap"><?= e(DB_NAME) ?></span> akan dibuat otomatis.</p>
  <?php if ($err): ?><div class="flash error"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <div class="field"><label>Email admin</label><input name="admin_email" type="email" value="admin@volunteerhub.id" required></div>
    <div class="field"><label>Password admin</label><input name="admin_password" type="text" value="admin123" minlength="6" required><div class="hint">Disarankan diganti.</div></div>
    <div class="field"><label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="demo" value="1" checked style="width:auto"> Isi dengan data demo (akun & kegiatan contoh)</label></div>
    <button class="btn block">Pasang database</button></form>
<?php endif; ?>
</div></div></div></main></body></html>
