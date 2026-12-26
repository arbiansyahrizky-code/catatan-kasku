<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
require_post_csrf();

$action = (string) ($_POST['action'] ?? '');

try {
    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $bankName = mb_substr(trim((string) ($_POST['bank_name'] ?? '')), 0, 60);
        $accountHolder = mb_substr(trim((string) ($_POST['account_holder'] ?? '')), 0, 100);
        $accountNumber = mb_substr(trim((string) ($_POST['account_number'] ?? '')), 0, 40);
        $description = mb_substr(trim((string) ($_POST['description'] ?? '')), 0, 255);
        $colorHex = trim((string) ($_POST['color_hex'] ?? '#1d4ed8'));
        $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

        $initialCents = parse_money_to_cents((string) ($_POST['initial_balance'] ?? '0'), true, true);
        if ($id <= 0) {
            throw new RuntimeException('ID rekening tidak valid.');
        }
        if ($bankName === '') {
            throw new RuntimeException('Label nama bank wajib diisi.');
        }
        if ($initialCents === null) {
            throw new RuntimeException('Format saldo awal tidak valid.');
        }
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colorHex)) {
            $colorHex = '#1d4ed8';
        }

        // Jika nomor rekening dikosongkan pada form yang opsional, simpan NULL
        $stmt = db()->prepare(
            'UPDATE accounts
             SET bank_name = :bank_name,
                 account_holder = :holder,
                 account_number = :num,
                 initial_balance = :init_bal,
                 color_hex = :color,
                 description = :desc,
                 is_active = :active
             WHERE id = :id'
        );
        $stmt->execute([
            ':bank_name' => $bankName,
            ':holder' => $accountHolder !== '' ? $accountHolder : null,
            ':num' => $accountNumber !== '' ? $accountNumber : null,
            ':init_bal' => cents_to_db_decimal($initialCents),
            ':color' => $colorHex,
            ':desc' => $description !== '' ? $description : null,
            ':active' => $isActive,
            ':id' => $id,
        ]);

        log_activity(
            'account_update',
            'account',
            sprintf('Memperbarui rekening %s (saldo awal %s, status %s).', $bankName, format_rupiah_cents($initialCents), $isActive ? 'aktif' : 'nonaktif'),
            $id
        );
        flash('success', 'Pengaturan rekening ' . $bankName . ' berhasil diperbarui.');
    } elseif ($action === 'add_category') {
        $accountId = (int) ($_POST['account_id'] ?? 0);
        $type = (string) ($_POST['type'] ?? '');
        $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);

        if ($accountId <= 0 || !in_array($type, ['income', 'expense'], true) || $name === '') {
            throw new RuntimeException('Bank, jenis, dan nama kategori wajib diisi.');
        }

        $slugBase = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $name) ?? 'kat');
        $slug = trim($slugBase, '_') . '_' . substr(bin2hex(random_bytes(2)), 0, 4);

        $maxSort = db()->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories WHERE account_id = :aid AND type = :type');
        $maxSort->execute([':aid' => $accountId, ':type' => $type]);
        $nextSort = (int) $maxSort->fetchColumn();

        $ins = db()->prepare(
            'INSERT INTO categories (account_id, name, type, slug, is_transfer, is_system, sort_order)
             VALUES (:aid, :name, :type, :slug, 0, 0, :sort_order)'
        );
        $ins->execute([
            ':aid' => $accountId,
            ':name' => $name,
            ':type' => $type,
            ':slug' => $slug,
            ':sort_order' => $nextSort,
        ]);

        $newCatId = (string) db()->lastInsertId();
        log_activity(
            'category_create',
            'category',
            sprintf('Menambah kategori %s "%s" pada rekening #%d.', $type === 'income' ? 'pemasukan' : 'pengeluaran', $name, $accountId),
            $newCatId
        );
        flash('success', 'Kategori baru "' . $name . '" berhasil ditambahkan.');
    } elseif ($action === 'delete_category') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $stmt = db()->prepare('SELECT id, name, is_system FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $catId]);
        $cat = $stmt->fetch();
        if (!$cat) {
            throw new RuntimeException('Kategori tidak ditemukan.');
        }
        if ((int) $cat['is_system'] === 1) {
            throw new RuntimeException('Kategori bawaan sistem tidak dapat dihapus.');
        }
        $useCheck = db()->prepare('SELECT COUNT(*) FROM transactions WHERE category_id = :id');
        $useCheck->execute([':id' => $catId]);
        if ((int) $useCheck->fetchColumn() > 0) {
            throw new RuntimeException('Kategori sudah digunakan oleh transaksi sehingga tidak dapat dihapus.');
        }
        db()->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $catId]);
        log_activity('category_delete', 'category', 'Menghapus kategori "' . $cat['name'] . '".', $catId);
        flash('success', 'Kategori "' . $cat['name'] . '" berhasil dihapus.');
    } else {
        flash('error', 'Aksi manajemen rekening tidak valid.');
    }
} catch (PDOException $e) {
    if (is_unique_violation($e)) {
        flash('error', 'Nama kategori sudah ada untuk rekening dan jenis transaksi tersebut.');
    } else {
        error_log('[ACCOUNT ACTION ERROR] ' . $e->getMessage());
        flash('error', 'Gagal menyimpan perubahan rekening.');
    }
} catch (RuntimeException $e) {
    flash('error', $e->getMessage());
}

redirect('index.php?page=accounts');

