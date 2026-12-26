<?php
declare(strict_types=1);

/**
 * Helper Umum: Escaping XSS, Presisi Angka (Sen/Integer & BCMath),
 * Format Rupiah, Tanggal WIB, CSRF Token, Toast Flash, Masking Rekening, Upload.
 */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $path): never
{
    $target = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

// =====================================================================
// CSRF PROTECTION
// =====================================================================

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    return is_string($token) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function require_post_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
    }
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        flash('error', 'Sesi keamanan (CSRF token) tidak valid atau kedaluwarsa. Silakan coba lagi.');
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        if ($ref !== '' && str_starts_with($ref, 'http')) {
            header('Location: ' . $ref);
            exit;
        }
        redirect('index.php');
    }
}

// =====================================================================
// FLASH / TOAST NOTIFICATIONS
// =====================================================================

function flash(string $type, string $message): void
{
    if (!isset($_SESSION['_flashes']) || !is_array($_SESSION['_flashes'])) {
        $_SESSION['_flashes'] = [];
    }
    $_SESSION['_flashes'][] = [
        'type' => in_array($type, ['success', 'error', 'warning', 'info'], true) ? $type : 'info',
        'message' => $message,
    ];
}

function pop_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

// =====================================================================
// PRESISI ANGKA AMAN (MENGHINDARI MASALAH FLOATING-POINT)
// Semua nominal disimpan sebagai DECIMAL(15,2) di MySQL dan diolah
// dalam satuan sen (integer 64-bit) atau BCMath di PHP.
// =====================================================================

/**
 * Mengubah input nominal format Indonesia (mis. "1.500.000,50" atau "1500000")
 * maupun format standar ("1500000.50") menjadi satuan sen (int).
 * Mengembalikan null jika format tidak valid atau melewati batas DECIMAL(15,2).
 */
function parse_money_to_cents(string|int|float $raw, bool $allowZero = false, bool $allowNegative = false): ?int
{
    $str = trim((string) $raw);
    if ($str === '') {
        return null;
    }

    // Hapus simbol Rp dan spasi
    $str = preg_replace('/[Rp\s\x{00A0}]/iu', '', $str) ?? '';
    if ($str === '') {
        return null;
    }

    $negative = false;
    if (str_starts_with($str, '-')) {
        if (!$allowNegative) {
            return null;
        }
        $negative = true;
        $str = substr($str, 1);
    } elseif (str_starts_with($str, '+')) {
        $str = substr($str, 1);
    }

    // Deteksi format ribuan/desimal
    $hasComma = str_contains($str, ',');
    $hasDot = str_contains($str, '.');

    if ($hasComma && $hasDot) {
        // Pemisah terakhir adalah pemisah desimal
        if (strrpos($str, ',') > strrpos($str, '.')) {
            // Format Indonesia: 1.250.000,50
            $str = str_replace('.', '', $str);
            $str = str_replace(',', '.', $str);
        } else {
            // Format US: 1,250,000.50
            $str = str_replace(',', '', $str);
        }
    } elseif ($hasComma) {
        // Jika hanya ada koma: 1500000,50 -> desimal; jika diikuti tepat 3 digit & lebih dari satu koma -> ribuan
        if (substr_count($str, ',') > 1 || preg_match('/^\d{1,3},\d{3}$/', $str)) {
            $str = str_replace(',', '', $str);
        } else {
            $str = str_replace(',', '.', $str);
        }
    } elseif ($hasDot) {
        // Jika ada lebih dari satu titik (1.500.000) atau pola ribuan murni (\d{1,3}.\d{3})
        if (substr_count($str, '.') > 1) {
            $str = str_replace('.', '', $str);
        } elseif (preg_match('/^\d{1,3}\.\d{3}$/', $str)) {
            // Ambigu seperti "100.000" -> di konteks Rupiah selalu berarti seratus ribu
            $str = str_replace('.', '', $str);
        }
    }

    if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $str)) {
        return null;
    }

    $parts = explode('.', $str);
    $whole = $parts[0];
    $frac = isset($parts[1]) ? str_pad($parts[1], 2, '0', STR_PAD_RIGHT) : '00';

    // Batas maksimal DECIMAL(15,2): 9.999.999.999.999,99 (13 digit bulat)
    $wholeTrimmed = ltrim($whole, '0');
    if (strlen($wholeTrimmed) > 13) {
        return null;
    }

    $cents = ((int) $whole * 100) + (int) $frac;
    if ($cents === 0 && !$allowZero) {
        return null;
    }

    return $negative ? -$cents : $cents;
}

/**
 * Mengubah string decimal dari MySQL (mis. "1250000.50" atau "-5000.00") ke sen (int).
 */
function db_decimal_to_cents(string|int|float|null $val): int
{
    if ($val === null || $val === '') {
        return 0;
    }
    $str = trim((string) $val);
    $negative = false;
    if (str_starts_with($str, '-')) {
        $negative = true;
        $str = substr($str, 1);
    }
    $parts = explode('.', $str);
    $whole = (int) ($parts[0] !== '' ? $parts[0] : 0);
    $frac = isset($parts[1]) ? (int) str_pad(substr($parts[1], 0, 2), 2, '0', STR_PAD_RIGHT) : 0;
    $cents = ($whole * 100) + $frac;
    return $negative ? -$cents : $cents;
}

/**
 * Mengubah sen (int) menjadi string decimal siap simpan MySQL ("1250000.50").
 */
function cents_to_db_decimal(int $cents): string
{
    $negative = $cents < 0;
    $abs = abs($cents);
    $whole = intdiv($abs, 100);
    $frac = $abs % 100;
    return ($negative ? '-' : '') . $whole . '.' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT);
}

