<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_auth();

$mode = (string) ($_GET['mode'] ?? 'transactions');
$timestamp = now_wib('Ymd_His');

header('Content-Type: text/csv; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$out = fopen('php://output', 'w');
// UTF-8 BOM agar Excel langsung membaca karakter Indonesia dengan benar
fwrite($out, "\xEF\xBB\xBF");

if ($mode === 'recap') {
    $year = (int) ($_GET['year'] ?? now_wib('Y'));
    if ($year < 2000 || $year > 2100) {
        $year = (int) now_wib('Y');
    }
    $recap = get_special_income_recap($year);
    $months = indo_months();

    header('Content-Disposition: attachment; filename="rekap_pemasukan_' . $year . '_' . $timestamp . '.csv"');
    log_activity('export_csv', 'export', 'Mengekspor CSV rekap khusus pemasukan tahun ' . $year . '.');

    fputcsv($out, [csv_safe('Rekap Khusus Pemasukan Tahun ' . $year . ' (WIB)')]);
    fputcsv($out, ['Bulan', 'Pencairan Dana SIPLah (BRI)', 'Gaji (BRI)', 'Gaji Sertifikasi (BTN)', 'Total Bulanan']);

    for ($m = 1; $m <= 12; $m++) {
        $row = $recap['months'][$m];
        fputcsv($out, [
            csv_safe($months[$m]),
            number_format(cents_to_float($row['siplah']), 2, '.', ''),
            number_format(cents_to_float($row['gaji_bri']), 2, '.', ''),
            number_format(cents_to_float($row['sertifikasi_btn']), 2, '.', ''),
            number_format(cents_to_float($row['row_total']), 2, '.', ''),
        ]);
    }

    fputcsv($out, [
        'TOTAL TAHUN ' . $year,
        number_format(cents_to_float($recap['totals']['siplah']), 2, '.', ''),
        number_format(cents_to_float($recap['totals']['gaji_bri']), 2, '.', ''),
        number_format(cents_to_float($recap['totals']['sertifikasi_btn']), 2, '.', ''),
        number_format(cents_to_float($recap['totals']['grand_total']), 2, '.', ''),
    ]);

    fclose($out);
    exit;
}

// Mode default: daftar transaksi sesuai filter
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

header('Content-Disposition: attachment; filename="laporan_transaksi_' . $timestamp . '.csv"');
log_activity('export_csv', 'export', sprintf('Mengekspor CSV daftar transaksi (%d baris).', count($rows)));

fputcsv($out, [
    'No',
    'Tanggal (WIB)',
    'Jam',
    'Bank',
    'Jenis',
    'Kategori',
    'No. Referensi',
    'Catatan / Uraian',
    'Pemasukan (Rp)',
    'Pengeluaran (Rp)',
    'Transfer Internal',
    'Dicatat Oleh',
]);

$no = 1;
foreach ($rows as $r) {
    $isIncome = $r['type'] === 'income';
    $amountStr = number_format(cents_to_float(db_decimal_to_cents($r['amount'])), 2, '.', '');
    fputcsv($out, [
        $no++,
        csv_safe($r['transaction_date']),
        csv_safe($r['transaction_time'] ?? ''),
        csv_safe($r['bank_name']),
        $isIncome ? 'Pemasukan' : 'Pengeluaran',
        csv_safe($r['category_name']),
        csv_safe($r['reference_no'] ?? ''),
        csv_safe($r['description']),
        $isIncome ? $amountStr : '0.00',
        $isIncome ? '0.00' : $amountStr,
        (int) $r['is_transfer'] === 1 ? 'Ya' : 'Tidak',
        csv_safe($r['user_name']),
    ]);
}

fputcsv($out, []);
fputcsv($out, [
    '', '', '', '', '', '', '', 'TOTAL KESELURUHAN',
    number_format(cents_to_float($summary['total_income_cents']), 2, '.', ''),
    number_format(cents_to_float($summary['total_expense_cents']), 2, '.', ''),
    '',
    'Selisih: ' . number_format(cents_to_float($summary['net_cents']), 2, '.', ''),
]);
fputcsv($out, [
    '', '', '', '', '', '', '', 'TOTAL TANPA TRANSFER INTERNAL',
    number_format(cents_to_float($summary['real_income_cents']), 2, '.', ''),
    number_format(cents_to_float($summary['real_expense_cents']), 2, '.', ''),
    '',
    'Surplus/Defisit: ' . number_format(cents_to_float($summary['real_net_cents']), 2, '.', ''),
]);

fclose($out);
exit;

