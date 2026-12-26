<?php
declare(strict_types=1);

/**
 * Helper Autentikasi & Otorisasi Multi-User
 */

function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']) && (int) $_SESSION['user']['id'] > 0;
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    return $_SESSION['user'];
}

function current_user_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function current_user_role(): string
{
    return (string) ($_SESSION['user']['role'] ?? 'viewer');
}

function is_admin(): bool
{
    return current_user_role() === 'admin';
}

function can_edit(): bool
{
    return in_array(current_user_role(), ['admin', 'operator'], true);
}

function require_auth(): void
{
    if (!is_logged_in()) {
        flash('info', 'Silakan login terlebih dahulu untuk mengakses aplikasi.');
        redirect('auth/login.php');
    }

    // Validasi status aktif user di database setiap request penting
    static $checked = false;
    if (!$checked) {
        $checked = true;
        $stmt = db()->prepare('SELECT id, name, username, email, role, is_active FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => current_user_id()]);
        $user = $stmt->fetch();
        if (!$user || (int) $user['is_active'] !== 1) {
            logout_user();
            flash('error', 'Akun Anda tidak aktif atau telah dihapus.');
            redirect('auth/login.php');
        }
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'username' => $user['username'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
    }
}

function require_role(array $roles): void
{
    require_auth();
    if (!in_array(current_user_role(), $roles, true)) {
        flash('error', 'Anda tidak memiliki hak akses untuk tindakan tersebut.');
        redirect('index.php?page=dashboard');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'username' => $user['username'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];

    $upd = db()->prepare('UPDATE users SET last_login_at = :now WHERE id = :id');
    $upd->execute([
        ':now' => now_wib(),
        ':id' => (int) $user['id'],
    ]);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'operator' => 'Operator',
        'viewer' => 'Viewer (Lihat Saja)',
        default => ucfirst($role),
    };
}

