<?php
$availableYears = get_available_years();
$selectedYear = (int) ($_GET['year'] ?? now_wib('Y'));
if ($selectedYear < 2000 || $selectedYear > 2100) {
    $selectedYear = (int) now_wib('Y');
}
if (!in_array($selectedYear, $availableYears, true)) {
    $availableYears[] = $selectedYear;
    rsort($availableYears);
}

$selectedMonth = (int) ($_GET['month'] ?? 0); // 0 = semua bulan dalam tahun terpilih
$months = indo_months();
$monthsShort = indo_months_short();

$recap = get_special_income_recap($selectedYear);

// Siapkan data grafik untuk rekap khusus
$chartSiplah = [];
$chartGajiBri = [];
$chartSertifBtn = [];
for ($m = 1; $m <= 12; $m++) {
    $chartSiplah[] = cents_to_float($recap['months'][$m]['siplah']);
    $chartGajiBri[] = cents_to_float($recap['months'][$m]['gaji_bri']);
    $chartSertifBtn[] = cents_to_float($recap['months'][$m]['sertifikasi_btn']);
}

// Ringkasan filter transaksi tahun/bulan terpilih
if ($selectedMonth >= 1 && $selectedMonth <= 12) {
    $startDate = sprintf('%04d-%02d-01', $selectedYear, $selectedMonth);
    $endDate = (new DateTimeImmutable($startDate, new DateTimeZone('Asia/Jakarta')))->format('Y-m-t');
    $periodLabel = $months[$selectedMonth] . ' ' . $selectedYear;
} else {
    $startDate = sprintf('%04d-01-01', $selectedYear);
    $endDate = sprintf('%04d-12-31', $selectedYear);
    $periodLabel = 'Tahun ' . $selectedYear;
}

$periodFilters = [
    'date_from' => $startDate,
    'date_to' => $endDate,
    'include_transfers' => '0',
];
$periodSummary = summarize_transactions($periodFilters);

