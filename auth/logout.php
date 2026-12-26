<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? null)) {
    if (is_logged_in()) {
        log_activity('logout', 'auth', 'Keluar dari aplikasi.', current_user_id());
    }
    logout_user();
    session_start();
    flash('success', 'Anda telah berhasil keluar dari aplikasi.');
} elseif (!is_logged_in()) {
    // Sudah logout
} else {
    flash('warning', 'Gunakan tombol Keluar untuk mengakhiri sesi dengan aman.');
    redirect('index.php?page=dashboard');
}

redirect('auth/login.php');

