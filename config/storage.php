<?php
declare(strict_types=1);

/**
 * Integrasi Supabase Storage (Private Bucket) via REST API.
 * Aktif otomatis apabila SUPABASE_URL dan SUPABASE_SERVICE_ROLE_KEY diisi.
 * Jika tidak diisi (mode lokal XAMPP/Laragon), aplikasi memakai uploads/receipts/.
 */

function supabase_storage_enabled(): bool
{
    $url = trim((string) getenv('SUPABASE_URL'));
    $key = trim((string) (getenv('SUPABASE_SERVICE_ROLE_KEY') ?: getenv('SUPABASE_SECRET_KEY')));
    return $url !== '' && $key !== '';
}

function supabase_storage_config(): array
{
    return [
        'url' => rtrim(trim((string) getenv('SUPABASE_URL')), '/'),
        'key' => trim((string) (getenv('SUPABASE_SERVICE_ROLE_KEY') ?: getenv('SUPABASE_SECRET_KEY'))),
        'bucket' => trim((string) (getenv('SUPABASE_STORAGE_BUCKET') ?: 'receipts')),
    ];
}

function supabase_storage_upload(string $tmpFilePath, string $objectPath, string $mime): void
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('Ekstensi cURL diperlukan untuk upload ke Supabase Storage.');
    }

    $cfg = supabase_storage_config();
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($objectPath, '/'))));
    $endpoint = $cfg['url'] . '/storage/v1/object/' . rawurlencode($cfg['bucket']) . '/' . $encodedPath;

    $fileData = file_get_contents($tmpFilePath);
    if ($fileData === false) {
        throw new RuntimeException('Gagal membaca file sementara bukti transaksi.');
    }

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $fileData,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $cfg['key'],
            'apikey: ' . $cfg['key'],
            'Content-Type: ' . $mime,
            'x-upsert: false',
        ],
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('[SUPABASE STORAGE UPLOAD ERROR] HTTP ' . $status . ' ' . $curlErr . ' ' . (string) $response);
        throw new RuntimeException('Gagal mengunggah bukti ke Supabase Storage (HTTP ' . $status . '). Pastikan bucket "' . $cfg['bucket'] . '" sudah dibuat.');
    }
}

/**
 * Mengunduh isi file dari Supabase Storage untuk diteruskan via endpoint terautentikasi.
 */
function supabase_storage_download(string $objectPath): ?string
{
    if (!function_exists('curl_init')) {
        return null;
    }

    $cfg = supabase_storage_config();
    $encodedPath = implode('/', array_map('rawurlencode', explode('/', ltrim($objectPath, '/'))));
    $endpoint = $cfg['url'] . '/storage/v1/object/authenticated/' . rawurlencode($cfg['bucket']) . '/' . $encodedPath;

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $cfg['key'],
            'apikey: ' . $cfg['key'],
        ],
    ]);
    $response = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $status < 200 || $status >= 300) {
        error_log('[SUPABASE STORAGE DOWNLOAD ERROR] HTTP ' . $status);
        return null;
    }

    return (string) $response;
}

function supabase_storage_delete(string $objectPath): void
{
    if (!function_exists('curl_init')) {
        return;
    }

    $cfg = supabase_storage_config();
    $endpoint = $cfg['url'] . '/storage/v1/object/' . rawurlencode($cfg['bucket']);
    $payload = json_encode(['prefixes' => [ltrim($objectPath, '/')]]);

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $cfg['key'],
            'apikey: ' . $cfg['key'],
            'Content-Type: application/json',
        ],
    ]);
    curl_exec($ch);
    curl_close($ch);
}

