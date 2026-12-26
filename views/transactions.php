<?php
/** @var array $globalAccounts */
$allCategories = get_categories(null, null, true);

$filters = [
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to' => trim((string) ($_GET['date_to'] ?? '')),
    'account' => trim((string) ($_GET['account'] ?? 'all')),
    'type' => trim((string) ($_GET['type'] ?? '')),
    'category_id' => trim((string) ($_GET['category_id'] ?? '')),
    'include_transfers' => trim((string) ($_GET['include_transfers'] ?? '1')),
    'q' => trim((string) ($_GET['q'] ?? '')),
];

$perPage = 25;
$currentPage = max(1, (int) ($_GET['p'] ?? 1));
$summary = summarize_transactions($filters);
$totalRows = $summary['total_rows'];
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$transactions = query_transactions($filters, $perPage, $offset);

$exportQuery = http_build_query($filters);
$currentReturnUrl = 'index.php?' . http_build_query(array_merge(['page' => 'transactions', 'p' => $currentPage], $filters));
?>

<!-- Kop cetak A4 -->
<div class="print-header print-only">
    <div class="print-title"><?= e(APP_NAME) ?> — Daftar Transaksi Keuangan</div>
    <div class="print-meta">
        Periode: <?= e(($filters['date_from'] !== '' ? format_date_id($filters['date_from'], false) : 'Awal') . ' s.d. ' . ($filters['date_to'] !== '' ? format_date_id($filters['date_to'], false) : 'Sekarang')) ?>
        &bull; Dicetak: <?= e(now_wib('d/m/Y H:i')) ?> WIB
    </div>
</div>

