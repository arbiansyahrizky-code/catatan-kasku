<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_auth();

$txId = (int) ($_GET['id'] ?? 0);
if ($txId <= 0) {
    http_response_code(400);
    exit('ID tidak valid.');
}

$stmt = db()->prepare(
    'SELECT receipt_path, receipt_original_name, receipt_mime FROM transactions WHERE id = :id LIMIT 1'
);
$stmt->execute([':id' => $txId]);
$tx = $stmt->fetch();

if (!$tx || empty($tx['receipt_path'])) {
    http_response_code(404);
    exit('Bukti transaksi tidak ditemukan.');
}

$storedPath = (string) $tx['receipt_path'];
$mime = $tx['receipt_mime'] ?: 'application/octet-stream';
if (!array_key_exists($mime, UPLOAD_ALLOWED_MIMES)) {
    $mime = 'application/octet-stream';
}

$safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', (string) ($tx['receipt_original_name'] ?: 'bukti')) ?? 'bukti';
$disposition = (isset($_GET['download']) && $_GET['download'] === '1') ? 'attachment' : 'inline';

// Mode Supabase Storage
if (str_starts_with($storedPath, 'supabase:')) {
    if (!supabase_storage_enabled()) {
        http_response_code(500);
        exit('Konfigurasi Supabase Storage belum aktif.');
    }
    $objectPath = substr($storedPath, strlen('supabase:'));
    $data = supabase_storage_download($objectPath);
    if ($data === null) {
        http_response_code(404);
        exit('File bukti tidak ditemukan di Supabase Storage.');
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . strlen($data));
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=300');
    echo $data;
    exit;
}

// Mode lokal
$cleanRel = ltrim(str_replace(['..', '\\'], ['', '/'], $storedPath), '/');
$realBase = realpath(UPLOAD_DIR);
$fullPath = realpath(UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel));

if ($realBase === false || $fullPath === false || !str_starts_with($fullPath, $realBase) || !is_file($fullPath)) {
    http_response_code(404);
    exit('File bukti tidak ditemukan di penyimpanan.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=300');

readfile($fullPath);
exit;

