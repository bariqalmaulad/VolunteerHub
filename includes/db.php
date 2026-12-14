<?php
/** Koneksi PDO (MySQL untuk XAMPP; SQLite sebagai alternatif tanpa server DB). */
function db_connect(bool $withDb = true): PDO {
    if (DB_DRIVER === 'sqlite') {
        $pdo = new PDO('sqlite:' . DB_SQLITE);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = 'mysql:host=' . DB_HOST . ($withDb ? ';dbname=' . DB_NAME : '') . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = db_connect();
        } catch (PDOException $e) {
            http_response_code(500);
            echo '<!doctype html><meta charset="utf-8"><title>Database belum siap</title>'
               . '<body style="font-family:system-ui;max-width:560px;margin:60px auto;color:#0f1f3d">'
               . '<h2>Database belum siap</h2><p>Pastikan <b>MySQL</b> di XAMPP sudah Start, lalu jalankan '
               . '<a href="' . htmlspecialchars(BASE_PATH) . '/setup.php">setup.php</a> untuk membuat database.</p>'
               . '<p style="color:#5b6b88;font-size:.9em">' . htmlspecialchars($e->getMessage()) . '</p>';
            exit;
        }
    }
    return $pdo;
}

function q1(string $sql, array $p = []): ?array {
    $st = db()->prepare($sql); $st->execute($p);
    $r = $st->fetch();
    return $r === false ? null : $r;
}
function qa(string $sql, array $p = []): array {
    $st = db()->prepare($sql); $st->execute($p);
    return $st->fetchAll();
}
function ex(string $sql, array $p = []): PDOStatement {
    $st = db()->prepare($sql); $st->execute($p);
    return $st;
}
function ex_id(string $sql, array $p = []): int {
    ex($sql, $p);
    return (int) db()->lastInsertId();
}

/** Ekspresi SQL waktu selesai kegiatan (berbeda antar DBMS). */
function end_expr(string $a = 'k'): string {
    return DB_DRIVER === 'sqlite'
        ? "datetime($a.tanggal, '+' || $a.durasi_jam || ' hours')"
        : "DATE_ADD($a.tanggal, INTERVAL $a.durasi_jam HOUR)";
}

/** Memasang skema dari database/volunteerhub.sql (disesuaikan bila memakai SQLite). */
function install_schema(PDO $pdo): void {
    $sql = file_get_contents(__DIR__ . '/../database/volunteerhub.sql');
    $sql = preg_replace('/--[^\n]*/', '', $sql);
    if (DB_DRIVER === 'sqlite') {
        $sql = str_replace('INT AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/\)\s*ENGINE=[^;]*;/', ');', $sql);
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
}
