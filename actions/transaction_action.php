<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_role(['admin', 'operator']);
require_post_csrf();

$action = (string) ($_POST['action'] ?? '');
$returnUrl = trim((string) ($_POST['return_url'] ?? 'index.php?page=transactions'));
// Cegah open redirect
if ($returnUrl === '' || str_contains($returnUrl, '://') || str_starts_with($returnUrl, '//')) {
    $returnUrl = 'index.php?page=transactions';
}

try {
    switch ($action) {
        case 'create':
            handle_create_transaction($returnUrl);
            break;
        case 'update':
            handle_update_transaction($returnUrl);
            break;
        case 'delete':
            handle_delete_transaction($returnUrl);
            break;
        case 'transfer':
            handle_transfer_between_accounts();
            break;
        default:
            flash('error', 'Aksi transaksi tidak dikenali.');
            redirect($returnUrl);
    }
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
    redirect($returnUrl);
} catch (Throwable $e) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    error_log('[TX ACTION ERROR] ' . $e->getMessage());
    flash('error', 'Terjadi kesalahan sistem saat memproses transaksi.');
    redirect($returnUrl);
}

function handle_create_transaction(string $returnUrl): never
{
    $accountId = (int) ($_POST['account_id'] ?? 0);
    $type = (string) ($_POST['type'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $txDate = trim((string) ($_POST['transaction_date'] ?? ''));
    $txTime = trim((string) ($_POST['transaction_time'] ?? ''));
    $amountCents = parse_money_to_cents((string) ($_POST['amount'] ?? ''));
    $referenceNo = mb_substr(trim((string) ($_POST['reference_no'] ?? '')), 0, 100);
    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 500);

    if ($accountId <= 0 || !in_array($type, ['income', 'expense'], true)) {
        throw new RuntimeException('Rekening bank dan jenis transaksi wajib dipilih.');
    }
    if (!is_valid_date($txDate)) {
        throw new RuntimeException('Format tanggal transaksi tidak valid.');
    }
    if (!is_valid_time($txTime)) {
        throw new RuntimeException('Format jam transaksi tidak valid.');
    }
    if ($amountCents === null || $amountCents <= 0) {
        throw new RuntimeException('Nominal transaksi harus berupa angka positif yang valid.');
    }
    if ($description === '') {
        throw new RuntimeException('Catatan / uraian transaksi wajib diisi.');
    }

    // Validasi ketat di server: rekening aktif & kategori harus cocok dengan bank + jenis
    $accStmt = db()->prepare('SELECT id, bank_name, is_active FROM accounts WHERE id = :id LIMIT 1');
    $accStmt->execute([':id' => $accountId]);
    $account = $accStmt->fetch();
    if (!$account || (int) $account['is_active'] !== 1) {
        throw new RuntimeException('Rekening bank tidak ditemukan atau sedang nonaktif.');
    }

    $catStmt = db()->prepare(
        'SELECT id, name, account_id, type, is_transfer
         FROM categories
         WHERE id = :id AND account_id = :account_id AND type = :type
         LIMIT 1'
    );
    $catStmt->execute([
        ':id' => $categoryId,
        ':account_id' => $accountId,
        ':type' => $type,
    ]);
    $category = $catStmt->fetch();
    if (!$category) {
        throw new RuntimeException('Kategori tidak sesuai dengan rekening ' . $account['bank_name'] . ' dan jenis transaksi yang dipilih.');
    }
    if ((int) $category['is_transfer'] === 1 && $type === 'income') {
        throw new RuntimeException('Kategori Transfer Masuk hanya dapat dibuat melalui menu Transfer Antar Rekening.');
    }

    $receipt = null;
    if (isset($_FILES['receipt'])) {
        $receipt = handle_receipt_upload($_FILES['receipt']);
    }

    $sql = 'INSERT INTO transactions
        (account_id, category_id, user_id, type, transaction_date, transaction_time, amount, reference_no, description, receipt_path, receipt_original_name, receipt_mime)
        VALUES
        (:account_id, :category_id, :user_id, :type, :tx_date, :tx_time, :amount, :ref, :desc, :r_path, :r_name, :r_mime)';

    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':account_id' => $accountId,
        ':category_id' => $categoryId,
        ':user_id' => current_user_id(),
        ':type' => $type,
        ':tx_date' => $txDate,
        ':tx_time' => $txTime !== '' ? $txTime : null,
        ':amount' => cents_to_db_decimal($amountCents),
        ':ref' => $referenceNo !== '' ? $referenceNo : null,
        ':desc' => $description,
        ':r_path' => $receipt['path'] ?? null,
        ':r_name' => $receipt['original_name'] ?? null,
        ':r_mime' => $receipt['mime'] ?? null,
    ]);

    $newTxId = (string) db()->lastInsertId();
    log_activity(
        'tx_create',
        'transaction',
        sprintf(
            'Menambah %s %s (%s - %s): %s',
            $type === 'income' ? 'pemasukan' : 'pengeluaran',
            format_rupiah_cents($amountCents),
            $account['bank_name'],
            $category['name'],
            mb_substr($description, 0, 120)
        ),
        $newTxId
    );

    flash(
        'success',
        sprintf(
            'Transaksi %s %s (%s) berhasil dicatat.',
            $type === 'income' ? 'pemasukan' : 'pengeluaran',
            format_rupiah_cents($amountCents),
            $account['bank_name']
        )
    );
    redirect($returnUrl);
}

