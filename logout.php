<?php require __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_SESSION = []; session_regenerate_id(true); flash('Anda telah keluar.', 'info'); }  // User.logout()
redirect('index.php');