<!-- Panel Filter & Pencarian -->
<section class="card no-print">
    <form method="GET" action="<?= e(url('index.php')) ?>" class="filter-form">
        <input type="hidden" name="page" value="transactions">

        <div class="filter-grid">
            <div class="form-group">
                <label for="fDateFrom">Dari Tanggal</label>
                <input type="date" id="fDateFrom" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>

            <div class="form-group">
                <label for="fDateTo">Sampai Tanggal</label>
                <input type="date" id="fDateTo" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>

            <div class="form-group">
                <label for="fAccount">Bank</label>
                <select id="fAccount" name="account">
                    <option value="all" <?= $filters['account'] === 'all' ? 'selected' : '' ?>>Semua Bank (BRI &amp; BTN)</option>
                    <?php foreach ($globalAccounts as $acc): ?>
                        <option value="<?= e($acc['bank_code']) ?>" <?= strtoupper($filters['account']) === strtoupper($acc['bank_code']) ? 'selected' : '' ?>>
                            <?= e($acc['bank_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="fType">Jenis</label>
                <select id="fType" name="type">
                    <option value="" <?= $filters['type'] === '' ? 'selected' : '' ?>>Semua Jenis</option>
                    <option value="income" <?= $filters['type'] === 'income' ? 'selected' : '' ?>>Pemasukan</option>
                    <option value="expense" <?= $filters['type'] === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
                </select>
            </div>

            <div class="form-group">
                <label for="fCategory">Kategori</label>
                <select id="fCategory" name="category_id">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($allCategories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $filters['category_id'] === (string) $cat['id'] ? 'selected' : '' ?>>
                            [<?= e($cat['bank_code']) ?>] <?= e($cat['name']) ?> (<?= $cat['type'] === 'income' ? '+' : '-' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="fIncludeTrf">Transfer Internal</label>
                <select id="fIncludeTrf" name="include_transfers">
                    <option value="1" <?= $filters['include_transfers'] !== '0' ? 'selected' : '' ?>>Tampilkan Semua</option>
                    <option value="0" <?= $filters['include_transfers'] === '0' ? 'selected' : '' ?>>Sembunyikan Transfer</option>
                </select>
            </div>

            <div class="form-group filter-search">
                <label for="fKeyword">Kata Kunci</label>
                <input type="search" id="fKeyword" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari uraian, no. SP2D, invoice, kategori...">
            </div>
        </div>

        <div class="filter-actions">
            <div class="filter-actions-left">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
                <a href="<?= e(url('index.php?page=transactions')) ?>" class="btn btn-outline btn-sm">Reset</a>
            </div>
            <div class="filter-actions-right">
                <a href="<?= e(url('exports/export_csv.php?' . $exportQuery)) ?>" class="btn btn-outline btn-sm">Export CSV</a>
                <a href="<?= e(url('exports/export_excel.php?' . $exportQuery)) ?>" class="btn btn-outline btn-sm">Export Excel</a>
                <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Cetak / PDF</button>
            </div>
        </div>
    </form>
</section>

<!-- Ringkasan Hasil Filter -->
<section class="summary-strip">
    <div class="summary-chip">
        <span>Total Transaksi</span>
        <strong><?= number_format($summary['total_rows'], 0, ',', '.') ?> data</strong>
    </div>
    <div class="summary-chip">
        <span>Pemasukan (Murni)</span>
        <strong class="money text-income">+ <?= e(format_rupiah_cents($summary['real_income_cents'])) ?></strong>
    </div>
    <div class="summary-chip">
        <span>Pengeluaran (Murni)</span>
        <strong class="money text-expense">- <?= e(format_rupiah_cents($summary['real_expense_cents'])) ?></strong>
    </div>
    <div class="summary-chip">
        <span>Selisih Bersih</span>
        <strong class="money <?= $summary['real_net_cents'] >= 0 ? 'text-navy' : 'text-expense' ?>">
            <?= ($summary['real_net_cents'] >= 0 ? '+ ' : '') . e(format_rupiah_cents($summary['real_net_cents'])) ?>
        </strong>
    </div>
</section>

<!-- Tabel Transaksi -->
<section class="card">
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal (WIB)</th>
                    <th>Bank</th>
                    <th>Kategori</th>
                    <th>Uraian &amp; Referensi</th>
                    <th class="text-center">Bukti</th>
                    <th class="text-right">Nominal</th>
                    <?php if (can_edit()): ?>
                        <th class="text-center no-print">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="<?= can_edit() ? 7 : 6 ?>" class="empty-cell">
                            Tidak ada transaksi yang sesuai dengan filter saat ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx):
                        $isIncome = $tx['type'] === 'income';
                        $isBri = strtoupper($tx['bank_code']) === 'BRI';
                        $isTransfer = !empty($tx['transfer_group_id']);
                        $editPayload = [
                            'id' => (int) $tx['id'],
                            'account_id' => (int) $tx['account_id'],
                            'type' => $tx['type'],
                            'category_id' => (int) $tx['category_id'],
                            'transaction_date' => $tx['transaction_date'],
                            'transaction_time' => $tx['transaction_time'] ? substr($tx['transaction_time'], 0, 5) : '',
                            'amount' => number_format(cents_to_float(db_decimal_to_cents($tx['amount'])), 2, ',', '.'),
                            'reference_no' => $tx['reference_no'] ?? '',
                            'description' => $tx['description'],
                            'is_transfer' => $isTransfer ? 1 : 0,
                            'receipt_name' => $tx['receipt_original_name'] ?? '',
                            'receipt_url' => !empty($tx['receipt_path']) ? url('actions/receipt_download.php?id=' . (int) $tx['id']) : '',
                        ];
                    ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="cell-primary"><?= e(format_date_id($tx['transaction_date'])) ?></div>
                                <div class="cell-sub"><?= !empty($tx['transaction_time']) ? e(substr($tx['transaction_time'], 0, 5)) . ' WIB' : '-' ?></div>
                            </td>
                            <td>
                                <span class="bank-pill <?= $isBri ? 'bank-bri' : 'bank-btn' ?>"><?= e($tx['bank_code']) ?></span>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($tx['category_name']) ?></div>
                                <?php if ((int) $tx['is_transfer'] === 1): ?>
                                    <span class="badge badge-orange-soft">Transfer</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($tx['description']) ?></div>
                                <div class="cell-sub">
                                    <?php if (!empty($tx['reference_no'])): ?>
                                        <span>Ref: <strong><?= e($tx['reference_no']) ?></strong></span> &bull;
                                    <?php endif; ?>
                                    <span>Oleh: <?= e($tx['user_name']) ?></span>
                                </div>
                            </td>
                            <td class="text-center">
                                <?php if (!empty($tx['receipt_path'])): ?>
                                    <a href="<?= e(url('actions/receipt_download.php?id=' . (int) $tx['id'])) ?>"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-xs btn-ghost no-print"
                                       title="<?= e($tx['receipt_original_name'] ?: 'Lihat bukti') ?>">
                                        Lihat
                                    </a>
                                    <span class="print-only">Ada</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <span class="money-badge <?= $isIncome ? 'is-income' : 'is-expense' ?>">
                                    <?= $isIncome ? '+' : '-' ?> <?= e(format_rupiah($tx['amount'])) ?>
                                </span>
                            </td>
                            <?php if (can_edit()): ?>
                                <td class="text-center whitespace-nowrap no-print">
                                    <div class="action-btns">
                                        <button type="button"
                                                class="btn btn-xs btn-outline"
                                                data-open-tx-modal="edit"
                                                data-tx="<?= e(json_encode($editPayload, JSON_UNESCAPED_UNICODE)) ?>">
                                            Edit
                                        </button>
                                        <form method="POST"
                                              action="<?= e(url('actions/transaction_action.php')) ?>"
                                              class="inline-form"
                                              onsubmit="return confirm('<?= $isTransfer ? 'Hapus kedua sisi transfer antar rekening (keluar & masuk) ini?' : 'Yakin ingin menghapus transaksi ini?' ?>');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $tx['id'] ?>">
                                            <input type="hidden" name="return_url" value="<?= e($currentReturnUrl) ?>">
                                            <button type="submit" class="btn btn-xs btn-danger-outline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination no-print">
            <div class="pagination-info">
                Halaman <?= $currentPage ?> dari <?= $totalPages ?> (<?= number_format($totalRows, 0, ',', '.') ?> transaksi)
            </div>
            <div class="pagination-links">
                <?php if ($currentPage > 1): ?>
                    <a class="btn btn-xs btn-outline" href="<?= e(url('index.php?' . http_build_query(array_merge(['page' => 'transactions', 'p' => $currentPage - 1], $filters)))) ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($currentPage < $totalPages): ?>
                    <a class="btn btn-xs btn-outline" href="<?= e(url('index.php?' . http_build_query(array_merge(['page' => 'transactions', 'p' => $currentPage + 1], $filters)))) ?>">Berikutnya &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

