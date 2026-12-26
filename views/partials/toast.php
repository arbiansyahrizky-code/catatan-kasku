<?php
/** @var array $flashes */
if (!empty($flashes)):
?>
<div class="toast-container no-print" id="toastContainer" aria-live="polite" aria-atomic="true">
    <?php foreach ($flashes as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>" data-autohide="5500" role="status">
            <div class="toast-dot"></div>
            <div class="toast-msg"><?= e($f['message']) ?></div>
            <button type="button" class="toast-close" aria-label="Tutup notifikasi">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

