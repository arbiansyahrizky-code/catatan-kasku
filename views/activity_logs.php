<?php
$modules = activity_modules();
$filters = [
    'date_from' => trim((string) ($_GET['date_from'] ?? '')),
    'date_to' => trim((string) ($_GET['date_to'] ?? '')),
    'module' => trim((string) ($_GET['module'] ?? '')),
    'q' => trim((string) ($_GET['q'] ?? '')),
];

$perPage = 30;
$currentPage = max(1, (int) ($_GET['p'] ?? 1));
$totalRows = count_activity_logs($filters);
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($currentPage > $totalPages) {
    $currentPage = $totalPages;
}
$offset = ($currentPage - 1) * $perPage;
$logs = query_activity_logs($filters, $perPage, $offset);
$todayStats = get_activity_today_stats();
?>

<!-- Ringkasan Statistik Log -->
<section class="kpi-row">
    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Total Log (Sesuai Filter)</span>
            <span class="badge badge-navy">Audit</span>
        </div>
        <div class="kpi-value money"><?= number_format($totalRows, 0, ',', '.') ?></div>
        <div class="kpi-foot">Riwayat tersimpan aman di database</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Aktivitas Hari Ini (WIB)</span>
            <span class="badge badge-info">Hari Ini</span>
        </div>
        <div class="kpi-value money"><?= number_format($todayStats['total_today'], 0, ',', '.') ?></div>
        <div class="kpi-foot"><?= e(format_date_id(now_wib('Y-m-d'), false)) ?></div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-meta">
            <span class="kpi-title">Login Gagal Hari Ini</span>
            <span class="badge <?= $todayStats['failed_login_today'] > 0 ? 'badge-danger' : 'badge-success' ?>">Keamanan</span>
        </div>
        <div class="kpi-value money <?= $todayStats['failed_login_today'] > 0 ? 'text-expense' : '' ?>">
            <?= number_format($todayStats['failed_login_today'], 0, ',', '.') ?>
        </div>
        <div class="kpi-foot">Pantau percobaan akses tidak sah</div>
    </div>
</section>

<!-- Filter Log Aktivitas -->
<section class="card no-print">
    <form method="GET" action="<?= e(url('index.php')) ?>" class="filter-form">
        <input type="hidden" name="page" value="activity_logs">

        <div class="filter-grid">
            <div class="form-group">
                <label for="alDateFrom">Dari Tanggal</label>
                <input type="date" id="alDateFrom" name="date_from" value="<?= e($filters['date_from']) ?>">
            </div>

            <div class="form-group">
                <label for="alDateTo">Sampai Tanggal</label>
                <input type="date" id="alDateTo" name="date_to" value="<?= e($filters['date_to']) ?>">
            </div>

            <div class="form-group">
                <label for="alModule">Modul</label>
                <select id="alModule" name="module">
                    <option value="">Semua Modul</option>
                    <?php foreach ($modules as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $filters['module'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group filter-search">
                <label for="alKeyword">Kata Kunci</label>
                <input type="search" id="alKeyword" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari username, keterangan, IP, atau aksi...">
            </div>
        </div>

        <div class="filter-actions">
            <div class="filter-actions-left">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan Filter</button>
                <a href="<?= e(url('index.php?page=activity_logs')) ?>" class="btn btn-outline btn-sm">Reset</a>
            </div>
            <div class="filter-actions-right">
                <button type="button" class="btn btn-outline btn-sm" onclick="window.print()">Cetak / PDF</button>
            </div>
        </div>
    </form>
</section>

<!-- Tabel Log Aktivitas -->
<section class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Riwayat Aktivitas Sistem</h2>
            <p class="card-subtitle">Hanya dapat diakses oleh Administrator (mencatat login, CRUD transaksi, transfer, rekening, user, dan ekspor).</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Waktu (WIB)</th>
                    <th>Pengguna</th>
                    <th>Modul</th>
                    <th>Aksi</th>
                    <th>Keterangan</th>
                    <th>Alamat IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="6" class="empty-cell">
                            Belum ada log aktivitas yang sesuai dengan filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log):
                        $meta = activity_action_meta((string) $log['action']);
                        $ts = strtotime((string) $log['created_at']);
                        $datePart = $ts ? date('Y-m-d', $ts) : '';
                        $timePart = $ts ? date('H:i:s', $ts) : '';
                    ?>
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="cell-primary"><?= e(format_date_id($datePart)) ?></div>
                                <div class="cell-sub"><?= e($timePart) ?> WIB</div>
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="cell-primary"><?= e($log['user_name']) ?></div>
                                <div class="cell-sub">@<?= e($log['username']) ?></div>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge badge-muted"><?= e(activity_module_label((string) $log['module'])) ?></span>
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="badge <?= e($meta['badge']) ?>"><?= e($meta['label']) ?></span>
                            </td>
                            <td>
                                <div class="cell-primary"><?= e($log['description']) ?></div>
                                <?php if (!empty($log['target_id'])): ?>
                                    <div class="cell-sub">ID Target: <code><?= e($log['target_id']) ?></code></div>
                                <?php endif; ?>
                            </td>
                            <td class="whitespace-nowrap">
                                <code><?= e($log['ip_address'] ?: '-') ?></code>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination no-print">
            <div class="pagination-info">
                Halaman <?= $currentPage ?> dari <?= $totalPages ?> (<?= number_format($totalRows, 0, ',', '.') ?> log)
            </div>
            <div class="pagination-links">
                <?php if ($currentPage > 1): ?>
                    <a class="btn btn-xs btn-outline" href="<?= e(url('index.php?' . http_build_query(array_merge(['page' => 'activity_logs', 'p' => $currentPage - 1], $filters)))) ?>">&laquo; Sebelumnya</a>
                <?php endif; ?>
                <?php if ($currentPage < $totalPages): ?>
                    <a class="btn btn-xs btn-outline" href="<?= e(url('index.php?' . http_build_query(array_merge(['page' => 'activity_logs', 'p' => $currentPage + 1], $filters)))) ?>">Berikutnya &raquo;</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

