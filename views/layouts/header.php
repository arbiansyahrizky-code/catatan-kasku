<?php
/** @var string $pageTitle */
/** @var string $activePage */
/** @var array $globalActiveAccounts */
/** @var array $globalCategoriesMap */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('public/css/app.css')) ?>">
    <?php if ($activePage === 'dashboard' || $activePage === 'reports'): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
</head>
<body class="app-body">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="app-main">
            <header class="topbar no-print">
                <div class="topbar-left">
                    <button type="button" class="btn-icon mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <div>
                        <h1 class="page-heading"><?= e($pageTitle) ?></h1>
                        <div class="topbar-meta">
                            <span>Zona Waktu: <strong>Asia/Jakarta (WIB)</strong></span>
                            <span class="dot-sep">&bull;</span>
                            <span id="liveWibClock"><?= e(now_wib('d M Y, H:i')) ?> WIB</span>
                        </div>
                    </div>
                </div>

                <div class="topbar-right">
                    <?php if (can_edit()): ?>
                        <button type="button" class="btn btn-accent" data-open-tx-modal="create">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                            </svg>
                            <span class="btn-label-desktop">Catat Transaksi</span>
                        </button>
                    <?php endif; ?>
                </div>
            </header>

            <main class="content-area">
                <?php require __DIR__ . '/../partials/toast.php'; ?>

