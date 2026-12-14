<?php
function page_header(string $title, string $active = ''): void {
    $u = me(); $nav = [];
    if ($u && $u['role'] === 'volunteer') $nav = ['kegiatan' => ['Cari Kegiatan', 'kegiatan.php'], 'checkin' => ['Check-in', 'checkin.php'], 'akun' => ['Akun Saya', 'akun.php']];
    elseif ($u && $u['role'] === 'organisasi') $nav = ['org' => ['Kegiatan Saya', 'org/index.php'], 'pendaftar' => ['Pendaftar', 'org/pendaftar.php'], 'sertifikat' => ['Sertifikat', 'org/sertifikat.php']];
    elseif ($u && $u['role'] === 'admin') $nav = ['admin' => ['Panel Admin', 'admin/index.php']];
    else $nav = ['kegiatan' => ['Cari Kegiatan', 'kegiatan.php']];
    ?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> · VolunteerHub</title>
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%232563eb'/%3E%3Cpath d='M16 24s-7-4.4-7-9.5A4 4 0 0 1 16 12a4 4 0 0 1 7 2.5C23 19.6 16 24 16 24z' fill='%23fff'/%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>"></head>
<body>
<nav class="nav"><div class="container">
  <a class="brand" href="<?= e(url('index.php')) ?>"><span class="logo"><svg viewBox="0 0 24 24"><path d="M12 21s-8-5-8-11a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 6-8 11-8 11z"/></svg></span>VolunteerHub</a>
  <div class="nav-links"><?php foreach ($nav as $k => [$label, $href]): ?><a href="<?= e(url($href)) ?>" class="<?= $active === $k ? 'active' : '' ?>"><?= e($label) ?></a><?php endforeach; ?></div>
  <div class="nav-right">
  <?php if ($u): ?><span class="who"><?= e($u['nama_organisasi'] ?: $u['nama']) ?></span>
    <form method="post" action="<?= e(url('logout.php')) ?>" class="inline"><?= csrf_field() ?><button class="btn ghost sm">Keluar</button></form>
  <?php else: ?><a class="btn ghost sm" href="<?= e(url('login.php')) ?>">Masuk</a><a class="btn sm" href="<?= e(url('register.php')) ?>">Daftar</a><?php endif; ?>
  </div>
</div></nav>
<main class="container">
<?php foreach ($_SESSION['flash'] ?? [] as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
<?php }

function page_footer(string $extraScripts = ''): void { ?>
</main>
<footer><div class="container">VolunteerHub · Platform yang mempertemukan organisasi sosial dengan volunteer.</div></footer>
<?= $extraScripts ?>
</body></html>
<?php }
