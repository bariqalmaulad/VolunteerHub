<?php
// ===== Konfigurasi VolunteerHub =====
// Default sesuai XAMPP: MySQL di localhost, user root, tanpa password.
define('DB_DRIVER', getenv('VH_DB_DRIVER') ?: 'mysql');      // 'mysql' (XAMPP) atau 'sqlite' (tanpa server DB)
define('DB_HOST',   '127.0.0.1:3307');
define('DB_NAME',   'volunteerhub');
define('DB_USER',   'root');
define('DB_PASS',   '');
define('DB_SQLITE', getenv('VH_SQLITE') ?: __DIR__ . '/database/volunteerhub.sqlite');
define('APP_TZ',    'Asia/Jakarta');
