<?php
/** @var string $activePage */
$user = current_user();
$navItems = [
    [
        'key' => 'dashboard',
        'label' => 'Dashboard',
        'icon' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
    ],
    [
        'key' => 'transactions',
        'label' => 'Transaksi',
        'icon' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
    ],
    [
        'key' => 'transfer',
        'label' => 'Transfer Bank',
        'icon' => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
    ],
    [
        'key' => 'accounts',
        'label' => 'Rekening',
        'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
    ],
    [
        'key' => 'reports',
        'label' => 'Laporan & Rekap',
        'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="13" x2="16" y2="13"/><line x1="8" y1="17" x2="13" y2="17"/>',
    ],
];
if (is_admin()) {
    $navItems[] = [
        'key' => 'users',
        'label' => 'Pengguna',
        'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ];
    $navItems[] = [
        'key' => 'activity_logs',
        'label' => 'Log Aktivitas',
        'icon' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    ];
}
$navItems[] = [
    'key' => 'profile',
    'label' => 'Profil & Password',
    'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>',
];
?>
<aside class="sidebar no-print" id="appSidebar" aria-label="Navigasi utama">
    <div class="sidebar-header">
        <a href="<?= e(url('index.php?page=dashboard')) ?>" class="sidebar-brand">
            <span class="brand-badge">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>SakuKas</strong>
                <small>BRI &amp; BTN</small>
            </span>
        </a>
        <button type="button" class="sidebar-close" id="sidebarCloseBtn" aria-label="Tutup menu">&times;</button>
    </div>

    <nav class="sidebar-nav">
        <?php foreach ($navItems as $item): ?>
            <a href="<?= e(url('index.php?page=' . $item['key'])) ?>"
               class="nav-link <?= $activePage === $item['key'] ? 'is-active' : '' ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <?= $item['icon'] ?>
                </svg>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= e(strtoupper(mb_substr($user['name'] ?? 'U', 0, 1))) ?></div>
            <div class="user-info">
                <div class="user-name" title="<?= e($user['name'] ?? '') ?>"><?= e($user['name'] ?? '') ?></div>
                <div class="user-role"><?= e(role_label($user['role'] ?? 'viewer')) ?></div>
            </div>
        </div>

        <form method="POST" action="<?= e(url('auth/logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn-logout">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
                <span>Keluar</span>
            </button>
        </form>
    </div>
</aside>

