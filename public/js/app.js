/**
 * SakuKas BRI & BTN — Frontend Interactivity
 * - Drawer sidebar responsif mobile
 * - Jam WIB langsung
 * - Auto-hide & close notifikasi toast
 * - Modal Transaksi + Filter Kategori Dinamis sesuai Bank & Jenis
 * - Helper format nominal Rupiah
 * - Swap rekening Transfer BRI <-> BTN
 * - Modal Edit Pengguna
 * - Chart.js Dashboard & Rekap Khusus
 */
(function () {
    'use strict';

    // ------------------------------------------------------------------
    // 1. Mobile Sidebar Drawer
    // ------------------------------------------------------------------
    var sidebar = document.getElementById('appSidebar');
    var backdrop = document.getElementById('sidebarBackdrop');
    var openBtn = document.getElementById('mobileMenuBtn');
    var closeBtn = document.getElementById('sidebarCloseBtn');

    function openSidebar() {
        if (!sidebar) return;
        sidebar.classList.add('is-open');
        if (backdrop) backdrop.classList.add('is-open');
    }
    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-open');
    }
    if (openBtn) openBtn.addEventListener('click', openSidebar);
    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // ------------------------------------------------------------------
    // 2. Jam WIB (Asia/Jakarta)
    // ------------------------------------------------------------------
    var clockEl = document.getElementById('liveWibClock');
    if (clockEl && window.Intl && Intl.DateTimeFormat) {
        function updateClock() {
            try {
                var now = new Date();
                var fmt = new Intl.DateTimeFormat('id-ID', {
                    timeZone: 'Asia/Jakarta',
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: false
                });
                clockEl.textContent = fmt.format(now).replace('.', ':') + ' WIB';
            } catch (e) { /* abaikan */ }
        }
        setInterval(updateClock, 30000);
    }

    // ------------------------------------------------------------------
    // 3. Toast Notifications
    // ------------------------------------------------------------------
    document.querySelectorAll('.toast').forEach(function (toast) {
        var btn = toast.querySelector('.toast-close');
        var dismiss = function () {
            toast.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-6px)';
            setTimeout(function () { toast.remove(); }, 220);
        };
        if (btn) btn.addEventListener('click', dismiss);
        var delay = parseInt(toast.getAttribute('data-autohide') || '5500', 10);
        if (delay > 0) setTimeout(dismiss, delay);
    });

    // ------------------------------------------------------------------
    // 4. Generic Modal Helpers
    // ------------------------------------------------------------------
    function openModal(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.add('is-open');
        el.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }
    function closeModal(id) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('is-open');
        el.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(btn.getAttribute('data-close-modal'));
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(function (overlay) {
        overlay.addEventListener('click', function (e) {
            if (e.target === overlay) closeModal(overlay.id);
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.is-open').forEach(function (ov) {
                closeModal(ov.id);
            });
            closeSidebar();
        }
    });

    // ------------------------------------------------------------------
    // 5. Dynamic Category Filter & Transaction Modal (CRUD)
    // ------------------------------------------------------------------
    var categoriesMap = window.APP_CATEGORIES_MAP || {};
    var txAccountSel = document.getElementById('txAccountId');
    var txTypeSel = document.getElementById('txType');
    var txCategorySel = document.getElementById('txCategoryId');
    var txCategoryHint = document.getElementById('txCategoryHint');
    var txCategoryGroup = document.getElementById('txCategoryGroup');
    var txTransferNotice = document.getElementById('txTransferNotice');

    function populateCategories(selectedCatId) {
        if (!txAccountSel || !txTypeSel || !txCategorySel) return;
        var aid = String(txAccountSel.value || '');
        var type = String(txTypeSel.value || 'income');
        var list = (categoriesMap[aid] && categoriesMap[aid][type]) ? categoriesMap[aid][type] : [];

        txCategorySel.innerHTML = '';
        if (list.length === 0) {
            var emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = 'Tidak ada kategori tersedia';
            txCategorySel.appendChild(emptyOpt);
            return;
        }

        list.forEach(function (cat) {
            var opt = document.createElement('option');
            opt.value = String(cat.id);
            opt.textContent = cat.name;
            if (selectedCatId && String(cat.id) === String(selectedCatId)) {
                opt.selected = true;
            }
            txCategorySel.appendChild(opt);
        });

        if (txCategoryHint) {
            var bankOpt = txAccountSel.options[txAccountSel.selectedIndex];
            var bankCode = bankOpt ? (bankOpt.getAttribute('data-bank-code') || '') : '';
            txCategoryHint.textContent = 'Menampilkan kategori ' + (type === 'income' ? 'Pemasukan' : 'Pengeluaran') + ' khusus Bank ' + bankCode + '.';
        }
    }

    if (txAccountSel) {
        txAccountSel.addEventListener('change', function () { populateCategories(null); });
    }
    if (txTypeSel) {
        txTypeSel.addEventListener('change', function () { populateCategories(null); });
    }

    function resetTxModalForCreate(defaultAccountId) {
        var title = document.getElementById('txModalTitle');
        var action = document.getElementById('txAction');
        var idEl = document.getElementById('txId');
        var submitBtn = document.getElementById('txSubmitBtn');
        var form = document.getElementById('txForm');
        var curReceipt = document.getElementById('txCurrentReceipt');
        var rmReceipt = document.getElementById('txRemoveReceipt');

        if (form) form.reset();
        if (title) title.textContent = 'Catat Transaksi Baru';
        if (action) action.value = 'create';
        if (idEl) idEl.value = '';
        if (submitBtn) submitBtn.textContent = 'Simpan Transaksi';
        if (curReceipt) curReceipt.classList.add('hidden');
        if (rmReceipt) rmReceipt.checked = false;
        if (txTransferNotice) txTransferNotice.classList.add('hidden');
        if (txCategoryGroup) txCategoryGroup.classList.remove('hidden');
        if (txAccountSel) {
            txAccountSel.disabled = false;
            if (defaultAccountId) txAccountSel.value = String(defaultAccountId);
        }
        if (txTypeSel) {
            txTypeSel.disabled = false;
            txTypeSel.value = 'income';
        }
        if (txCategorySel) {
            txCategorySel.disabled = false;
            txCategorySel.required = true;
        }
        populateCategories(null);
    }

    document.querySelectorAll('[data-open-tx-modal="create"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var defAcc = btn.getAttribute('data-default-account');
            resetTxModalForCreate(defAcc);
            openModal('txModal');
        });
    });

    document.querySelectorAll('[data-open-tx-modal="edit"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var raw = btn.getAttribute('data-tx');
            if (!raw) return;
            var tx;
            try { tx = JSON.parse(raw); } catch (e) { return; }

            document.getElementById('txModalTitle').textContent = tx.is_transfer ? 'Edit Transfer Antar Rekening' : 'Edit Transaksi';
            document.getElementById('txAction').value = 'update';
            document.getElementById('txId').value = String(tx.id);
            document.getElementById('txSubmitBtn').textContent = 'Simpan Perubahan';

            txAccountSel.value = String(tx.account_id);
            txTypeSel.value = String(tx.type);

            if (tx.is_transfer) {
                txTransferNotice.classList.remove('hidden');
                txAccountSel.disabled = true;
                txTypeSel.disabled = true;
                txCategoryGroup.classList.add('hidden');
                txCategorySel.required = false;
            } else {
                txTransferNotice.classList.add('hidden');
                txAccountSel.disabled = false;
                txTypeSel.disabled = false;
                txCategoryGroup.classList.remove('hidden');
                txCategorySel.required = true;
                populateCategories(tx.category_id);
            }

            document.getElementById('txDate').value = tx.transaction_date || '';
            document.getElementById('txTime').value = tx.transaction_time || '';
            document.getElementById('txAmount').value = tx.amount || '';
            document.getElementById('txRef').value = tx.reference_no || '';
            document.getElementById('txDescription').value = tx.description || '';
            document.getElementById('txReceipt').value = '';
            document.getElementById('txRemoveReceipt').checked = false;

            var curReceipt = document.getElementById('txCurrentReceipt');
            var curName = document.getElementById('txCurrentReceiptName');
            if (tx.receipt_name && tx.receipt_url) {
                curName.innerHTML = '';
                var a = document.createElement('a');
                a.href = tx.receipt_url;
                a.target = '_blank';
                a.rel = 'noopener';
                a.textContent = 'Bukti saat ini: ' + tx.receipt_name;
                curName.appendChild(a);
                curReceipt.classList.remove('hidden');
            } else {
                curReceipt.classList.add('hidden');
            }

            openModal('txModal');
        });
    });

    // Pastikan kategori terisi saat halaman pertama dimuat
    if (txAccountSel && txTypeSel && txCategorySel) {
        populateCategories(null);
    }

    // ------------------------------------------------------------------
    // 6. Auto-format Input Nominal Rupiah (ramah ketik & presisi koma)
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-money-input]').forEach(function (input) {
        input.addEventListener('blur', function () {
            var val = input.value.trim();
            if (val === '') return;
            // Hapus simbol Rp & spasi
            val = val.replace(/[Rp\s]/gi, '');
            var isNeg = val.startsWith('-');
            if (isNeg) val = val.slice(1);

            // Deteksi desimal koma
            var parts;
            if (val.includes(',') && val.includes('.')) {
                val = val.replace(/\./g, '');
                parts = val.split(',');
            } else if (val.includes(',')) {
                parts = val.split(',');
            } else if ((val.match(/\./g) || []).length > 1 || /^\d{1,3}\.\d{3}$/.test(val)) {
                parts = [val.replace(/\./g, '')];
            } else {
                parts = val.split('.');
            }

            var whole = (parts[0] || '').replace(/\D/g, '');
            if (whole === '') return;
            var formattedWhole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            var frac = parts[1] !== undefined ? parts[1].replace(/\D/g, '').slice(0, 2) : '';
            input.value = (isNeg ? '-' : '') + formattedWhole + (frac && parseInt(frac, 10) > 0 ? ',' + frac.padEnd(2, '0') : '');
        });
    });

    // ------------------------------------------------------------------
    // 7. Tombol Tukar Arah Transfer BRI <-> BTN
    // ------------------------------------------------------------------
    var swapBtn = document.getElementById('btnSwapAccounts');
    var trfFrom = document.getElementById('trfFrom');
    var trfTo = document.getElementById('trfTo');
    if (swapBtn && trfFrom && trfTo) {
        swapBtn.addEventListener('click', function () {
            var tmp = trfFrom.value;
            trfFrom.value = trfTo.value;
            trfTo.value = tmp;
        });
    }

    // ------------------------------------------------------------------
    // 8. Modal Edit Pengguna (Admin)
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-edit-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var u;
            try { u = JSON.parse(btn.getAttribute('data-edit-user')); } catch (e) { return; }
            document.getElementById('editUserId').value = String(u.id);
            document.getElementById('editUserHandle').textContent = '@' + u.username;
            document.getElementById('editUserName').value = u.name || '';
            document.getElementById('editUserEmail').value = u.email || '';
            document.getElementById('editUserRole').value = u.role || 'operator';
            document.getElementById('editUserActive').checked = Number(u.is_active) === 1;
            document.getElementById('editUserPw').value = '';
            openModal('userModal');
        });
    });

    // ------------------------------------------------------------------
    // 9. Chart.js Initializer (Dashboard & Reports)
    // ------------------------------------------------------------------
    function formatRpAxis(value) {
        var abs = Math.abs(value);
        if (abs >= 1e9) return 'Rp ' + (value / 1e9).toFixed(1) + ' M';
        if (abs >= 1e6) return 'Rp ' + (value / 1e6).toFixed(1) + ' jt';
        if (abs >= 1e3) return 'Rp ' + (value / 1e3).toFixed(0) + ' rb';
        return 'Rp ' + value;
    }

    function formatRpTooltip(value) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        }).format(value);
    }

    function initCharts() {
        if (typeof window.Chart === 'undefined') return;

        Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
        Chart.defaults.color = '#475569';

        // Dashboard Charts
        var dData = window.DASHBOARD_CHART_DATA;
        if (dData) {
            var bankCanvas = document.getElementById('chartBankCompare');
            if (bankCanvas) {
                new Chart(bankCanvas, {
                    type: 'bar',
                    data: {
                        labels: dData.bankLabels,
                        datasets: [
                            {
                                label: 'Pemasukan',
                                data: dData.bankIncome,
                                backgroundColor: '#1d4ed8',
                                borderRadius: 6,
                                maxBarThickness: 42
                            },
                            {
                                label: 'Pengeluaran',
                                data: dData.bankExpense,
                                backgroundColor: '#f97316',
                                borderRadius: 6,
                                maxBarThickness: 42
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.dataset.label + ': ' + formatRpTooltip(ctx.parsed.y); }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#e2e8f0' },
                                ticks: { callback: formatRpAxis }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            var trendCanvas = document.getElementById('chartMonthlyTrend');
            if (trendCanvas) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: dData.trendLabels,
                        datasets: [
                            {
                                label: 'Pemasukan',
                                data: dData.trendIncome,
                                borderColor: '#0f2b5b',
                                backgroundColor: 'rgba(29, 78, 216, 0.12)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: 3.5,
                                pointBackgroundColor: '#1d4ed8'
                            },
                            {
                                label: 'Pengeluaran',
                                data: dData.trendExpense,
                                borderColor: '#f97316',
                                backgroundColor: 'rgba(249, 115, 22, 0.08)',
                                borderWidth: 2.5,
                                tension: 0.35,
                                fill: true,
                                pointRadius: 3.5,
                                pointBackgroundColor: '#f97316'
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } },
                            tooltip: {
                                callbacks: {
                                    label: function (ctx) { return ctx.dataset.label + ': ' + formatRpTooltip(ctx.parsed.y); }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: '#e2e8f0' },
                                ticks: { callback: formatRpAxis }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        }

        // Report Special Recap Chart
        var rData = window.RECAP_CHART_DATA;
        var recapCanvas = document.getElementById('chartSpecialRecap');
        if (rData && recapCanvas) {
            new Chart(recapCanvas, {
                type: 'bar',
                data: {
                    labels: rData.labels,
                    datasets: [
                        {
                            label: 'SIPLah (BRI)',
                            data: rData.siplah,
                            backgroundColor: '#0f2b5b',
                            borderRadius: 4
                        },
                        {
                            label: 'Gaji (BRI)',
                            data: rData.gajiBri,
                            backgroundColor: '#2563eb',
                            borderRadius: 4
                        },
                        {
                            label: 'Sertifikasi (BTN)',
                            data: rData.sertifBtn,
                            backgroundColor: '#f97316',
                            borderRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 16 } },
                        tooltip: {
                            callbacks: {
                                label: function (ctx) { return ctx.dataset.label + ': ' + formatRpTooltip(ctx.parsed.y); }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#e2e8f0' },
                            ticks: { callback: formatRpAxis }
                        },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    }

    // Karena Chart.js dimuat dengan defer, jalankan setelah window load
    if (document.readyState === 'complete') {
        initCharts();
    } else {
        window.addEventListener('load', initCharts);
    }
})();

