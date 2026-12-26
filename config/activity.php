<?php
declare(strict_types=1);

/**
 * Modul Log Aktivitas (Audit Trail)
 * Mencatat login/logout, login gagal, CRUD transaksi, transfer antar bank,
 * perubahan rekening/kategori, manajemen pengguna, perubahan password, dan ekspor laporan.
 * Kompatibel penuh dengan MySQL/MariaDB dan PostgreSQL (Supabase).
 */

function client_ip(): string
{
    $candidates = [];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        foreach (explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']) as $part) {
            $candidates[] = trim($part);
        }
    }
    if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
        $candidates[] = trim((string) $_SERVER['HTTP_X_REAL_IP']);
    }
    if (!empty($_SERVER['REMOTE_ADDR'])) {
        $candidates[] = trim((string) $_SERVER['REMOTE_ADDR']);
    }

    foreach ($candidates as $ip) {
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return mb_substr($ip, 0, 45);
        }
    }

    return '0.0.0.0';
}

function log_activity(
    string $action,
    string $module,
    string $description,
    string|int|null $targetId = null,
    ?array $actorOverride = null
): void {
    try {
        $actor = $actorOverride ?? current_user();
        $userId = isset($actor['id']) && (int) $actor['id'] > 0 ? (int) $actor['id'] : null;
        $username = isset($actor['username']) && trim((string) $actor['username']) !== ''
            ? mb_substr(trim((string) $actor['username']), 0, 50)
            : 'guest';
        $userName = isset($actor['name']) && trim((string) $actor['name']) !== ''
            ? mb_substr(trim((string) $actor['name']), 0, 100)
            : $username;

        $ua = mb_substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 255);
        $desc = mb_substr(trim($description), 0, 500);
        $targetStr = $targetId !== null ? mb_substr((string) $targetId, 0, 64) : null;

        $stmt = db()->prepare(
            'INSERT INTO activity_logs
                (user_id, username, user_name, action, module, target_id, description, ip_address, user_agent, created_at)
             VALUES
                (:user_id, :username, :user_name, :action, :module, :target_id, :description, :ip, :ua, :created_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':username' => $username,
            ':user_name' => $userName,
            ':action' => mb_substr($action, 0, 60),
            ':module' => mb_substr($module, 0, 32),
            ':target_id' => $targetStr,
            ':description' => $desc,
            ':ip' => client_ip(),
            ':ua' => $ua !== '' ? $ua : null,
            ':created_at' => now_wib('Y-m-d H:i:s'),
        ]);
    } catch (Throwable $e) {
        // Jangan menggagalkan aksi utama jika pencatatan log mengalami gangguan
        error_log('[ACTIVITY LOG ERROR] ' . $e->getMessage());
    }
}

function activity_modules(): array
{
    return [
        'auth' => 'Autentikasi',
        'transaction' => 'Transaksi',
        'transfer' => 'Transfer Bank',
        'account' => 'Rekening',
        'category' => 'Kategori',
        'user' => 'Pengguna',
        'profile' => 'Profil',
        'export' => 'Ekspor Laporan',
    ];
}

function activity_module_label(string $module): string
{
    return activity_modules()[$module] ?? ucfirst($module);
}

