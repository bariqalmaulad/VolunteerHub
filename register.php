<?php require __DIR__ . '/includes/bootstrap.php';
if ($u = me()) redirect(home_for($u));
$role = in_array($_REQUEST['role'] ?? '', ['volunteer', 'organisasi'], true) ? $_REQUEST['role'] : 'volunteer';
$f = $_POST;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // User.registrasi() + User.validasiData()
    $nama = post('nama'); $email = strtolower(post('email')); $pw = $_POST['password'] ?? ''; $err = null;
    if ($nama === '' || $email === '' || $pw === '') $err = 'Data wajib belum lengkap.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif (strlen($pw) < 6) $err = 'Password minimal 6 karakter.';
    elseif ($role === 'organisasi' && post('nama_organisasi') === '') $err = 'Nama organisasi wajib diisi.';
    elseif (q1('SELECT 1 x FROM `user` WHERE email = ?', [$email])) $err = 'Email sudah terdaftar.';
    if ($err) flash($err, 'error');
    else {
        $pdo = db(); $pdo->beginTransaction();
        $uid = ex_id('INSERT INTO `user` (nama, email, password_hash, role, created_at) VALUES (?,?,?,?,?)',
                     [$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role, now_str()]);
        if ($role === 'volunteer') {
            ex("INSERT INTO volunteer (user_id, domisili, skill, minat, bio) VALUES (?,?,'','','')", [$uid, post('domisili')]);
            ex('INSERT INTO riwayat_kontribusi (volunteer_id) VALUES (?)', [$uid]);
        } else {
            ex("INSERT INTO organisasi (user_id, nama_organisasi, deskripsi, alamat, status_verifikasi) VALUES (?,?,?,?,'Menunggu')",
               [$uid, post('nama_organisasi'), post('deskripsi'), post('alamat')]);
        }
        $pdo->commit();
        flash('Akun berhasil dibuat. Silakan login.' . ($role === 'organisasi' ? ' Akun organisasi perlu diverifikasi admin sebelum dapat membuat kegiatan.' : ''), 'ok');
        redirect('login.php');
    }
}
page_header('Registrasi'); ?>
<div class="page"><div class="container" style="padding:0;max-width:560px"><div class="card">
  <h1>Buat akun</h1><p class="muted">Pilih peran Anda di VolunteerHub.</p>
  <div class="seg"><a href="?role=volunteer" class="<?= $role === 'volunteer' ? 'on' : '' ?>">Volunteer</a><a href="?role=organisasi" class="<?= $role === 'organisasi' ? 'on' : '' ?>">Organisasi</a></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="role" value="<?= e($role) ?>">
    <div class="field"><label><?= $role === 'volunteer' ? 'Nama lengkap' : 'Nama penanggung jawab' ?></label><input name="nama" value="<?= e($f['nama'] ?? '') ?>" required></div>
    <div class="row">
      <div class="field"><label>Email</label><input name="email" type="email" value="<?= e($f['email'] ?? '') ?>" required></div>
      <div class="field"><label>Password</label><input name="password" type="password" minlength="6" required><div class="hint">Minimal 6 karakter</div></div>
    </div>
    <?php if ($role === 'volunteer'): ?>
      <div class="field"><label>Domisili</label><input name="domisili" value="<?= e($f['domisili'] ?? '') ?>" placeholder="Kota tempat tinggal"></div>
    <?php else: ?>
      <div class="field"><label>Nama organisasi</label><input name="nama_organisasi" value="<?= e($f['nama_organisasi'] ?? '') ?>" required></div>
      <div class="field"><label>Deskripsi</label><textarea name="deskripsi"><?= e($f['deskripsi'] ?? '') ?></textarea></div>
      <div class="field"><label>Alamat</label><input name="alamat" value="<?= e($f['alamat'] ?? '') ?>"></div>
      <p class="small muted">Akun organisasi akan berstatus <b>Menunggu</b> hingga diverifikasi admin.</p>
    <?php endif; ?>
    <button class="btn block">Daftar</button></form>
  <p class="small muted mt" style="margin-bottom:0">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
</div></div></div>
<?php page_footer();