// Rekap per kategori pada periode terpilih
$catRecapStmt = db()->prepare("
    SELECT
        a.bank_code,
        a.bank_name,
        c.name AS category_name,
        c.type,
        COUNT(t.id) AS tx_count,
        COALESCE(SUM(t.amount), 0) AS total_amount
    FROM transactions t
    JOIN accounts a ON a.id = t.account_id
    JOIN categories c ON c.id = t.category_id
    WHERE t.transaction_date BETWEEN :start AND :end
      AND c.is_transfer = 0
    GROUP BY a.bank_code, a.bank_name, c.name, c.type, a.sort_order, c.sort_order
    ORDER BY a.sort_order ASC, c.type ASC, total_amount DESC
");
$catRecapStmt->execute([':start' => $startDate, ':end' => $endDate]);
$catRecapRows = $catRecapStmt->fetchAll();

$exportTxQuery = http_build_query([
    'date_from' => $startDate,
    'date_to' => $endDate,
    'include_transfers' => '1',
]);
?>

<!-- Kop Cetak A4 -->
<div class="print-header print-only">
    <div class="print-title">LAPORAN &amp; REKAP KEUANGAN — <?= e(APP_NAME) ?></div>
    <div class="print-meta">
        Periode: <?= e($periodLabel) ?> &bull; Zona Waktu: Asia/Jakarta (WIB) &bull; Dicetak: <?= e(now_wib('d/m/Y H:i')) ?> WIB
    </div>
</div>

<!-- Toolbar Filter & Export -->
<section class="card no-print">
    <form method="GET" action="<?= e(url('index.php')) ?>" class="report-toolbar">
        <input type="hidden" name="page" value="reports">

        <div class="report-toolbar-left">
            <div class="form-group inline-field">
                <label for="repYear">Tahun</label>
                <select id="repYear" name="year">
                    <?php foreach ($availableYears as $yr): ?>
                        <option value="<?= $yr ?>" <?= $yr === $selectedYear ? 'selected' : '' ?>><?= $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group inline-field">
                <label for="repMonth">Bulan (Rincian Kategori)</label>
                <select id="repMonth" name="month">
                    <option value="0" <?= $selectedMonth === 0 ? 'selected' : '' ?>>Semua Bulan (1 Tahun)</option>
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $selectedMonth === $m ? 'selected' : '' ?>><?= e($months[$m]) ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Tampilkan</button>
        </div>

        <div class="report-toolbar-right">
            <a href="<?= e(url('exports/export_csv.php?mode=recap&year=' . $selectedYear)) ?>" class="btn btn-outline btn-sm">CSV Rekap</a>
            <a href="<?= e(url('exports/export_excel.php?mode=recap&year=' . $selectedYear)) ?>" class="btn btn-outline btn-sm">Excel Rekap</a>
            <a href="<?= e(url('exports/export_csv.php?' . $exportTxQuery)) ?>" class="btn btn-outline btn-sm">CSV Transaksi</a>
            <button type="button" class="btn btn-accent btn-sm" onclick="window.print()">Cetak / PDF A4</button>
        </div>
    </form>
</section>

<!-- KPI Rekap Khusus -->
<section class="kpi-row">
    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">SIPLah BRI (<?= $selectedYear ?>)</span>
            <span class="bank-pill bank-bri">BRI</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($recap['totals']['siplah'])) ?></div>
        <div class="kpi-foot">Pencairan Dana SIPLah setahun</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Gaji BRI (<?= $selectedYear ?>)</span>
            <span class="bank-pill bank-bri">BRI</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($recap['totals']['gaji_bri'])) ?></div>
        <div class="kpi-foot">Total Gaji masuk rekening BRI</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Sertifikasi BTN (<?= $selectedYear ?>)</span>
            <span class="bank-pill bank-btn">BTN</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($recap['totals']['sertifikasi_btn'])) ?></div>
        <div class="kpi-foot">Total Gaji Sertifikasi rekening BTN</div>
    </div>
</section>

<!-- Tabel Matriks Rekap Khusus Pemasukan 12 Bulan -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Rekap Khusus Pemasukan <?= $selectedYear ?></h2>
            <p class="card-subtitle">Pencairan Dana SIPLah (BRI), Gaji (BRI), dan Gaji Sertifikasi (BTN) per bulan</p>
        </div>
        <span class="badge badge-navy">Total: <?= e(format_rupiah_cents($recap['totals']['grand_total'])) ?></span>
    </div>

    <div class="table-responsive">
        <table class="data-table table-bordered">
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th class="text-right">SIPLah (BRI)</th>
                    <th class="text-right">Gaji (BRI)</th>
                    <th class="text-right">Sertifikasi (BTN)</th>
                    <th class="text-right">Total Bulanan</th>
                </tr>
            </thead>
            <tbody>
                <?php for ($m = 1; $m <= 12; $m++):
                    $row = $recap['months'][$m];
                    $isHighlight = $selectedMonth === $m;
                ?>
                    <tr class="<?= $isHighlight ? 'row-highlight' : '' ?>">
                        <td class="whitespace-nowrap"><strong><?= e($months[$m]) ?></strong></td>
                        <td class="text-right money whitespace-nowrap"><?= $row['siplah'] > 0 ? e(format_rupiah_cents($row['siplah'])) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-right money whitespace-nowrap"><?= $row['gaji_bri'] > 0 ? e(format_rupiah_cents($row['gaji_bri'])) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-right money whitespace-nowrap"><?= $row['sertifikasi_btn'] > 0 ? e(format_rupiah_cents($row['sertifikasi_btn'])) : '<span class="text-muted">-</span>' ?></td>
                        <td class="text-right money whitespace-nowrap"><strong><?= $row['row_total'] > 0 ? e(format_rupiah_cents($row['row_total'])) : '<span class="text-muted">-</span>' ?></strong></td>
                    </tr>
                <?php endfor; ?>
            </tbody>
            <tfoot>
                <tr class="row-total">
                    <td>TOTAL TAHUN <?= $selectedYear ?></td>
                    <td class="text-right money"><?= e(format_rupiah_cents($recap['totals']['siplah'])) ?></td>
                    <td class="text-right money"><?= e(format_rupiah_cents($recap['totals']['gaji_bri'])) ?></td>
                    <td class="text-right money"><?= e(format_rupiah_cents($recap['totals']['sertifikasi_btn'])) ?></td>
                    <td class="text-right money"><?= e(format_rupiah_cents($recap['totals']['grand_total'])) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<!-- Grafik Rekap Khusus -->
