<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
require_post_csrf();

$action = (string) ($_POST['action'] ?? '');

try {
    if ($action === 'create') {
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 100);
        $username = mb_substr(trim((string) ($_POST['username'] ?? '')), 0, 50);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 120);
        $role = (string) ($_POST['role'] ?? 'operator');
        $password = (string) ($_POST['password'] ?? '');

        if ($name === '' || $username === '' || $password === '') {
            throw new RuntimeException('Nama, username, dan password wajib diisi.');
        }
        if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $username)) {
            throw new RuntimeException('Username minimal 3 karakter dan hanya boleh huruf, angka, titik, garis bawah, atau strip.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }
        if (!in_array($role, ['admin', 'operator', 'viewer'], true)) {
            throw new RuntimeException('Role pengguna tidak valid.');
        }
        if (strlen($password) < 8) {
            throw new RuntimeException('Password minimal 8 karakter.');
        }

        $stmt = db()->prepare(
            'INSERT INTO users (name, username, email, password_hash, role, is_active)
             VALUES (:name, :username, :email, :hash, :role, 1)'
        );
        $stmt->execute([
            ':name' => $name,
            ':username' => $username,
            ':email' => $email !== '' ? $email : null,
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':role' => $role,
        ]);

        $newUserId = (string) db()->lastInsertId();
        log_activity('user_create', 'user', sprintf('Menambah pengguna "%s" (@%s) dengan role %s.', $name, $username, $role), $newUserId);
        flash('success', 'Pengguna "' . $username . '" berhasil ditambahkan.');
    } elseif ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 100);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 120);
        $role = (string) ($_POST['role'] ?? 'operator');
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;
        $newPassword = (string) ($_POST['password'] ?? '');

        if ($id <= 0 || $name === '') {
            throw new RuntimeException('Data pengguna tidak lengkap.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }
        if (!in_array($role, ['admin', 'operator', 'viewer'], true)) {
            throw new RuntimeException('Role pengguna tidak valid.');
        }
        if ($id === current_user_id() && ($isActive === 0 || $role !== 'admin')) {
            throw new RuntimeException('Anda tidak dapat menonaktifkan atau menurunkan role akun Anda sendiri.');
        }

        if ($newPassword !== '') {
            if (strlen($newPassword) < 8) {
                throw new RuntimeException('Password baru minimal 8 karakter.');
            }
            $stmt = db()->prepare(
                'UPDATE users SET name = :name, email = :email, role = :role, is_active = :active, password_hash = :hash WHERE id = :id'
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email !== '' ? $email : null,
                ':role' => $role,
                ':active' => $isActive,
                ':hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                ':id' => $id,
            ]);
        } else {
            $stmt = db()->prepare(
                'UPDATE users SET name = :name, email = :email, role = :role, is_active = :active WHERE id = :id'
            );
            $stmt->execute([
                ':name' => $name,
                ':email' => $email !== '' ? $email : null,
                ':role' => $role,
                ':active' => $isActive,
                ':id' => $id,
            ]);
        }

        log_activity(
            'user_update',
            'user',
            sprintf(
                'Memperbarui pengguna #%d (%s, role %s, status %s%s).',
                $id,
                $name,
                $role,
                $isActive ? 'aktif' : 'nonaktif',
                $newPassword !== '' ? ', reset password' : ''
            ),
            $id
        );
        flash('success', 'Data pengguna berhasil diperbarui.');
    } else {
        flash('error', 'Aksi pengguna tidak dikenali.');
    }
} catch (PDOException $e) {
    if (is_unique_violation($e)) {
        flash('error', 'Username atau email tersebut sudah digunakan pengguna lain.');
    } else {
        error_log('[USER ACTION ERROR] ' . $e->getMessage());
        flash('error', 'Gagal memproses data pengguna.');
    }
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
}

redirect('index.php?page=users');

