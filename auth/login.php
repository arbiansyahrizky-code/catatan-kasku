<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

if (is_logged_in()) {
    redirect('index.php?page=dashboard');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Token keamanan tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            // Rate limit sederhana di session untuk mencegah brute-force cepat
            $attempts = $_SESSION['_login_attempts'] ?? 0;
            $lockUntil = $_SESSION['_login_lock_until'] ?? 0;

            if ($lockUntil > time()) {
                $wait = $lockUntil - time();
                $error = "Terlalu banyak percobaan gagal. Silakan tunggu {$wait} detik.";
            } else {
                $stmt = db()->prepare(
                    'SELECT id, name, username, email, password_hash, role, is_active
                     FROM users
                     WHERE username = :u OR email = :e
                     LIMIT 1'
                );
                $stmt->execute([':u' => $username, ':e' => $username]);
                $user = $stmt->fetch();

                if ($user && (int) $user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
                    unset($_SESSION['_login_attempts'], $_SESSION['_login_lock_until']);
                    login_user($user);
                    log_activity('login', 'auth', 'Berhasil masuk ke aplikasi.', (int) $user['id']);
                    flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');
                    redirect('index.php?page=dashboard');
                } else {
                    log_activity(
                        'login_failed',
                        'auth',
                        'Percobaan login gagal untuk username/email "' . mb_substr($username, 0, 50) . '".',
                        null,
                        ['id' => null, 'username' => $username, 'name' => 'Tamu / Gagal Login']
                    );
                    $attempts++;
                    $_SESSION['_login_attempts'] = $attempts;
                    if ($attempts >= 5) {
                        $_SESSION['_login_lock_until'] = time() + 60;
                        $_SESSION['_login_attempts'] = 0;
                        $error = 'Terlalu banyak percobaan gagal. Login dikunci sementara selama 60 detik.';
                    } else {
                        $error = 'Username/email atau password salah, atau akun sedang nonaktif.';
                    }
                }
            }
        }
    }
}

$flashes = pop_flashes();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
</head>
<body class="auth-body">
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-brand">
                <div class="auth-logo" aria-hidden="true">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                        <circle cx="17" cy="15" r="1.2" fill="currentColor"/>
                    </svg>
                </div>
                <div>
                    <h1 class="auth-title"><?= e(APP_NAME) ?></h1>
                    <p class="auth-subtitle"><?= e(APP_SUBTITLE) ?></p>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type'] === 'error' ? 'danger' : $f['type']) ?>" role="alert">
                    <?= e($f['message']) ?>
                </div>
            <?php endforeach; ?>

            <form method="POST" action="" class="auth-form" autocomplete="on">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="username">Username atau Email</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= e($username) ?>"
                        placeholder="contoh: admin"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-password-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                        >
                        <button type="button" class="btn-toggle-pw" data-target="password" aria-label="Tampilkan password">
                            Lihat
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    Masuk ke Aplikasi
                </button>
            </form>

            <div class="auth-banks">
                <span class="bank-pill bank-bri">Bank BRI</span>
                <span class="bank-pill bank-btn">Bank BTN</span>
                <span class="tz-pill">WIB (Asia/Jakarta)</span>
            </div>

            <div class="auth-footer-note">
                Default instalasi: username <code>admin</code> &bull; password <code>Admin123!</code><br>
                Segera ubah password di menu Profil setelah login pertama.
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.btn-toggle-pw').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-target'));
                if (!input) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    btn.textContent = 'Sembunyi';
                } else {
                    input.type = 'password';
                    btn.textContent = 'Lihat';
                }
            });
        });
    </script>
</body>
</html>

