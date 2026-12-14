<?php
require_once __DIR__ . '/../config.php';
date_default_timezone_set(APP_TZ);

// Path URL aplikasi relatif terhadap document root (mis. "/volunteerhub" di htdocs XAMPP, atau "" bila di root).
$__root = realpath(dirname(__DIR__)); $__doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$__base = ($__root && $__doc && strpos($__root, $__doc) === 0) ? substr($__root, strlen($__doc)) : '';
define('BASE_PATH', rtrim(str_replace('\\', '/', $__base), '/'));

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/qr.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !defined('SKIP_CSRF')) csrf_check();
