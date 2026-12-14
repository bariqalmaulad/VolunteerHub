<?php
const KATEGORI = ['Pendidikan', 'Lingkungan', 'Kesehatan', 'Sosial', 'Kemanusiaan', 'Hewan', 'Budaya', 'Lainnya'];
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_PATH . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . (preg_match('#^(https?:)?/#', $path) ? $path : url($path))); exit; }
function now_str(): string { return date('Y-m-d H:i:s'); }
function post(string $k, string $d = ''): string { return trim((string) ($_POST[$k] ?? $d)); }
function get(string $k, string $d = ''): string { return trim((string) ($_GET[$k] ?? $d)); }

// ---- flash & csrf
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $tok = (string) ($_SESSION['_csrf'] ?? '');
    if ($tok === '' || !hash_equals($tok, (string) ($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        error_page(400, 'Token keamanan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}

// ---- format
function fmt_tgl($v, bool $time = true): string {
    if (!$v) return '-';
    $t = strtotime((string) $v);
    if (!$t) return e($v);
    $s = date('j', $t) . ' ' . BULAN[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $time ? $s . ', ' . date('H:i', $t) : $s;
}
/** Nilai untuk <input type="datetime-local"> dari DATETIME. */
function dt_input($v): string { return $v ? date('Y-m-d\TH:i', strtotime((string) $v)) : ''; }
/** Nilai DATETIME dari input datetime-local (null bila tidak valid). */
function dt_from_input(string $v): ?string {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $v);
    return ($d && $d->format('Y-m-d\TH:i') === $v) ? $d->format('Y-m-d H:i:00') : null;
}
function chips(?string $csv): array { return array_values(array_filter(array_map('trim', preg_split('/[,\n]/', (string) $csv)))); }
function badge_class(string $s): string {
    return ['Dipublikasikan' => 'ok', 'Diterima' => 'ok', 'Terverifikasi' => 'ok', 'Hadir' => 'ok', 'Selesai' => 'muted',
            'Menunggu Verifikasi' => 'wait', 'Menunggu Moderasi' => 'wait', 'Menunggu' => 'wait',
            'Ditolak' => 'bad', 'Nonaktif' => 'bad'][$s] ?? 'muted';
}
function badge(string $s): string { return '<span class="badge ' . badge_class($s) . '">' . e($s) . '</span>'; }

// ---- auth
function me(): ?array {
    static $u = false;
    if ($u === false) {
        $u = null;
        if (!empty($_SESSION['uid'])) {
            $u = q1('SELECT u.*, o.nama_organisasi, o.status_verifikasi, o.alasan_penolakan FROM `user` u
                     LEFT JOIN organisasi o ON o.user_id = u.user_id WHERE u.user_id = ?', [$_SESSION['uid']]);
            if (!$u) unset($_SESSION['uid']);
        }
    }
    return $u;
}
function require_role(string ...$roles): array {
    $u = me();
    if (!$u) {
        flash('Silakan login terlebih dahulu.', 'info');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); error_page(403, 'Anda tidak memiliki akses ke halaman ini.'); }
    return $u;
}
function home_for(array $u): string { return ['volunteer' => 'kegiatan.php', 'organisasi' => 'org/index.php', 'admin' => 'admin/index.php'][$u['role']]; }
function not_found(): never { http_response_code(404); error_page(404, 'Halaman yang Anda cari tidak ditemukan.'); }
function error_page(int $code, string $msg): never {
    page_header('Error ' . $code);
    echo '<div class="page"><div class="card empty" style="max-width:520px;margin:40px auto"><h1>' . $code . '</h1><p>' . e($msg)
       . '</p><a class="btn" href="' . e(url('index.php')) . '">Kembali ke beranda</a></div></div>';
    page_footer(); exit;
}
