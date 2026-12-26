<?php
$currentYM = now_wib('Y-m');
$currentYear = (int) now_wib('Y');
$currentMonthNum = (int) now_wib('n');
$months = indo_months();
$currentMonthLabel = $months[$currentMonthNum] . ' ' . $currentYear;

$accounts = get_accounts_with_balances(false);
$totalCombinedCents = 0;
foreach ($accounts as $acc) {
    $totalCombinedCents += $acc['current_balance_cents'];
}

$monthlyBank = get_monthly_bank_summary($currentYM);
$monthIncomeCents = 0;
$monthExpenseCents = 0;
$bankChartLabels = [];
$bankChartIncome = [];
$bankChartExpense = [];

foreach ($monthlyBank as $mb) {
    $monthIncomeCents += $mb['income_cents'];
    $monthExpenseCents += $mb['expense_cents'];
    $bankChartLabels[] = $mb['bank_name'];
    $bankChartIncome[] = cents_to_float($mb['income_cents']);
    $bankChartExpense[] = cents_to_float($mb['expense_cents']);
}
$monthNetCents = $monthIncomeCents - $monthExpenseCents;

$trend = get_yearly_monthly_trend($currentYear);
$recentTx = query_transactions([], 8, 0);
$specialRecap = get_special_income_recap($currentYear);
?>

<!-- Hero Total Saldo Gabungan -->
<section class="hero-balance-grid">
    <div class="card hero-balance-card">
        <div class="hero-balance-top">
            <div>
                <span class="hero-label">Total Saldo Gabungan (BRI + BTN)</span>
                <div class="hero-amount money"><?= e(format_rupiah_cents($totalCombinedCents)) ?></div>
            </div>
            <div class="hero-badge-icon" aria-hidden="true">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/>
                    <path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/>
                    <path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/>
                </svg>
            </div>
        </div>
        <div class="hero-substats">
            <div class="substat">
                <span>Pemasukan <?= e($currentMonthLabel) ?></span>
                <strong class="money text-mint">+ <?= e(format_rupiah_cents($monthIncomeCents)) ?></strong>
            </div>
            <div class="substat">
                <span>Pengeluaran <?= e($currentMonthLabel) ?></span>
                <strong class="money text-amber">- <?= e(format_rupiah_cents($monthExpenseCents)) ?></strong>
            </div>
            <div class="substat">
                <span>Selisih Bulan Ini</span>
                <strong class="money"><?= ($monthNetCents >= 0 ? '+ ' : '') . e(format_rupiah_cents($monthNetCents)) ?></strong>
            </div>
        </div>
        <div class="hero-note">
            * Ringkasan pemasukan &amp; pengeluaran bulan berjalan mengecualikan mutasi transfer internal agar tidak terhitung ganda.
        </div>
    </div>

    <!-- Kartu Saldo Terpisah Per Bank -->
    <div class="bank-cards-stack">
        <?php foreach ($accounts as $acc):
            $isBri = strtoupper($acc['bank_code']) === 'BRI';
            $monthlyRow = null;
            foreach ($monthlyBank as $mb) {
                if ((int) $mb['id'] === (int) $acc['id']) {
                    $monthlyRow = $mb;
                    break;
                }
            }
        ?>
            <div class="card bank-balance-card <?= $isBri ? 'is-bri' : 'is-btn' ?>">
                <div class="bank-card-header">
                    <div class="bank-identity">
                        <span class="bank-chip <?= $isBri ? 'chip-bri' : 'chip-btn' ?>"><?= e($acc['bank_code']) ?></span>
                        <div>
                            <div class="bank-card-title"><?= e($acc['bank_name']) ?></div>
                            <div class="bank-card-num"><?= e(mask_account_number($acc['account_number'])) ?></div>
                        </div>
                    </div>
                    <?php if (can_edit()): ?>
                        <button type="button"
                                class="btn btn-xs btn-ghost"
                                data-open-tx-modal="create"
                                data-default-account="<?= (int) $acc['id'] ?>"
                                title="Catat transaksi <?= e($acc['bank_name']) ?>">
                            + Catat
                        </button>
                    <?php endif; ?>
                </div>
                <div class="bank-card-balance money"><?= e(format_rupiah_cents($acc['current_balance_cents'])) ?></div>
                <div class="bank-card-stats">
                    <div>
                        <small>Masuk Bln Ini</small>
                        <span class="money text-income">+<?= e(format_rupiah_cents($monthlyRow['income_cents'] ?? 0)) ?></span>
                    </div>
                    <div>
                        <small>Keluar Bln Ini</small>
                        <span class="money text-expense">-<?= e(format_rupiah_cents($monthlyRow['expense_cents'] ?? 0)) ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Ringkasan Cepat Sumber Pemasukan Utama Tahun Berjalan -->