/**
 * Format sen (int) ke string Rupiah, mis. "Rp 1.250.000" atau "Rp 1.250.000,50".
 */
function format_rupiah_cents(int $cents, bool $withPrefix = true, bool $showZeroDecimals = false): string
{
    $negative = $cents < 0;
    $abs = abs($cents);
    $whole = intdiv($abs, 100);
    $frac = $abs % 100;

    $formattedWhole = number_format($whole, 0, ',', '.');
    $decimals = ($showZeroDecimals || $frac > 0)
        ? ',' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT)
        : '';

    $prefix = $withPrefix ? 'Rp ' : '';
    return ($negative ? '-' : '') . $prefix . $formattedWhole . $decimals;
}

function format_rupiah(string|int|float|null $dbDecimal, bool $withPrefix = true, bool $showZeroDecimals = false): string
{
    return format_rupiah_cents(db_decimal_to_cents($dbDecimal), $withPrefix, $showZeroDecimals);
}

function cents_to_float(int $cents): float
{
    return $cents / 100;
}

// =====================================================================
// FORMAT TANGGAL INDONESIA (WIB)
// =====================================================================

function indo_months(): array
{
    return [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
}

function indo_months_short(): array
{
    return [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
}

function format_date_id(?string $ymd, bool $shortMonth = true): string
{
    if ($ymd === null || $ymd === '') {
        return '-';
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($ymd, 0, 10), new DateTimeZone('Asia/Jakarta'));
    if (!$dt) {
        return e($ymd);
    }
    $months = $shortMonth ? indo_months_short() : indo_months();
    $m = (int) $dt->format('n');
    return $dt->format('d') . ' ' . ($months[$m] ?? '') . ' ' . $dt->format('Y');
}

function is_valid_date(?string $date): bool
{
    if ($date === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $date));
    return checkdate($m, $d, $y);
}

function is_valid_time(?string $time): bool
{
    if ($time === null || $time === '') {
        return true;
    }
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time);
}

function now_wib(string $format = 'Y-m-d H:i:s'): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format($format);
}

// =====================================================================
// MASKING NOMOR REKENING & UUID
// =====================================================================

function mask_account_number(?string $number): string
{
    $clean = trim((string) $number);
    if ($clean === '') {
        return 'Belum diatur';
    }
    $digitsOnly = preg_replace('/[^0-9A-Za-z]/', '', $clean) ?? '';
    $len = strlen($digitsOnly);
    if ($len <= 4) {
        return str_repeat('•', max(0, $len - 1)) . substr($digitsOnly, -1);
    }
    $last4 = substr($digitsOnly, -4);
    $masked = str_repeat('•', min(8, $len - 4)) . ' ' . $last4;
    return $masked;
}

function generate_uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

// =====================================================================
// UPLOAD BUKTI TRANSFER / STRUK AMAN
// =====================================================================

/**
 * Memproses upload bukti transaksi (JPG/PNG/PDF, max 5 MB).
 * Mengembalikan array metadata ['path', 'original_name', 'mime'] atau null jika tidak ada file.
 * Melempar RuntimeException jika file tidak valid.
 */
function handle_receipt_upload(array $file): ?array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($error !== UPLOAD_ERR_OK) {
        $msg = match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file bukti melebihi batas server.',
            UPLOAD_ERR_PARTIAL => 'File bukti hanya terunggah sebagian.',
            default => 'Terjadi kesalahan saat mengunggah file bukti.',
        };
        throw new RuntimeException($msg);
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('Ukuran file bukti maksimal 5 MB.');
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_uploaded_file($tmpName)) {
        throw new RuntimeException('Sumber file upload tidak valid.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName) ?: '';
    $allowed = UPLOAD_ALLOWED_MIMES;

    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Format file bukti harus JPG, PNG, atau PDF.');
    }

    $ext = $allowed[$mime];
    $origName = basename((string) ($file['name'] ?? ('bukti.' . $ext)));
    $origName = mb_substr($origName, 0, 200);

    $subDir = date('Y/m');
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $relativePath = $subDir . '/' . $filename;

    // Mode cloud (Vercel / Supabase Storage private bucket)
    if (supabase_storage_enabled()) {
        supabase_storage_upload($tmpName, $relativePath, $mime);
        return [
            'path' => 'supabase:' . $relativePath,
            'original_name' => $origName,
            'mime' => $mime,
        ];
    }

    // Mode lokal (XAMPP / Laragon / LAMP)
    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        throw new RuntimeException('Direktori penyimpanan bukti tidak dapat dibuat.');
    }

    $targetDir = UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir);
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        throw new RuntimeException('Subdirektori upload tidak dapat dibuat.');
    }

    $fullPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

    if (!move_uploaded_file($tmpName, $fullPath)) {
        throw new RuntimeException('Gagal menyimpan file bukti ke server.');
    }

    return [
        'path' => $relativePath,
        'original_name' => $origName,
        'mime' => $mime,
    ];
}

function delete_receipt_file(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    if (str_starts_with($relativePath, 'supabase:')) {
        if (supabase_storage_enabled()) {
            supabase_storage_delete(substr($relativePath, strlen('supabase:')));
        }
        return;
    }

    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
    $realBase = realpath(UPLOAD_DIR);
    $fullPath = realpath(UPLOAD_DIR . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean));

    if ($realBase !== false && $fullPath !== false && str_starts_with($fullPath, $realBase) && is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// =====================================================================
// CSV FORMULA INJECTION PROTECTION
// =====================================================================

function csv_safe(string|int|float|null $value): string
{
    $str = (string) ($value ?? '');
    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $str;
    }
    return $str;
}

