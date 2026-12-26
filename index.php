<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_auth();

$allowedPages = [
    'dashboard' => ['file' => 'views/dashboard.php', 'title' => 'Dashboard Ringkasan', 'roles' => ['admin', 'operator', 'viewer']],
    'transactions' => ['file' => 'views/transactions.php', 'title' => 'Transaksi Keuangan', 'roles' => ['admin', 'operator', 'viewer']],
    'transfer' => ['file' => 'views/transfer.php', 'title' => 'Transfer Antar Rekening', 'roles' => ['admin', 'operator', 'viewer']],
    'accounts' => ['file' => 'views/accounts.php', 'title' => 'Manajemen Rekening', 'roles' => ['admin', 'operator', 'viewer']],
    'reports' => ['file' => 'views/reports.php', 'title' => 'Laporan & Rekap', 'roles' => ['admin', 'operator', 'viewer']],
    'users' => ['file' => 'views/users.php', 'title' => 'Manajemen Pengguna', 'roles' => ['admin']],
    'activity_logs' => ['file' => 'views/activity_logs.php', 'title' => 'Log Aktivitas', 'roles' => ['admin']],
    'profile' => ['file' => 'views/profile.php', 'title' => 'Profil & Keamanan', 'roles' => ['admin', 'operator', 'viewer']],
];

$page = (string) ($_GET['page'] ?? 'dashboard');
if (!isset($allowedPages[$page])) {
    $page = 'dashboard';
}

$meta = $allowedPages[$page];
if (!in_array(current_user_role(), $meta['roles'], true)) {
    flash('error', 'Anda tidak memiliki izin untuk membuka halaman tersebut.');
    redirect('index.php?page=dashboard');
}

$pageTitle = $meta['title'];
$activePage = $page;

// Data global untuk modal tambah cepat & dropdown kategori dinamis
$globalAccounts = get_accounts(false);
$globalActiveAccounts = array_values(array_filter($globalAccounts, static fn ($a) => (int) $a['is_active'] === 1));
$globalCategoriesMap = get_categories_map_for_js(false);
$flashes = pop_flashes();

require __DIR__ . '/views/layouts/header.php';
require __DIR__ . '/' . $meta['file'];
require __DIR__ . '/views/layouts/footer.php';

