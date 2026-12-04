<?php
/**
 * Konfigurasi aplikasi Jejak Hiroz
 * Default Laragon: user "root" dengan password kosong (tidak perlu diubah).
 * Untuk hosting, buat config/config.local.php (salin dari config.local.example.php).
 */
declare(strict_types=1);

// ---------- Database ----------
// Urutan prioritas: config/config.local.php  >  variabel lingkungan (DB_HOST, DB_NAME, ...)  >  bawaan Laragon.
// File config.local.php TIDAK ikut diunggah ke GitHub (lihat .gitignore), jadi aman untuk menyimpan password.
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) require $localConfig;

defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
defined('DB_PORT') || define('DB_PORT', getenv('DB_PORT') ?: '3306');
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') ?: 'db_kegiatan');
defined('DB_USER') || define('DB_USER', getenv('DB_USER') ?: 'root');
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

// ---------- Aplikasi ----------
define('APP_NAME', 'Jejak Hiroz'); // nama bawaan; bisa diubah admin lewat menu Pengaturan Tampilan
define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/kegiatan/');
define('PROFIL_DIR', ROOT_PATH . '/uploads/profil/');
define('LOGIN_DIR', ROOT_PATH . '/uploads/login/');
define('MUSIK_DIR', ROOT_PATH . '/uploads/musik/');
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // 3 MB
define('PER_PAGE', 9);

date_default_timezone_set('Asia/Jakarta');

// ---------- Session ----------
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
}

// ---------- BASE_URL otomatis (aman untuk http://localhost/kegiatan-app maupun http://kegiatan-app.test) ----------
$docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$base = '';
if ($docRoot !== '' && strncasecmp(ROOT_PATH, $docRoot, strlen($docRoot)) === 0) {
    $base = substr(ROOT_PATH, strlen($docRoot));
}
define('BASE_URL', rtrim($base, '/'));

require_once ROOT_PATH . '/includes/functions.php';