<section class="card no-print">
    <div class="card-header">
        <div>
            <h2 class="card-title">Grafik Pemasukan SIPLah, Gaji &amp; Sertifikasi (<?= $selectedYear ?>)</h2>
            <p class="card-subtitle">Distribusi bulanan per sumber penerimaan utama</p>
        </div>
    </div>
    <div class="chart-wrap chart-wrap-lg">
        <canvas id="chartSpecialRecap"></canvas>
    </div>
</section>

<!-- Rincian Per Kategori -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Rekap Per Kategori — <?= e($periodLabel) ?></h2>
            <p class="card-subtitle">
                Masuk: <strong class="money text-income"><?= e(format_rupiah_cents($periodSummary['real_income_cents'])) ?></strong> &bull;
                Keluar: <strong class="money text-expense"><?= e(format_rupiah_cents($periodSummary['real_expense_cents'])) ?></strong> &bull;
                Selisih: <strong class="money text-navy"><?= e(format_rupiah_cents($periodSummary['real_net_cents'])) ?></strong>
            </p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table table-bordered">
            <thead>
                <tr>
                    <th>Bank</th>
                    <th>Jenis</th>
                    <th>Kategori</th>
                    <th class="text-center">Jumlah Transaksi</th>
                    <th class="text-right">Total Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($catRecapRows)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell">Belum ada transaksi non-transfer pada periode <?= e($periodLabel) ?>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($catRecapRows as $cr): $isInc = $cr['type'] === 'income'; ?>
                        <tr>
                            <td><span class="bank-pill <?= strtoupper($cr['bank_code']) === 'BRI' ? 'bank-bri' : 'bank-btn' ?>"><?= e($cr['bank_code']) ?></span></td>
                            <td>
                                <span class="badge <?= $isInc ? 'badge-success' : 'badge-orange-soft' ?>">
                                    <?= $isInc ? 'Pemasukan' : 'Pengeluaran' ?>
                                </span>
                            </td>
                            <td><strong><?= e($cr['category_name']) ?></strong></td>
                            <td class="text-center"><?= (int) $cr['tx_count'] ?></td>
                            <td class="text-right money <?= $isInc ? 'text-income' : 'text-expense' ?>">
                                <?= $isInc ? '+' : '-' ?> <?= e(format_rupiah($cr['total_amount'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Blok tanda tangan khusus saat Print / PDF A4 -->
<div class="print-signature print-only">
    <div></div>
    <div class="sig-box">
        <div>Jakarta, <?= e(format_date_id(now_wib('Y-m-d'), false)) ?></div>
        <div>Mengetahui / Bendahara,</div>
        <div class="sig-space"></div>
        <div class="sig-name"><?= e(current_user()['name'] ?? '_____________________') ?></div>
    </div>
</div>

<script>
    window.RECAP_CHART_DATA = {
        labels: <?= json_encode(array_values($monthsShort), JSON_UNESCAPED_UNICODE) ?>,
        siplah: <?= json_encode($chartSiplah) ?>,
        gajiBri: <?= json_encode($chartGajiBri) ?>,
        sertifBtn: <?= json_encode($chartSertifBtn) ?>
    };
</script>