function activity_action_meta(string $action): array
{
    return match ($action) {
        'login' => ['label' => 'Login', 'badge' => 'badge-success'],
        'login_failed' => ['label' => 'Login Gagal', 'badge' => 'badge-danger'],
        'logout' => ['label' => 'Logout', 'badge' => 'badge-muted'],
        'tx_create' => ['label' => 'Tambah Transaksi', 'badge' => 'badge-success'],
        'tx_update' => ['label' => 'Edit Transaksi', 'badge' => 'badge-info'],
        'tx_delete' => ['label' => 'Hapus Transaksi', 'badge' => 'badge-danger'],
        'tx_transfer' => ['label' => 'Transfer Bank', 'badge' => 'badge-orange-soft'],
        'account_update' => ['label' => 'Ubah Rekening', 'badge' => 'badge-info'],
        'category_create' => ['label' => 'Tambah Kategori', 'badge' => 'badge-success'],
        'category_delete' => ['label' => 'Hapus Kategori', 'badge' => 'badge-danger'],
        'user_create' => ['label' => 'Tambah User', 'badge' => 'badge-success'],
        'user_update' => ['label' => 'Ubah User', 'badge' => 'badge-info'],
        'profile_update' => ['label' => 'Ubah Profil', 'badge' => 'badge-info'],
        'password_change' => ['label' => 'Ganti Password', 'badge' => 'badge-orange-soft'],
        'export_csv' => ['label' => 'Export CSV', 'badge' => 'badge-navy'],
        'export_excel' => ['label' => 'Export Excel', 'badge' => 'badge-navy'],
        default => ['label' => str_replace('_', ' ', ucfirst($action)), 'badge' => 'badge-muted'],
    };
}

function build_activity_filters(array $input): array
{
    $clauses = [];
    $params = [];

    $dateFrom = trim((string) ($input['date_from'] ?? ''));
    if (is_valid_date($dateFrom)) {
        $clauses[] = 'created_at >= :date_from';
        $params[':date_from'] = $dateFrom . ' 00:00:00';
    }

    $dateTo = trim((string) ($input['date_to'] ?? ''));
    if (is_valid_date($dateTo)) {
        $clauses[] = 'created_at <= :date_to';
        $params[':date_to'] = $dateTo . ' 23:59:59';
    }

    $module = trim((string) ($input['module'] ?? ''));
    if ($module !== '' && array_key_exists($module, activity_modules())) {
        $clauses[] = 'module = :module';
        $params[':module'] = $module;
    }

    $keyword = trim((string) ($input['q'] ?? ''));
    if ($keyword !== '') {
        $like = '%' . $keyword . '%';
        $op = sql_like_op();
        $clauses[] = "(description {$op} :q1 OR username {$op} :q2 OR user_name {$op} :q3 OR COALESCE(ip_address, '') {$op} :q4 OR action {$op} :q5)";
        $params[':q1'] = $like;
        $params[':q2'] = $like;
        $params[':q3'] = $like;
        $params[':q4'] = $like;
        $params[':q5'] = $like;
    }

    return [
        'where' => $clauses ? ('WHERE ' . implode(' AND ', $clauses)) : '',
        'params' => $params,
    ];
}

function count_activity_logs(array $filters): int
{
    $built = build_activity_filters($filters);
    $stmt = db()->prepare("SELECT COUNT(*) FROM activity_logs {$built['where']}");
    $stmt->execute($built['params']);
    return (int) $stmt->fetchColumn();
}

function query_activity_logs(array $filters, int $limit = 30, int $offset = 0): array
{
    $built = build_activity_filters($filters);
    $sql = "
        SELECT *
        FROM activity_logs
        {$built['where']}
        ORDER BY created_at DESC, id DESC
        LIMIT " . max(1, $limit) . ' OFFSET ' . max(0, $offset);

    $stmt = db()->prepare($sql);
    $stmt->execute($built['params']);
    return $stmt->fetchAll();
}

function get_activity_today_stats(): array
{
    $todayStart = now_wib('Y-m-d') . ' 00:00:00';
    $todayEnd = now_wib('Y-m-d') . ' 23:59:59';

    $stmt = db()->prepare(
        "SELECT
            COUNT(*) AS total_today,
            SUM(CASE WHEN action = 'login_failed' THEN 1 ELSE 0 END) AS failed_login_today
         FROM activity_logs
         WHERE created_at BETWEEN :start AND :end"
    );
    $stmt->execute([':start' => $todayStart, ':end' => $todayEnd]);
    $row = $stmt->fetch() ?: [];

    return [
        'total_today' => (int) ($row['total_today'] ?? 0),
        'failed_login_today' => (int) ($row['failed_login_today'] ?? 0),
    ];
}

