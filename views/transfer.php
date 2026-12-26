<?php
$accounts = get_accounts_with_balances(true);
$briId = $accounts[0]['id'] ?? 0;
$btnId = $accounts[1]['id'] ?? $briId;
foreach ($accounts as $a) {
    if (strtoupper($a['bank_code']) === 'BRI') {
        $briId = (int) $a['id'];
    } elseif (strtoupper($a['bank_code']) === 'BTN') {
        $btnId = (int) $a['id'];
    }
}

// Ambil riwayat transfer keluar (1 baris per pasangan transfer)
$transferStmt = db()->query("
    SELECT
        t.*,
        a_from.bank_code AS from_code,
        a_from.bank_name AS from_name,
        a_to.bank_code AS to_code,
        a_to.bank_name AS to_name,
        u.name AS user_name
    FROM transactions t
    JOIN accounts a_from ON a_from.id = t.account_id
    LEFT JOIN accounts a_to ON a_to.id = t.counterparty_account_id
    JOIN users u ON u.id = t.user_id
    WHERE t.transfer_group_id IS NOT NULL
      AND t.type = 'expense'
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 20
");
$transferHistory = $transferStmt->fetchAll();
?>

<section class="transfer-grid">
    <!-- Form Transfer Antar Rekening -->
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Transfer Antar Rekening (BRI &harr; BTN)</h2>
                <p class="card-subtitle">Otomatis mencatat mutasi <strong>keluar</strong> di bank asal &amp; mutasi <strong>masuk</strong> di bank tujuan dalam satu transaksi atomik.</p>
            </div>
        </div>

        <?php if (!can_edit()): ?>
            <div class="alert alert-info">Akun Anda memiliki hak akses <strong>Viewer</strong> dan hanya dapat melihat riwayat transfer.</div>
        <?php else: ?>
            <form method="POST" action="<?= e(url('actions/transaction_action.php')) ?>" enctype="multipart/form-data" class="form-stacked">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="transfer">

                <div class="transfer-accounts-row">
                    <div class="form-group">
                        <label for="trfFrom">Dari Rekening (Asal) <span class="req">*</span></label>
                        <select name="from_account_id" id="trfFrom" required>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= (int) $acc['id'] ?>" <?= (int) $acc['id'] === $briId ? 'selected' : '' ?>>
                                    <?= e($acc['bank_name']) ?> — Saldo: <?= e(format_rupiah_cents($acc['current_balance_cents'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="button" class="btn-swap" id="btnSwapAccounts" title="Tukar arah rekening BRI &harr; BTN" aria-label="Tukar arah transfer">
                        &#8646;
                    </button>

                    <div class="form-group">
                        <label for="trfTo">Ke Rekening (Tujuan) <span class="req">*</span></label>
                        <select name="to_account_id" id="trfTo" required>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= (int) $acc['id'] ?>" <?= (int) $acc['id'] === $btnId ? 'selected' : '' ?>>
                                    <?= e($acc['bank_name']) ?> — Saldo: <?= e(format_rupiah_cents($acc['current_balance_cents'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="trfDate">Tanggal Transfer (WIB) <span class="req">*</span></label>
                        <input type="date" name="transaction_date" id="trfDate" value="<?= e(now_wib('Y-m-d')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="trfTime">Jam (WIB, Opsional)</label>
                        <input type="time" name="transaction_time" id="trfTime" value="<?= e(now_wib('H:i')) ?>">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="trfAmount">Nominal Transfer (Rp) <span class="req">*</span></label>
                        <input type="text" name="amount" id="trfAmount" inputmode="decimal" data-money-input placeholder="contoh: 2.000.000" required>
                    </div>
                    <div class="form-group">
                        <label for="trfAdminFee">Biaya Admin Transfer (Opsional)</label>
                        <input type="text" name="admin_fee" id="trfAdminFee" inputmode="decimal" data-money-input placeholder="contoh: 2.500 atau 6.500">
                        <small class="form-hint">Jika diisi, otomatis tercatat sebagai pengeluaran Biaya Admin di bank asal.</small>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="trfRef">No. Referensi (Opsional)</label>
                        <input type="text" name="reference_no" id="trfRef" maxlength="100" placeholder="Otomatis dibuat jika dikosongkan">
                    </div>
                    <div class="form-group">
                        <label for="trfReceipt">Bukti Transfer (JPG/PNG/PDF)</label>
                        <input type="file" name="receipt" id="trfReceipt" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                    </div>
                </div>

                <div class="form-group">
                    <label for="trfDesc">Catatan Transfer (Opsional)</label>
                    <input type="text" name="description" id="trfDesc" maxlength="420" placeholder="mis. Alokasi tabungan akhir bulan / dana operasional">
                </div>

                <button type="submit" class="btn btn-primary btn-lg">
                    Catat Transfer Antar Rekening
                </button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Ringkasan Saldo Saat Ini -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Saldo Saat Ini</h2>
        </div>
        <div class="mini-account-list">
            <?php foreach ($accounts as $acc):
                $isBri = strtoupper($acc['bank_code']) === 'BRI';
            ?>
                <div class="mini-account-item">
                    <div>
                        <span class="bank-pill <?= $isBri ? 'bank-bri' : 'bank-btn' ?>"><?= e($acc['bank_code']) ?></span>
                        <div class="mini-acc-name"><?= e($acc['bank_name']) ?></div>
                        <div class="cell-sub"><?= e(mask_account_number($acc['account_number'])) ?></div>
                    </div>
                    <div class="mini-acc-bal money"><?= e(format_rupiah_cents($acc['current_balance_cents'])) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="info-box">
            <strong>Mengapa memakai menu Transfer?</strong>
            <p>
                Mutasi keluar &amp; masuk ditandai dengan <code>transfer_group_id</code> yang sama sehingga saldo BRI dan BTN tetap akurat, sementara grafik &amp; rekap pemasukan/pengeluaran bulanan tidak terhitung ganda.
            </p>
        </div>
    </div>
</section>

<!-- Riwayat Transfer -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Transfer Antar Rekening</h2>
            <p class="card-subtitle">20 transfer terakhir yang tercatat berpasangan</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Arah Transfer</th>
                    <th>No. Referensi</th>
                    <th>Catatan</th>
                    <th class="text-center">Bukti</th>
                    <th class="text-right">Nominal</th>
                    <?php if (can_edit()): ?>
                        <th class="text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transferHistory)): ?>
                    <tr>
                        <td colspan="<?= can_edit() ? 7 : 6 ?>" class="empty-cell">Belum ada riwayat transfer antar rekening.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transferHistory as $trf): ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="cell-primary"><?= e(format_date_id($trf['transaction_date'])) ?></div>
                                <?php if (!empty($trf['transaction_time'])): ?>
                                    <div class="cell-sub"><?= e(substr($trf['transaction_time'], 0, 5)) ?> WIB</div>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="bank-pill <?= strtoupper($trf['from_code']) === 'BRI' ? 'bank-bri' : 'bank-btn' ?>"><?= e($trf['from_code']) ?></span>
                                <span class="arrow-sep">&rarr;</span>
                                <span class="bank-pill <?= strtoupper((string) $trf['to_code']) === 'BRI' ? 'bank-bri' : 'bank-btn' ?>"><?= e($trf['to_code'] ?? '-') ?></span>
                            </td>
                            <td class="whitespace-nowrap"><code><?= e($trf['reference_no'] ?? '-') ?></code></td>
                            <td>
                                <div class="cell-primary"><?= e($trf['description']) ?></div>
                                <div class="cell-sub">Oleh: <?= e($trf['user_name']) ?></div>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($trf['receipt_path'])): ?>
                                    <a href="<?= e(url('actions/receipt_download.php?id=' . (int) $trf['id'])) ?>" target="_blank" rel="noopener" class="btn btn-xs btn-ghost">Lihat</a>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <strong class="money text-navy"><?= e(format_rupiah($trf['amount'])) ?></strong>
                            </td>
                            <?php if (can_edit()): ?>
                                <td class="text-center whitespace-nowrap">
                                    <form method="POST" action="<?= e(url('actions/transaction_action.php')) ?>" class="inline-form"
                                          onsubmit="return confirm('Hapus pasangan transfer keluar & masuk ini?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $trf['id'] ?>">
                                        <input type="hidden" name="return_url" value="index.php?page=transfer">
                                        <button type="submit" class="btn btn-xs btn-danger-outline">Hapus</button>
                                    </form>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

