<?php
$accounts = get_accounts_with_balances(false);
$categories = get_categories(null, null, true);
$catsByAccount = [];
foreach ($categories as $c) {
    $catsByAccount[(int) $c['account_id']][$c['type']][] = $c;
}
?>

<section class="accounts-grid">
    <?php foreach ($accounts as $acc):
        $isBri = strtoupper($acc['bank_code']) === 'BRI';
        $aid = (int) $acc['id'];
    ?>
        <div class="card account-manage-card">
            <div class="card-header">
                <div class="bank-identity">
                    <span class="bank-chip <?= $isBri ? 'chip-bri' : 'chip-btn' ?>"><?= e($acc['bank_code']) ?></span>
                    <div>
                        <h2 class="card-title"><?= e($acc['bank_name']) ?></h2>
                        <p class="card-subtitle">
                            Saldo Saat Ini: <strong class="money text-navy"><?= e(format_rupiah_cents($acc['current_balance_cents'])) ?></strong>
                        </p>
                    </div>
                </div>
                <span class="badge <?= (int) $acc['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>">
                    <?= (int) $acc['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                </span>
            </div>

            <div class="acc-stats-mini">
                <div>
                    <small>Saldo Awal</small>
                    <strong class="money"><?= e(format_rupiah_cents($acc['initial_balance_cents'])) ?></strong>
                </div>
                <div>
                    <small>Total Masuk</small>
                    <strong class="money text-income">+<?= e(format_rupiah_cents($acc['total_income_cents'])) ?></strong>
                </div>
                <div>
                    <small>Total Keluar</small>
                    <strong class="money text-expense">-<?= e(format_rupiah_cents($acc['total_expense_cents'])) ?></strong>
                </div>
                <div>
                    <small>Jumlah Mutasi</small>
                    <strong><?= (int) $acc['tx_count'] ?></strong>
                </div>
            </div>

            <?php if (is_admin()): ?>
                <form method="POST" action="<?= e(url('actions/account_action.php')) ?>" class="form-stacked acc-edit-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?= $aid ?>">

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>Label Nama Bank</label>
                            <input type="text" name="bank_name" value="<?= e($acc['bank_name']) ?>" maxlength="60" required>
                        </div>
                        <div class="form-group">
                            <label>Nama Pemilik / Unit</label>
                            <input type="text" name="account_holder" value="<?= e($acc['account_holder'] ?? '') ?>" maxlength="100" placeholder="Opsional">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label>No. Rekening (Opsional / Disamarkan di UI)</label>
                            <input type="text" name="account_number" value="<?= e($acc['account_number'] ?? '') ?>" maxlength="40" placeholder="Kosongkan jika tidak ingin disimpan">
                            <small class="form-hint">Tampilan ringkasan: <code><?= e(mask_account_number($acc['account_number'])) ?></code></small>
                        </div>
                        <div class="form-group">
                            <label>Saldo Awal (Rp)</label>
                            <input type="text" name="initial_balance" inputmode="decimal" data-money-input value="<?= e(number_format(cents_to_float($acc['initial_balance_cents']), 2, ',', '.')) ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="description" value="<?= e($acc['description'] ?? '') ?>" maxlength="255">
                    </div>

                    <div class="form-grid-2 align-center">
                        <div class="form-group">
                            <label class="checkbox-inline">
                                <input type="checkbox" name="is_active" value="1" <?= (int) $acc['is_active'] === 1 ? 'checked' : '' ?>>
                                Rekening Aktif
                            </label>
                        </div>
                        <div class="text-right">
                            <input type="hidden" name="color_hex" value="<?= e($acc['color_hex']) ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Simpan Rekening</button>
                        </div>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-info">
                    Pemilik: <strong><?= e($acc['account_holder'] ?: '-') ?></strong> &bull;
                    No. Rekening: <code><?= e(mask_account_number($acc['account_number'])) ?></code><br>
                    Hanya Administrator yang dapat mengubah pengaturan rekening &amp; saldo awal.
                </div>
            <?php endif; ?>

            <hr class="divider">

            <div class="cat-lists">
                <div>
                    <h3 class="cat-list-title text-income">Kategori Pemasukan (<?= e($acc['bank_code']) ?>)</h3>
                    <ul class="cat-pill-list">
                        <?php foreach ($catsByAccount[$aid]['income'] ?? [] as $cat): ?>
                            <li class="cat-tag">
                                <span><?= e($cat['name']) ?></span>
                                <?php if ((int) $cat['is_transfer'] === 1): ?>
                                    <small>(sistem)</small>
                                <?php elseif (is_admin() && (int) $cat['is_system'] === 0): ?>
                                    <form method="POST" action="<?= e(url('actions/account_action.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus kategori ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="tag-del" title="Hapus kategori">&times;</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div>
                    <h3 class="cat-list-title text-expense">Kategori Pengeluaran (<?= e($acc['bank_code']) ?>)</h3>
                    <ul class="cat-pill-list">
                        <?php foreach ($catsByAccount[$aid]['expense'] ?? [] as $cat): ?>
                            <li class="cat-tag">
                                <span><?= e($cat['name']) ?></span>
                                <?php if (is_admin() && (int) $cat['is_system'] === 0): ?>
                                    <form method="POST" action="<?= e(url('actions/account_action.php')) ?>" class="inline-form" onsubmit="return confirm('Hapus kategori ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_category">
                                        <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                                        <button type="submit" class="tag-del" title="Hapus kategori">&times;</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <?php if (is_admin()): ?>
                <form method="POST" action="<?= e(url('actions/account_action.php')) ?>" class="add-cat-inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_category">
                    <input type="hidden" name="account_id" value="<?= $aid ?>">
                    <select name="type" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                    <input type="text" name="name" maxlength="80" placeholder="Tambah kategori baru..." required>
                    <button type="submit" class="btn btn-outline btn-sm">+ Tambah</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>