function handle_update_transaction(string $returnUrl): never
{
    $txId = (int) ($_POST['id'] ?? 0);
    if ($txId <= 0) {
        throw new RuntimeException('ID transaksi tidak valid.');
    }

    $existingStmt = db()->prepare('SELECT * FROM transactions WHERE id = :id LIMIT 1');
    $existingStmt->execute([':id' => $txId]);
    $existing = $existingStmt->fetch();
    if (!$existing) {
        throw new RuntimeException('Data transaksi tidak ditemukan.');
    }

    $txDate = trim((string) ($_POST['transaction_date'] ?? ''));
    $txTime = trim((string) ($_POST['transaction_time'] ?? ''));
    $amountCents = parse_money_to_cents((string) ($_POST['amount'] ?? ''));
    $referenceNo = mb_substr(trim((string) ($_POST['reference_no'] ?? '')), 0, 100);
    $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 500);
    $removeReceipt = isset($_POST['remove_receipt']) && $_POST['remove_receipt'] === '1';

    if (!is_valid_date($txDate)) {
        throw new RuntimeException('Format tanggal transaksi tidak valid.');
    }
    if (!is_valid_time($txTime)) {
        throw new RuntimeException('Format jam transaksi tidak valid.');
    }
    if ($amountCents === null || $amountCents <= 0) {
        throw new RuntimeException('Nominal transaksi harus berupa angka positif yang valid.');
    }
    if ($description === '') {
        throw new RuntimeException('Catatan / uraian transaksi wajib diisi.');
    }

    $newReceipt = null;
    if (isset($_FILES['receipt'])) {
        $newReceipt = handle_receipt_upload($_FILES['receipt']);
    }

    // Jika transaksi merupakan bagian dari Transfer Antar Rekening, perbarui kedua sisinya secara atomik
    if (!empty($existing['transfer_group_id'])) {
        $groupId = (string) $existing['transfer_group_id'];
        db()->beginTransaction();

        $rPath = $existing['receipt_path'];
        $rName = $existing['receipt_original_name'];
        $rMime = $existing['receipt_mime'];

        if ($newReceipt !== null) {
            delete_receipt_file($rPath);
            $rPath = $newReceipt['path'];
            $rName = $newReceipt['original_name'];
            $rMime = $newReceipt['mime'];
        } elseif ($removeReceipt) {
            delete_receipt_file($rPath);
            $rPath = null;
            $rName = null;
            $rMime = null;
        }

        // Update sisi yang sedang diedit
        $updSelf = db()->prepare(
            'UPDATE transactions
             SET transaction_date = :tx_date,
                 transaction_time = :tx_time,
                 amount = :amount,
                 reference_no = :ref,
                 description = :desc,
                 receipt_path = :r_path,
                 receipt_original_name = :r_name,
                 receipt_mime = :r_mime
             WHERE id = :id'
        );
        $updSelf->execute([
            ':tx_date' => $txDate,
            ':tx_time' => $txTime !== '' ? $txTime : null,
            ':amount' => cents_to_db_decimal($amountCents),
            ':ref' => $referenceNo !== '' ? $referenceNo : null,
            ':desc' => $description,
            ':r_path' => $rPath,
            ':r_name' => $rName,
            ':r_mime' => $rMime,
            ':id' => $txId,
        ]);

        // Sinkronkan tanggal, jam, nominal, dan nomor referensi sisi pasangan
        $updPair = db()->prepare(
            'UPDATE transactions
             SET transaction_date = :tx_date,
                 transaction_time = :tx_time,
                 amount = :amount,
                 reference_no = :ref
             WHERE transfer_group_id = :gid AND id <> :id'
        );
        $updPair->execute([
            ':tx_date' => $txDate,
            ':tx_time' => $txTime !== '' ? $txTime : null,
            ':amount' => cents_to_db_decimal($amountCents),
            ':ref' => $referenceNo !== '' ? $referenceNo : null,
            ':gid' => $groupId,
            ':id' => $txId,
        ]);

        db()->commit();
        log_activity(
            'tx_update',
            'transfer',
            sprintf(
                'Mengubah transfer antar rekening menjadi %s (Ref: %s, tgl %s)',
                format_rupiah_cents($amountCents),
                $referenceNo !== '' ? $referenceNo : '-',
                $txDate
            ),
            $groupId
        );
        flash('success', 'Data transfer antar rekening (keluar & masuk) berhasil diperbarui.');
        redirect($returnUrl);
    }

    // Transaksi reguler
    $accountId = (int) ($_POST['account_id'] ?? $existing['account_id']);
    $type = (string) ($_POST['type'] ?? $existing['type']);
    $categoryId = (int) ($_POST['category_id'] ?? $existing['category_id']);

    if ($accountId <= 0 || !in_array($type, ['income', 'expense'], true)) {
        throw new RuntimeException('Rekening bank dan jenis transaksi tidak valid.');
    }

    $catStmt = db()->prepare(
        'SELECT id, is_transfer FROM categories WHERE id = :id AND account_id = :account_id AND type = :type LIMIT 1'
    );
    $catStmt->execute([
        ':id' => $categoryId,
        ':account_id' => $accountId,
        ':type' => $type,
    ]);
    $category = $catStmt->fetch();
    if (!$category) {
        throw new RuntimeException('Kategori tidak sesuai dengan rekening bank dan jenis transaksi yang dipilih.');
    }
    if ((int) $category['is_transfer'] === 1 && $type === 'income') {
        throw new RuntimeException('Kategori Transfer Masuk hanya untuk mutasi transfer otomatis.');
    }

    $rPath = $existing['receipt_path'];
    $rName = $existing['receipt_original_name'];
    $rMime = $existing['receipt_mime'];

    if ($newReceipt !== null) {
        delete_receipt_file($rPath);
        $rPath = $newReceipt['path'];
        $rName = $newReceipt['original_name'];
        $rMime = $newReceipt['mime'];
    } elseif ($removeReceipt) {
        delete_receipt_file($rPath);
        $rPath = null;
        $rName = null;
        $rMime = null;
    }

    $upd = db()->prepare(
        'UPDATE transactions
         SET account_id = :account_id,
             category_id = :category_id,
             type = :type,
             transaction_date = :tx_date,
             transaction_time = :tx_time,
             amount = :amount,
             reference_no = :ref,
             description = :desc,
             receipt_path = :r_path,
             receipt_original_name = :r_name,
             receipt_mime = :r_mime
         WHERE id = :id'
    );
    $upd->execute([
        ':account_id' => $accountId,
        ':category_id' => $categoryId,
        ':type' => $type,
        ':tx_date' => $txDate,
        ':tx_time' => $txTime !== '' ? $txTime : null,
        ':amount' => cents_to_db_decimal($amountCents),
        ':ref' => $referenceNo !== '' ? $referenceNo : null,
        ':desc' => $description,
        ':r_path' => $rPath,
        ':r_name' => $rName,
        ':r_mime' => $rMime,
        ':id' => $txId,
    ]);

    log_activity(
        'tx_update',
        'transaction',
        sprintf(
            'Mengubah transaksi #%d menjadi %s %s (tgl %s, Ref: %s): %s',
            $txId,
            $type === 'income' ? 'pemasukan' : 'pengeluaran',
            format_rupiah_cents($amountCents),
            $txDate,
            $referenceNo !== '' ? $referenceNo : '-',
            mb_substr($description, 0, 120)
        ),
        $txId
    );

    flash('success', 'Transaksi berhasil diperbarui.');
    redirect($returnUrl);
}

