<?php
declare(strict_types=1);

/**
 * Utility CLI untuk membuat atau mereset password akun admin.
 * Jalankan dari terminal:
 *   php tools/set_admin_password.php [username] [password_baru]
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui CLI.');
}

require_once __DIR__ . '/../config/database.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? 'Admin123!';

if (strlen($password) < 8) {
    fwrite(STDERR, "Error: password minimal 8 karakter.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = db()->prepare('SELECT id FROM users WHERE username = :u LIMIT 1');
$stmt->execute([':u' => $username]);
$existingId = $stmt->fetchColumn();

if ($existingId) {
    $upd = db()->prepare('UPDATE users SET password_hash = :h, is_active = 1, role = \'admin\' WHERE id = :id');
    $upd->execute([':h' => $hash, ':id' => (int) $existingId]);
    fwrite(STDOUT, "Password admin '{$username}' berhasil diperbarui.\n");
} else {
    $ins = db()->prepare(
        'INSERT INTO users (name, username, email, password_hash, role, is_active)
         VALUES (:name, :u, :e, :h, \'admin\', 1)'
    );
    $ins->execute([
        ':name' => 'Administrator Keuangan',
        ':u' => $username,
        ':e' => $username . '@keuangan.local',
        ':h' => $hash,
    ]);
    fwrite(STDOUT, "Akun admin '{$username}' berhasil dibuat.\n");
}

