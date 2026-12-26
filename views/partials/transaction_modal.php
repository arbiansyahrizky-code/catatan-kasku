<?php
/** @var array $globalActiveAccounts */
/** @var string $activePage */
$defaultReturn = 'index.php?page=' . ($activePage === 'dashboard' ? 'dashboard' : 'transactions');
if ($activePage === 'transactions' && !empty($_SERVER['QUERY_STRING'])) {
    $defaultReturn = 'index.php?' . $_SERVER['QUERY_STRING'];
}
?>
<div class="modal-overlay no-print" id="txModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="txModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <h2 class="modal-title" id="txModalTitle">Catat Transaksi Baru</h2>
            <button type="button" class="modal-close" data-close-modal="txModal" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="<?= e(url('actions/transaction_action.php')) ?>" enctype="multipart/form-data" id="txForm" class="modal-body">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="txAction" value="create">
            <input type="hidden" name="id" id="txId" value="">
            <input type="hidden" name="return_url" id="txReturnUrl" value="<?= e($defaultReturn) ?>">

            <div class="alert alert-info hidden" id="txTransferNotice">
                Ini adalah mutasi <strong>Transfer Antar Rekening</strong>. Perubahan tanggal, jam, nominal, atau nomor referensi akan otomatis disinkronkan pada kedua rekening (BRI &amp; BTN).
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="txAccountId">Rekening Bank <span class="req">*</span></label>
                    <select name="account_id" id="txAccountId" required>
                        <?php foreach ($globalActiveAccounts as $acc): ?>
                            <option value="<?= (int) $acc['id'] ?>" data-bank-code="<?= e($acc['bank_code']) ?>">
                                <?= e($acc['bank_name']) ?> (<?= e($acc['bank_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="txType">Jenis Transaksi <span class="req">*</span></label>
                    <select name="type" id="txType" required>
                        <option value="income">Pemasukan (+)</option>
                        <option value="expense">Pengeluaran (-)</option>
                    </select>
                </div>
            </div>

            <div class="form-group" id="txCategoryGroup">
                <label for="txCategoryId">Kategori <span class="req">*</span></label>
                <select name="category_id" id="txCategoryId" required>
                    <option value="">-- Pilih Kategori --</option>
                </select>
                <small class="form-hint" id="txCategoryHint">Daftar kategori otomatis menyesuaikan bank dan jenis transaksi.</small>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="txDate">Tanggal (WIB) <span class="req">*</span></label>
                    <input type="date" name="transaction_date" id="txDate" value="<?= e(now_wib('Y-m-d')) ?>" required>
                </div>
                <div class="form-group">
                    <label for="txTime">Jam (WIB, Opsional)</label>
                    <input type="time" name="transaction_time" id="txTime" value="<?= e(now_wib('H:i')) ?>">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="txAmount">Nominal (Rp) <span class="req">*</span></label>
                    <input
                        type="text"
                        name="amount"
                        id="txAmount"
                        inputmode="decimal"
                        placeholder="contoh: 1.500.000"
                        data-money-input
                        required
                    >
                    <small class="form-hint">Mendukung format ribuan (.) dan desimal (,).</small>
                </div>
                <div class="form-group">
                    <label for="txRef">No. Referensi / SP2D / Invoice</label>
                    <input type="text" name="reference_no" id="txRef" maxlength="100" placeholder="contoh: SP2D-SIP-2026/132">
                </div>
            </div>

            <div class="form-group">
                <label for="txDescription">Catatan / Uraian <span class="req">*</span></label>
                <textarea name="description" id="txDescription" rows="2" maxlength="500" placeholder="Tuliskan detail transaksi..." required></textarea>
            </div>

            <div class="form-group">
                <label for="txReceipt">Bukti Transfer / Struk (JPG, PNG, PDF &bull; maks. 5 MB)</label>
                <input type="file" name="receipt" id="txReceipt" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
                <div class="receipt-current hidden" id="txCurrentReceipt">
                    <span id="txCurrentReceiptName"></span>
                    <label class="checkbox-inline">
                        <input type="checkbox" name="remove_receipt" id="txRemoveReceipt" value="1">
                        Hapus bukti lama
                    </label>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="txModal">Batal</button>
                <button type="submit" class="btn btn-primary" id="txSubmitBtn">Simpan Transaksi</button>
            </div>
        </form>
    </div>
</div>

