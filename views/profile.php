<?php $me = current_user(); ?>

<section class="profile-grid">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Informasi Profil</h2>
                <p class="card-subtitle">Username: <code><?= e($me['username'] ?? '') ?></code> &bull; Role: <strong><?= e(role_label($me['role'] ?? 'viewer')) ?></strong></p>
            </div>
        </div>

        <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="form-stacked">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="pName">Nama Lengkap</label>
                <input type="text" id="pName" name="name" value="<?= e($me['name'] ?? '') ?>" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="pEmail">Email</label>
                <input type="email" id="pEmail" name="email" value="<?= e($me['email'] ?? '') ?>" maxlength="120" placeholder="nama@domain.id">
            </div>

            <button type="submit" class="btn btn-primary">Simpan Profil</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Ubah Password</h2>
                <p class="card-subtitle">Gunakan kombinasi huruf besar, kecil, angka, dan simbol (min. 8 karakter).</p>
            </div>
        </div>

        <form method="POST" action="<?= e(url('actions/profile_action.php')) ?>" class="form-stacked">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="pwCurrent">Password Saat Ini</label>
                <input type="password" id="pwCurrent" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="pwNew">Password Baru</label>
                <input type="password" id="pwNew" name="new_password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="pwConfirm">Ulangi Password Baru</label>
                <input type="password" id="pwConfirm" name="confirm_password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-accent">Perbarui Password</button>
        </form>
    </div>
</section>

