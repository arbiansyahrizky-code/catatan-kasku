<?php
$users = db()->query(
    'SELECT id, name, username, email, role, is_active, last_login_at, created_at FROM users ORDER BY id ASC'
)->fetchAll();
?>

<section class="users-grid">
    <!-- Form Tambah User -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tambah Pengguna Baru</h2>
                <p class="card-subtitle">Password dienkripsi otomatis dengan <code>password_hash()</code></p>
            </div>
        </div>

        <form method="POST" action="<?= e(url('actions/user_action.php')) ?>" class="form-stacked">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <div class="form-group">
                <label for="uName">Nama Lengkap <span class="req">*</span></label>
                <input type="text" id="uName" name="name" maxlength="100" required>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="uUsername">Username <span class="req">*</span></label>
                    <input type="text" id="uUsername" name="username" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required>
                </div>
                <div class="form-group">
                    <label for="uRole">Peran (Role) <span class="req">*</span></label>
                    <select id="uRole" name="role" required>
                        <option value="operator">Operator (Input/Edit Transaksi)</option>
                        <option value="viewer">Viewer (Lihat &amp; Cetak Saja)</option>
                        <option value="admin">Administrator (Akses Penuh)</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="uEmail">Email (Opsional)</label>
                <input type="email" id="uEmail" name="email" maxlength="120" placeholder="nama@domain.id">
            </div>

            <div class="form-group">
                <label for="uPassword">Password Awal (min. 8 karakter) <span class="req">*</span></label>
                <input type="password" id="uPassword" name="password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary">Tambah Pengguna</button>
        </form>
    </div>

    <!-- Daftar Pengguna -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Pengguna Terdaftar</h2>
                <p class="card-subtitle"><?= count($users) ?> akun dalam sistem</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th class="text-center">Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>
                                <div class="cell-primary"><?= e($u['name']) ?></div>
                                <div class="cell-sub">@<?= e($u['username']) ?><?= $u['email'] ? ' &bull; ' . e($u['email']) : '' ?></div>
                            </td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-navy' : ($u['role'] === 'operator' ? 'badge-info' : 'badge-muted') ?>">
                                    <?= e(ucfirst($u['role'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= (int) $u['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                                    <?= (int) $u['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="whitespace-nowrap cell-sub">
                                <?= $u['last_login_at'] ? e(date('d/m/Y H:i', strtotime($u['last_login_at']))) : '-' ?>
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-xs btn-outline"
                                        data-edit-user="<?= e(json_encode([
                                            'id' => (int) $u['id'],
                                            'name' => $u['name'],
                                            'username' => $u['username'],
                                            'email' => $u['email'] ?? '',
                                            'role' => $u['role'],
                                            'is_active' => (int) $u['is_active'],
                                        ], JSON_UNESCAPED_UNICODE)) ?>">
                                    Ubah
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Modal Edit Pengguna -->
<div class="modal-overlay no-print" id="userModal" aria-hidden="true" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-header">
            <h2 class="modal-title">Ubah Pengguna <span id="editUserHandle"></span></h2>
            <button type="button" class="modal-close" data-close-modal="userModal" aria-label="Tutup">&times;</button>
        </div>
        <form method="POST" action="<?= e(url('actions/user_action.php')) ?>" class="modal-body form-stacked">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="editUserId">

            <div class="form-group">
                <label for="editUserName">Nama Lengkap</label>
                <input type="text" id="editUserName" name="name" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="editUserEmail">Email</label>
                <input type="email" id="editUserEmail" name="email" maxlength="120">
            </div>
            <div class="form-group">
                <label for="editUserRole">Role</label>
                <select id="editUserRole" name="role" required>
                    <option value="admin">Administrator</option>
                    <option value="operator">Operator</option>
                    <option value="viewer">Viewer</option>
                </select>
            </div>
            <div class="form-group">
                <label for="editUserPw">Password Baru (kosongkan jika tidak diubah)</label>
                <input type="password" id="editUserPw" name="password" minlength="8" placeholder="Minimal 8 karakter">
            </div>
            <div class="form-group">
                <label class="checkbox-inline">
                    <input type="checkbox" id="editUserActive" name="is_active" value="1">
                    Akun Aktif
                </label>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="userModal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

