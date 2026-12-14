<?php require __DIR__ . '/includes/bootstrap.php';
if ($u = me()) redirect(home_for($u));
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {            // User.login()
    $email = strtolower(post('email'));
    $row = q1('SELECT * FROM `user` WHERE email = ?', [$email]);
    if (!$row || !password_verify($_POST['password'] ?? '', $row['password_hash'])) {
        flash('Email atau password salah.', 'error');
    } else {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $row['user_id'];
        $next = (string) ($_GET['next'] ?? '');
        if ($next !== '' && $next[0] === '/' && strpos($next, '//') !== 0 && strpos($next, "\n") === false) redirect($next);
        redirect(home_for($row));
    }
}
page_header('Masuk'); ?>
<div class="page"><div class="container narrow" style="padding:0"><div class="card">
  <h1>Masuk</h1><p class="muted">Selamat datang kembali di VolunteerHub.</p>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= e($email) ?>" required autofocus></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required></div>
    <button class="btn block">Masuk</button></form>
  <p class="small muted mt" style="margin-bottom:0">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Registrasi</a></p>
</div></div></div>
<?php page_footer();
