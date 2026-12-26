<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_auth();

/**
 * Ekspor Excel (.xls / Spreadsheet HTML Table berformat rapi)
 * Langsung terbuka rapi di Microsoft Excel & LibreOffice Calc dengan angka numerik.
 */
$mode = (string) ($_GET['mode'] ?? 'transactions');
$timestamp = now_wib('Ymd_His');

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

if ($mode === 'recap') {
    $year = (int) ($_GET['year'] ?? now_wib('Y'));
    if ($year < 2000 || $year > 2100) {
        $year = (int) now_wib('Y');
    }
    $recap = get_special_income_recap($year);
    $months = indo_months();
    header('Content-Disposition: attachment; filename="rekap_pemasukan_' . $year . '_' . $timestamp . '.xls"');
    log_activity('export_excel', 'export', 'Mengekspor Excel rekap khusus pemasukan tahun ' . $year . '.');

    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:x="urn:schemas-microsoft-com:office:excel">
    <head>
        <meta charset="UTF-8">
        <style>
            table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
            th { background: #0f2b5b; color: #ffffff; font-weight: bold; padding: 6px 10px; border: 1px solid #0f2b5b; }
            td { padding: 5px 10px; border: 1px solid #cbd5e1; }
            .num { mso-number-format: "#,##0.00"; text-align: right; }
            .total td { background: #e2e8f0; font-weight: bold; }
            .title { font-size: 14pt; font-weight: bold; color: #0f2b5b; border: none; }
            .meta { color: #475569; border: none; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="5" class="title"><?= e(APP_NAME) ?> — Rekap Pemasukan Tahun <?= $year ?></td></tr>
            <tr><td colspan="5" class="meta">Dicetak: <?= e(now_wib('d/m/Y H:i')) ?> WIB</td></tr>
            <tr><td colspan="5" style="border:none;"></td></tr>
            <tr>
                <th>Bulan</th>
                <th>Pencairan Dana SIPLah (BRI)</th>
                <th>Gaji (BRI)</th>
                <th>Gaji Sertifikasi (BTN)</th>
                <th>Total Bulanan (Rp)</th>
            </tr>
            <?php for ($m = 1; $m <= 12; $m++): $r = $recap['months'][$m]; ?>
            <tr>
                <td><?= e($months[$m]) ?></td>
                <td class="num"><?= number_format(cents_to_float($r['siplah']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($r['gaji_bri']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($r['sertifikasi_btn']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($r['row_total']), 2, '.', '') ?></td>
            </tr>
            <?php endfor; ?>
            <tr class="total">
                <td>TOTAL <?= $year ?></td>
                <td class="num"><?= number_format(cents_to_float($recap['totals']['siplah']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($recap['totals']['gaji_bri']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($recap['totals']['sertifikasi_btn']), 2, '.', '') ?></td>
                <td class="num"><?= number_format(cents_to_float($recap['totals']['grand_total']), 2, '.', '') ?></td>
            </tr>
        </table>
    </body>
    </html>
    <?php
    exit;
}

$filters = [
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'account' => $_GET['account'] ?? 'all',
    'type' => $_GET['type'] ?? '',
    'category_id' => $_GET['category_id'] ?? '',
    'include_transfers' => $_GET['include_transfers'] ?? '1',
    'q' => $_GET['q'] ?? '',
];

$rows = query_transactions($filters);
$summary = summarize_transactions($filters);

header('Content-Disposition: attachment; filename="laporan_transaksi_' . $timestamp . '.xls"');
log_activity('export_excel', 'export', sprintf('Mengekspor Excel daftar transaksi (%d baris).', count($rows)));
echo "\xEF\xBB\xBF";
?>
<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 10.5pt; }
        th { background: #0f2b5b; color: #ffffff; font-weight: bold; padding: 6px 8px; border: 1px solid #0f2b5b; }
        td { padding: 5px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        .num { mso-number-format: "#,##0.00"; text-align: right; }
        .txt { mso-number-format: "\@"; }
        .total td { background: #eff6ff; font-weight: bold; }
        .title { font-size: 14pt; font-weight: bold; color: #0f2b5b; border: none; }
        .meta { color: #475569; border: none; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="10" class="title"><?= e(APP_NAME) ?> — Laporan Transaksi Keuangan</td></tr>
        <tr><td colspan="10" class="meta">Dicetak: <?= e(now_wib('d/m/Y H:i')) ?> WIB | Periode: <?= e(($filters['date_from'] ?: 'Awal') . ' s.d. ' . ($filters['date_to'] ?: 'Sekarang')) ?></td></tr>
        <tr><td colspan="10" style="border:none;"></td></tr>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Bank</th>
            <th>Jenis</th>
            <th>Kategori</th>
            <th>No. Referensi</th>
            <th>Catatan / Uraian</th>
            <th>Pemasukan (Rp)</th>
            <th>Pengeluaran (Rp)</th>
            <th>Dicatat Oleh</th>
        </tr>
        <?php $no = 1; foreach ($rows as $r): $isInc = $r['type'] === 'income'; $amt = number_format(cents_to_float(db_decimal_to_cents($r['amount'])), 2, '.', ''); ?>
        <tr>
            <td><?= $no++ ?></td>
            <td class="txt"><?= e($r['transaction_date']) ?></td>
            <td><?= e($r['bank_name']) ?></td>
            <td><?= $isInc ? 'Pemasukan' : 'Pengeluaran' ?><?= (int) $r['is_transfer'] === 1 ? ' (Transfer)' : '' ?></td>
            <td><?= e($r['category_name']) ?></td>
            <td class="txt"><?= e(csv_safe($r['reference_no'] ?? '-')) ?></td>
            <td><?= e(csv_safe($r['description'])) ?></td>
            <td class="num"><?= $isInc ? $amt : '0.00' ?></td>
            <td class="num"><?= $isInc ? '0.00' : $amt ?></td>
            <td><?= e($r['user_name']) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="total">
            <td colspan="7" style="text-align:right;">TOTAL KESELURUHAN (TERMASUK TRANSFER)</td>
            <td class="num"><?= number_format(cents_to_float($summary['total_income_cents']), 2, '.', '') ?></td>
            <td class="num"><?= number_format(cents_to_float($summary['total_expense_cents']), 2, '.', '') ?></td>
            <td></td>
        </tr>
        <tr class="total">
            <td colspan="7" style="text-align:right;">TOTAL MURNI (TANPA TRANSFER INTERNAL)</td>
            <td class="num"><?= number_format(cents_to_float($summary['real_income_cents']), 2, '.', '') ?></td>
            <td class="num"><?= number_format(cents_to_float($summary['real_expense_cents']), 2, '.', '') ?></td>
            <td class="num"><?= number_format(cents_to_float($summary['real_net_cents']), 2, '.', '') ?></td>
        </tr>
    </table>
</body>
</html>
<?php
exit;

