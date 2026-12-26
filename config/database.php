<?php
declare(strict_types=1);

/**
 * Koneksi Database PDO Multi-Driver:
 * - MySQL / MariaDB (lokal Laragon / XAMPP / LAMP)
 * - PostgreSQL / Supabase (production Vercel / Cloud)
 *
 * Prioritas konfigurasi:
 * 1. DATABASE_URL (contoh Supabase: postgresql://postgres.ref:pass@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres?sslmode=require)
 * 2. Variabel lingkungan individual (DB_DRIVER, DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_SSLMODE)
 * 3. Default lokal XAMPP/Laragon (mysql @ 127.0.0.1:3306, db: catatan_keuangan, user: root)
 */

function db_config(): array
{
    static $cfg = null;
    if ($cfg !== null) {
        return $cfg;
    }

    $databaseUrl = trim((string) (getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '')));
    if ($databaseUrl !== '') {
        $parts = parse_url($databaseUrl);
        if ($parts !== false && isset($parts['scheme'], $parts['host'])) {
            $scheme = strtolower($parts['scheme']);
            $driver = ($scheme === 'postgres' || $scheme === 'postgresql' || $scheme === 'pgsql') ? 'pgsql' : 'mysql';
            $query = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $query);
            }
            $cfg = [
                'driver' => $driver,
                'host' => $parts['host'],
                'port' => (string) ($parts['port'] ?? ($driver === 'pgsql' ? '5432' : '3306')),
                'name' => ltrim((string) ($parts['path'] ?? ($driver === 'pgsql' ? '/postgres' : '/catatan_keuangan')), '/'),
                'user' => isset($parts['user']) ? urldecode($parts['user']) : '',
                'pass' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
                'sslmode' => (string) ($query['sslmode'] ?? getenv('DB_SSLMODE') ?: 'require'),
            ];
            return $cfg;
        }
    }

    $driver = strtolower(trim((string) (getenv('DB_DRIVER') ?: 'mysql')));
    if ($driver === 'postgres' || $driver === 'postgresql') {
        $driver = 'pgsql';
    }
    if (!in_array($driver, ['mysql', 'pgsql'], true)) {
        $driver = 'mysql';
    }

    $cfg = [
        'driver' => $driver,
        'host' => (string) (getenv('DB_HOST') ?: '127.0.0.1'),
        'port' => (string) (getenv('DB_PORT') ?: ($driver === 'pgsql' ? '5432' : '3306')),
        'name' => (string) (getenv('DB_NAME') ?: ($driver === 'pgsql' ? 'postgres' : 'catatan_keuangan')),
        'user' => (string) (getenv('DB_USER') ?: ($driver === 'pgsql' ? 'postgres' : 'root')),
        'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
        'sslmode' => (string) (getenv('DB_SSLMODE') ?: ($driver === 'pgsql' ? 'require' : '')),
    ];
    return $cfg;
}

function db_driver(): string
{
    return db_config()['driver'];
}

function db_is_pgsql(): bool
{
    return db_driver() === 'pgsql';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = db_config();
    $isPgsql = $cfg['driver'] === 'pgsql';

    try {
        if ($isPgsql) {
            $ssl = $cfg['sslmode'] !== '' ? ";sslmode={$cfg['sslmode']}" : '';
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s%s',
                $cfg['host'],
                $cfg['port'],
                $cfg['name'],
                $ssl
            );
            // Supabase Transaction Pooler (port 6543) memakai PgBouncer transaction mode,
            // sehingga emulated prepares diperlukan agar tidak bentrok nama statement.
            $emulatePrepares = ((string) $cfg['port'] === '6543') || (getenv('DB_EMULATE_PREPARES') === '1');
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => $emulatePrepares,
                PDO::ATTR_TIMEOUT => 10,
            ];
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
            $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
            $pdo->exec("SET client_encoding TO 'UTF8'");
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $cfg['host'],
                $cfg['port'],
                $cfg['name']
            );
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, time_zone = '+07:00'",
            ];
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], $options);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        error_log('[DB ERROR] ' . $e->getMessage());
        $hint = $isPgsql
            ? 'Pastikan DATABASE_URL / kredensial Supabase PostgreSQL di Environment Variables sudah benar dan database/supabase_schema.sql telah dijalankan.'
            : 'Pastikan MySQL/MariaDB aktif, database "' . $cfg['name'] . '" sudah diimpor dari database/schema.sql, dan kredensial di config/database.php benar.';
        $safeMsg = htmlspecialchars('Koneksi database gagal. ' . $hint, ENT_QUOTES, 'UTF-8');
        exit(
            '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Kesalahan Database</title>'
            . '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;}'
            . '.box{max-width:540px;background:#fff;border:1px solid #cbd5e1;border-top:4px solid #0f2b5b;border-radius:12px;padding:24px;box-shadow:0 10px 25px rgba(15,43,91,.08);}'
            . 'h1{margin:0 0 8px;font-size:20px;color:#0f2b5b;}p{margin:0;line-height:1.6;color:#334155;font-size:14px;}</style></head>'
            . '<body><div class="box"><h1>Koneksi Database Gagal</h1><p>' . $safeMsg . '</p></div></body></html>'
        );
    }

    return $pdo;
}

/**
 * Helper kompatibilitas SQL lintas MySQL & PostgreSQL.
 */
function sql_year(string $column): string
{
    return db_is_pgsql() ? "EXTRACT(YEAR FROM {$column})::int" : "YEAR({$column})";
}

function sql_month(string $column): string
{
    return db_is_pgsql() ? "EXTRACT(MONTH FROM {$column})::int" : "MONTH({$column})";
}

function sql_like_op(): string
{
    return db_is_pgsql() ? 'ILIKE' : 'LIKE';
}

function is_unique_violation(PDOException $e): bool
{
    $code = (string) $e->getCode();
    return $code === '23000' || $code === '23505';
}
