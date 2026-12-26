<?php
/** @var array $globalActiveAccounts */
/** @var array $globalCategoriesMap */
?>
            </main>

            <footer class="app-footer no-print">
                <span><?= e(APP_NAME) ?> v<?= e(APP_VERSION) ?> &bull; PHP Native/PDO + MySQL</span>
                <span>Semua nominal dalam Rupiah (Rp) &bull; Zona Waktu WIB</span>
            </footer>
        </div>
    </div>

    <?php if (can_edit()): ?>
        <?php require __DIR__ . '/../partials/transaction_modal.php'; ?>
    <?php endif; ?>

    <script>
        window.APP_CATEGORIES_MAP = <?= json_encode($globalCategoriesMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    </script>
    <script src="<?= e(url('public/js/app.js')) ?>" defer></script>
</body>
</html>