<section class="kpi-row">
    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">SIPLah BRI (<?= $currentYear ?>)</span>
            <span class="bank-pill bank-bri">BRI</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($specialRecap['totals']['siplah'])) ?></div>
        <div class="kpi-foot">Akumulasi Pencairan Dana SIPLah</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Gaji BRI (<?= $currentYear ?>)</span>
            <span class="bank-pill bank-bri">BRI</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($specialRecap['totals']['gaji_bri'])) ?></div>
        <div class="kpi-foot">Akumulasi Pemasukan Gaji</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Sertifikasi BTN (<?= $currentYear ?>)</span>
            <span class="bank-pill bank-btn">BTN</span>
        </div>
        <div class="kpi-value money"><?= e(format_rupiah_cents($specialRecap['totals']['sertifikasi_btn'])) ?></div>
        <div class="kpi-foot">Akumulasi Gaji Sertifikasi</div>
    </div>
</section>

<!-- Grafik Chart.js -->
<section class="charts-grid">
    <div class="card chart-card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Perbandingan per Bank</h2>
                <p class="card-subtitle">Pemasukan vs Pengeluaran &bull; <?= e($currentMonthLabel) ?></p>
            </div>
            <span class="badge badge-navy">Bulan Ini</span>
        </div>
        <div class="chart-wrap">
            <canvas id="chartBankCompare"></canvas>
        </div>
    </div>

    <div class="card chart-card chart-wide">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tren Keuangan Bulanan <?= $currentYear ?></h2>
                <p class="card-subtitle">Pemasukan &amp; Pengeluaran murni gabungan BRI + BTN (tanpa transfer internal)</p>
            </div>
            <a href="<?= e(url('index.php?page=reports&year=' . $currentYear)) ?>" class="btn btn-xs btn-outline">Lihat Rekap</a>
        </div>
        <div class="chart-wrap">
            <canvas id="chartMonthlyTrend"></canvas>
        </div>
    </div>
</section>

<!-- Transaksi Terbaru -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Transaksi Terbaru</h2>
            <p class="card-subtitle">8 mutasi terakhir di rekening BRI &amp; BTN</p>
        </div>
        <div class="header-actions">
            <a href="<?= e(url('index.php?page=transfer')) ?>" class="btn btn-sm btn-outline">Transfer Bank</a>
            <a href="<?= e(url('index.php?page=transactions')) ?>" class="btn btn-sm btn-primary">Lihat Semua</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Bank</th>
                    <th>Kategori</th>
                    <th>Uraian / Referensi</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentTx)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell">
                            Belum ada transaksi tercatat. Klik tombol <strong>+ Catat Transaksi</strong> untuk memulai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentTx as $tx):
                        $isIncome = $tx['type'] === 'income';
                        $isBri = strtoupper($tx['bank_code']) === 'BRI';
                    ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="cell-primary"><?= e(format_date_id($tx['transaction_date'])) ?></div>
                                <?php if (!empty($tx['transaction_time'])): ?>
                                    <div class="cell-sub"><?= e(substr($tx['transaction_time'], 0, 5)) ?> WIB</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="bank-pill <?= $isBri ? 'bank-bri' : 'bank-btn' ?>"><?= e($tx['bank_code']) ?></span>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($tx['category_name']) ?></div>
                                <?php if ((int) $tx['is_transfer'] === 1): ?>
                                    <span class="badge badge-orange-soft">Transfer Internal</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($tx['description']) ?></div>
                                <?php if (!empty($tx['reference_no'])): ?>
                                    <div class="cell-sub">Ref: <?= e($tx['reference_no']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <span class="money-badge <?= $isIncome ? 'is-income' : 'is-expense' ?>">
                                    <?= $isIncome ? '+' : '-' ?> <?= e(format_rupiah($tx['amount'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
    window.DASHBOARD_CHART_DATA = {
        bankLabels: <?= json_encode($bankChartLabels, JSON_UNESCAPED_UNICODE) ?>,
        bankIncome: <?= json_encode($bankChartIncome) ?>,
        bankExpense: <?= json_encode($bankChartExpense) ?>,
        trendLabels: <?= json_encode($trend['labels'], JSON_UNESCAPED_UNICODE) ?>,
        trendIncome: <?= json_encode($trend['incomes']) ?>,
        trendExpense: <?= json_encode($trend['expenses']) ?>
    };
</script>

