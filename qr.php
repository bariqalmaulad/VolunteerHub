<?php require __DIR__ . '/includes/bootstrap.php';
$u = require_role('organisasi', 'admin');
$k = q1('SELECT * FROM kegiatan WHERE kegiatan_id = ?', [(int) get('id')]);
if (!$k) not_found();
if ($u['role'] === 'organisasi' && (int) $k['organisasi_id'] !== (int) $u['user_id']) { http_response_code(403); error_page(403, 'Anda tidak memiliki akses ke QR ini.'); }
header('Content-Type: image/svg+xml'); header('Cache-Control: no-store');
echo QrCode::svg(checkin_url($k['kode_qr']));