function handle_delete_transaction(string $returnUrl): never
{
    $txId = (int) ($_POST['id'] ?? 0);
    if ($txId <= 0) {
        throw new RuntimeException('ID transaksi tidak valid.');
    }

    $stmt = db()->prepare('SELECT id, transfer_group_id, receipt_path, type, amount, description FROM transactions WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $txId]);
    $tx = $stmt->fetch();
    if (!$tx) {
        throw new RuntimeException('Transaksi tidak ditemukan atau sudah dihapus.');
    }

    if (!empty($tx['transfer_group_id'])) {
        $groupId = (string) $tx['transfer_group_id'];
        $gStmt = db()->prepare('SELECT receipt_path FROM transactions WHERE transfer_group_id = :gid');
        $gStmt->execute([':gid' => $groupId]);
        $receipts = $gStmt->fetchAll(PDO::FETCH_COLUMN);

        db()->beginTransaction();
        $del = db()->prepare('DELETE FROM transactions WHERE transfer_group_id = :gid');
        $del->execute([':gid' => $groupId]);
        db()->commit();

        foreach ($receipts as $rp) {
            delete_receipt_file($rp);
        }

        log_activity(
            'tx_delete',
            'transfer',
            sprintf('Menghapus pasangan transfer %s: %s', format_rupiah($tx['amount']), mb_substr((string) $tx['description'], 0, 120)),
            $groupId
        );

        flash('success', 'Pasangan transfer antar rekening (keluar & masuk) berhasil dihapus.');
        redirect($returnUrl);
    }

    $del = db()->prepare('DELETE FROM transactions WHERE id = :id');
    $del->execute([':id' => $txId]);
    delete_receipt_file($tx['receipt_path']);

    log_activity(
        'tx_delete',
        'transaction',
        sprintf(
            'Menghapus transaksi #%d (%s %s): %s',
            $txId,
            $tx['type'] === 'income' ? 'pemasukan' : 'pengeluaran',
            format_rupiah($tx['amount']),
            mb_substr((string) $tx['description'], 0, 120)
        ),
        $txId
    );

    flash('success', 'Transaksi berhasil dihapus.');
    redirect($returnUrl);
}

function handle_transfer_between_accounts(): never
{
    $fromId = (int) ($_POST['from_account_id'] ?? 0);
    $toId = (int) ($_POST['to_account_id'] ?? 0);
    $txDate = trim((string) ($_POST['transaction_date'] ?? ''));
    $txTime = trim((string) ($_POST['transaction_time'] ?? ''));
    $amountCents = parse_money_to_cents((string) ($_POST['amount'] ?? ''));
    $adminFeeRaw = trim((string) ($_POST['admin_fee'] ?? ''));
    $adminFeeCents = 0;

    if ($adminFeeRaw !== '') {
        $parsedFee = parse_money_to_cents($adminFeeRaw, true);
        if ($parsedFee === null || $parsedFee < 0) {
            throw new RuntimeException('Format biaya admin transfer tidak valid.');
        }
        $adminFeeCents = $parsedFee;
    }

    $referenceNo = mb_substr(trim((string) ($_POST['reference_no'] ?? '')), 0, 100);
    $note = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 420);

    if ($fromId <= 0 || $toId <= 0) {
        throw new RuntimeException('Pilih rekening asal dan rekening tujuan.');
    }
    if ($fromId === $toId) {
        throw new RuntimeException('Rekening asal dan tujuan tidak boleh sama.');
    }
    if (!is_valid_date($txDate)) {
        throw new RuntimeException('Format tanggal transfer tidak valid.');
    }
    if (!is_valid_time($txTime)) {
        throw new RuntimeException('Format jam transfer tidak valid.');
    }
    if ($amountCents === null || $amountCents <= 0) {
        throw new RuntimeException('Nominal transfer harus berupa angka positif.');
    }

    $accStmt = db()->prepare('SELECT id, bank_code, bank_name, is_active FROM accounts WHERE id IN (:from_id, :to_id)');
    $accStmt->execute([':from_id' => $fromId, ':to_id' => $toId]);
    $accs = [];
    foreach ($accStmt->fetchAll() as $row) {
        $accs[(int) $row['id']] = $row;
    }

    if (!isset($accs[$fromId], $accs[$toId])) {
        throw new RuntimeException('Rekening asal atau tujuan tidak ditemukan.');
    }
    if ((int) $accs[$fromId]['is_active'] !== 1 || (int) $accs[$toId]['is_active'] !== 1) {
        throw new RuntimeException('Pastikan kedua rekening dalam status aktif.');
    }

    $fromAcc = $accs[$fromId];
    $toAcc = $accs[$toId];

    // Cari kategori Transfer Keluar (from) dan Transfer Masuk (to)
    $catOutStmt = db()->prepare(
        "SELECT id FROM categories WHERE account_id = :aid AND type = 'expense' AND is_transfer = 1 ORDER BY sort_order ASC LIMIT 1"
    );
    $catOutStmt->execute([':aid' => $fromId]);
    $catOutId = (int) ($catOutStmt->fetchColumn() ?: 0);

    $catInStmt = db()->prepare(
        "SELECT id FROM categories WHERE account_id = :aid AND type = 'income' AND is_transfer = 1 ORDER BY sort_order ASC LIMIT 1"
    );
    $catInStmt->execute([':aid' => $toId]);
    $catInId = (int) ($catInStmt->fetchColumn() ?: 0);

    if ($catOutId <= 0 || $catInId <= 0) {
        throw new RuntimeException('Kategori Transfer untuk salah satu rekening belum tersedia di database.');
    }

    $adminCatId = 0;
    if ($adminFeeCents > 0) {
        $admStmt = db()->prepare(
            "SELECT id FROM categories
             WHERE account_id = :aid AND type = 'expense' AND is_transfer = 0
               AND (slug LIKE '%admin%' OR LOWER(name) LIKE '%admin%')
             ORDER BY sort_order ASC LIMIT 1"
        );
        $admStmt->execute([':aid' => $fromId]);
        $adminCatId = (int) ($admStmt->fetchColumn() ?: 0);
        if ($adminCatId <= 0) {
            throw new RuntimeException('Kategori Biaya Admin untuk ' . $fromAcc['bank_name'] . ' belum ditemukan.');
        }
    }

    $receipt = null;
    if (isset($_FILES['receipt'])) {
        $receipt = handle_receipt_upload($_FILES['receipt']);
    }

    $groupId = generate_uuid_v4();
    if ($referenceNo === '') {
        $referenceNo = 'TRF-' . str_replace('-', '', $txDate) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    }

    $suffix = $note !== '' ? ': ' . $note : '';
    $descOut = mb_substr('Transfer ke ' . $toAcc['bank_name'] . $suffix, 0, 500);
    $descIn = mb_substr('Transfer dari ' . $fromAcc['bank_name'] . $suffix, 0, 500);

    db()->beginTransaction();

    $insertSql = 'INSERT INTO transactions
        (account_id, category_id, user_id, type, transaction_date, transaction_time, amount, reference_no, description, receipt_path, receipt_original_name, receipt_mime, transfer_group_id, counterparty_account_id)
        VALUES
        (:account_id, :category_id, :user_id, :type, :tx_date, :tx_time, :amount, :ref, :desc, :r_path, :r_name, :r_mime, :gid, :cp_id)';
    $stmt = db()->prepare($insertSql);

    // Mutasi Keluar (Rekening Asal)
    $stmt->execute([
        ':account_id' => $fromId,
        ':category_id' => $catOutId,
        ':user_id' => current_user_id(),
        ':type' => 'expense',
        ':tx_date' => $txDate,
        ':tx_time' => $txTime !== '' ? $txTime : null,
        ':amount' => cents_to_db_decimal($amountCents),
        ':ref' => $referenceNo,
        ':desc' => $descOut,
        ':r_path' => $receipt['path'] ?? null,
        ':r_name' => $receipt['original_name'] ?? null,
        ':r_mime' => $receipt['mime'] ?? null,
        ':gid' => $groupId,
        ':cp_id' => $toId,
    ]);

    // Mutasi Masuk (Rekening Tujuan)
    $stmt->execute([
        ':account_id' => $toId,
        ':category_id' => $catInId,
        ':user_id' => current_user_id(),
        ':type' => 'income',
        ':tx_date' => $txDate,
        ':tx_time' => $txTime !== '' ? $txTime : null,
        ':amount' => cents_to_db_decimal($amountCents),
        ':ref' => $referenceNo,
        ':desc' => $descIn,
        ':r_path' => null,
        ':r_name' => null,
        ':r_mime' => null,
        ':gid' => $groupId,
        ':cp_id' => $fromId,
    ]);

    // Catat biaya admin transfer jika ada (bukan transfer_group agar tetap dihitung sebagai pengeluaran biaya admin)
    if ($adminFeeCents > 0 && $adminCatId > 0) {
        $stmt->execute([
            ':account_id' => $fromId,
            ':category_id' => $adminCatId,
            ':user_id' => current_user_id(),
            ':type' => 'expense',
            ':tx_date' => $txDate,
            ':tx_time' => $txTime !== '' ? $txTime : null,
            ':amount' => cents_to_db_decimal($adminFeeCents),
            ':ref' => $referenceNo,
            ':desc' => 'Biaya admin transfer ' . $fromAcc['bank_code'] . ' ke ' . $toAcc['bank_code'],
            ':r_path' => null,
            ':r_name' => null,
            ':r_mime' => null,
            ':gid' => null,
            ':cp_id' => null,
        ]);
    }

    db()->commit();

    $msg = sprintf(
        'Transfer %s dari %s ke %s berhasil dicatat berpasangan (Ref: %s).',
        format_rupiah_cents($amountCents),
        $fromAcc['bank_name'],
        $toAcc['bank_name'],
        $referenceNo
    );
    if ($adminFeeCents > 0) {
        $msg .= ' Biaya admin ' . format_rupiah_cents($adminFeeCents) . ' ikut tercatat.';
    }

    log_activity(
        'tx_transfer',
        'transfer',
        sprintf(
            'Transfer %s dari %s ke %s (Ref: %s)%s',
            format_rupiah_cents($amountCents),
            $fromAcc['bank_name'],
            $toAcc['bank_name'],
            $referenceNo,
            $adminFeeCents > 0 ? ' + biaya admin ' . format_rupiah_cents($adminFeeCents) : ''
        ),
        $groupId
    );

    flash('success', $msg);
    redirect('index.php?page=transfer');
}

