<?php
declare(strict_types=1);

/**
 * Konfigurasi Utama Aplikasi Pencatatan Keuangan
 */

// Pastikan zona waktu WIB (Asia/Jakarta)
date_default_timezone_set('Asia/Jakarta');

define('APP_NAME', 'SakuKas BRI & BTN');
define('APP_SUBTITLE', 'Catatan Keuangan Pribadi / Instansi');
define('APP_VERSION', '1.0.0');
define('APP_ROOT', dirname(__DIR__));

// Konfigurasi Upload Bukti Transaksi
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'receipts');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024); // 5 MB
define('UPLOAD_ALLOWED_MIMES', [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'application/pdf' => 'pdf',
]);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/session_handler.php';

// Konfigurasi Keamanan Session
// Di Vercel / PostgreSQL / SESSION_DRIVER=database, session disimpan di database
// agar login & CSRF tetap konsisten di lingkungan serverless/container stateless.
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    $sessionDriver = strtolower(trim((string) getenv('SESSION_DRIVER')));
    $useDbSession = ($sessionDriver === 'database')
        || ($sessionDriver === '' && (getenv('VERCEL') !== false || db_is_pgsql()));

    if ($useDbSession) {
        session_set_save_handler(new DbSessionHandler(db(), db_is_pgsql()), true);
    }

    session_name('sakukas_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Header keamanan HTTP dasar
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * Hitung base URL aplikasi secara dinamis agar bekerja di subfolder
 * (mis. http://localhost/catatan-keuangan) maupun root domain (Laragon/Nginx).
 */
function app_base_url(): string
{
    static $baseUrl = null;
    if ($baseUrl !== null) {
        return $baseUrl;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = str_replace('\\', '/', dirname($scriptName));

    // Normalisasi jika dipanggil dari subfolder auth/, actions/, exports/
    foreach (['/auth', '/actions', '/exports', '/views', '/tools'] as $sub) {
        if (str_ends_with($dir, $sub)) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }

    $dir = rtrim($dir, '/');
    $baseUrl = ($dir === '' || $dir === '.') ? '' : $dir;
    return $baseUrl;
}

function url(string $path = ''): string
{
    $base = app_base_url();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base !== '' ? $base . '/' : '/';
    }
    return ($base !== '' ? $base : '') . '/' . $clean;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/activity.php';
require_once __DIR__ . '/queries.php';
