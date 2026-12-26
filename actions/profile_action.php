<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_auth();
require_post_csrf();

$action = (string) ($_POST['action'] ?? '');

try {
    if ($action === 'update_profile') {
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 100);
        $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 120);

        if ($name === '') {
            throw new RuntimeException('Nama lengkap wajib diisi.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }

        $stmt = db()->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
        $stmt->execute([
            ':name' => $name,
            ':email' => $email !== '' ? $email : null,
            ':id' => current_user_id(),
        ]);

        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['email'] = $email !== '' ? $email : null;
        log_activity('profile_update', 'profile', 'Memperbarui nama/email profil sendiri.', current_user_id());
        flash('success', 'Profil Anda berhasil diperbarui.');
    } elseif ($action === 'change_password') {
        $currentPw = (string) ($_POST['current_password'] ?? '');
        $newPw = (string) ($_POST['new_password'] ?? '');
        $confirmPw = (string) ($_POST['confirm_password'] ?? '');

        if ($currentPw === '' || $newPw === '' || $confirmPw === '') {
            throw new RuntimeException('Semua kolom password wajib diisi.');
        }
        if (strlen($newPw) < 8) {
            throw new RuntimeException('Password baru minimal 8 karakter.');
        }
        if ($newPw !== $confirmPw) {
            throw new RuntimeException('Konfirmasi password baru tidak cocok.');
        }

        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => current_user_id()]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPw, $row['password_hash'])) {
            throw new RuntimeException('Password saat ini salah.');
        }

        $upd = db()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $upd->execute([
            ':hash' => password_hash($newPw, PASSWORD_DEFAULT),
            ':id' => current_user_id(),
        ]);
        session_regenerate_id(true);
        log_activity('password_change', 'profile', 'Mengubah password akun sendiri.', current_user_id());
        flash('success', 'Password berhasil diubah.');
    } else {
        flash('error', 'Aksi profil tidak dikenali.');
    }
} catch (PDOException $e) {
    if (is_unique_violation($e)) {
        flash('error', 'Email tersebut sudah dipakai akun lain.');
    } else {
        error_log('[PROFILE ERROR] ' . $e->getMessage());
        flash('error', 'Gagal memperbarui profil.');
    }
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
}

redirect('index.php?page=profile');

