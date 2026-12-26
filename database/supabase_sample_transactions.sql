-- =====================================================================
-- Data Contoh Transaksi untuk Supabase PostgreSQL (OPSIONAL)
-- Jalankan SETELAH database/supabase_schema.sql di Supabase SQL Editor.
-- =====================================================================

UPDATE public.accounts SET initial_balance = 8500000.00 WHERE bank_code = 'BRI';
UPDATE public.accounts SET initial_balance = 5250000.00 WHERE bank_code = 'BTN';

WITH ctx AS (
  SELECT
    (SELECT id FROM public.users WHERE username = 'admin' LIMIT 1) AS admin_id,
    (SELECT id FROM public.accounts WHERE bank_code = 'BRI' LIMIT 1) AS bri_id,
    (SELECT id FROM public.accounts WHERE bank_code = 'BTN' LIMIT 1) AS btn_id,
    (SELECT id FROM public.categories WHERE slug = 'siplah' LIMIT 1) AS bri_siplah,
    (SELECT id FROM public.categories WHERE slug = 'gaji_bri' LIMIT 1) AS bri_gaji,
    (SELECT id FROM public.categories WHERE slug = 'operasional_bri' LIMIT 1) AS bri_ops,
    (SELECT id FROM public.categories WHERE slug = 'belanja_barang_jasa' LIMIT 1) AS bri_belanja,
    (SELECT id FROM public.categories WHERE slug = 'transfer_out_bri' LIMIT 1) AS bri_trf_out,
    (SELECT id FROM public.categories WHERE slug = 'pajak_admin_bri' LIMIT 1) AS bri_admin,
    (SELECT id FROM public.categories WHERE slug = 'sertifikasi_btn' LIMIT 1) AS btn_sertif,
    (SELECT id FROM public.categories WHERE slug = 'transfer_in_btn' LIMIT 1) AS btn_trf_in,
    (SELECT id FROM public.categories WHERE slug = 'tabungan_btn' LIMIT 1) AS btn_tabung,
    (SELECT id FROM public.categories WHERE slug = 'cicilan_btn' LIMIT 1) AS btn_cicilan,
    (SELECT id FROM public.categories WHERE slug = 'kebutuhan_pokok_btn' LIMIT 1) AS btn_pokok,
    (SELECT id FROM public.categories WHERE slug = 'biaya_admin_btn' LIMIT 1) AS btn_admin
)
INSERT INTO public.transactions
  (account_id, category_id, user_id, type, transaction_date, transaction_time, amount, reference_no, description, transfer_group_id, counterparty_account_id)
SELECT
  v.account_id, v.category_id, ctx.admin_id, v.type, v.tx_date::date, v.tx_time::time,
  v.amount::numeric(15,2), v.ref_no, v.descr, v.trf_gid, v.cp_id
FROM ctx
CROSS JOIN LATERAL (
  VALUES
    -- Oktober 2026
    (ctx.bri_id, ctx.bri_gaji,    'income',  '2026-10-01', '08:15:00', 4850000.00,  'GAJI-2026-10',      'Gaji bulan Oktober 2026',                                    NULL::char(36), NULL::int),
    (ctx.bri_id, ctx.bri_siplah,  'income',  '2026-10-12', '10:30:00', 12450000.00, 'SP2D-SIP-2026/101', 'Pencairan Dana SIPLah Pengadaan ATK & Buku',                 NULL, NULL),
    (ctx.bri_id, ctx.bri_belanja, 'expense', '2026-10-15', '13:20:00', 5600000.00,  'INV-TK-2026-044',   'Belanja kertas, tinta printer, dan modul ajar',              NULL, NULL),
    (ctx.bri_id, ctx.bri_ops,     'expense', '2026-10-18', '09:10:00', 1450000.00,  'OPS-2026-10A',      'Biaya listrik, internet, dan konsumsi rapat',                NULL, NULL),
    (ctx.bri_id, ctx.bri_admin,   'expense', '2026-10-31', '23:55:00', 17500.00,    'ADM-BRI-202610',    'Biaya administrasi bulanan Bank BRI',                        NULL, NULL),
    (ctx.btn_id, ctx.btn_sertif,  'income',  '2026-10-20', '11:00:00', 3750000.00,  'SERT-2026-10',      'Gaji Sertifikasi bulan Oktober 2026',                        NULL, NULL),
    (ctx.btn_id, ctx.btn_cicilan, 'expense', '2026-10-22', '08:05:00', 1850000.00,  'KPR-2026-10',       'Angsuran cicilan rumah bulan Oktober',                       NULL, NULL),
    (ctx.btn_id, ctx.btn_pokok,   'expense', '2026-10-25', '16:40:00', 1125000.00,  NULL,                'Belanja kebutuhan pokok bulanan keluarga',                   NULL, NULL),
    (ctx.btn_id, ctx.btn_admin,   'expense', '2026-10-31', '23:50:00', 15000.00,    'ADM-BTN-202610',    'Biaya administrasi bulanan Bank BTN',                        NULL, NULL),
    -- November 2026
    (ctx.bri_id, ctx.bri_gaji,    'income',  '2026-11-02', '08:12:00', 4850000.00,  'GAJI-2026-11',      'Gaji bulan November 2026',                                   NULL, NULL),
    (ctx.bri_id, ctx.bri_siplah,  'income',  '2026-11-14', '14:05:00', 9800000.00,  'SP2D-SIP-2026/118', 'Pencairan Dana SIPLah Pemeliharaan Lab Komputer',            NULL, NULL),
    (ctx.bri_id, ctx.bri_belanja, 'expense', '2026-11-16', '10:45:00', 4320000.00,  'INV-LAB-2026-089',  'Pembelian suku cadang PC dan kabel jaringan',                NULL, NULL),
    (ctx.bri_id, ctx.bri_ops,     'expense', '2026-11-20', '15:10:00', 1200000.00,  'OPS-2026-11A',      'Operasional perjalanan dinas & komunikasi',                  NULL, NULL),
    (ctx.bri_id, ctx.bri_admin,   'expense', '2026-11-30', '23:55:00', 17500.00,    'ADM-BRI-202611',    'Biaya administrasi bulanan Bank BRI',                        NULL, NULL),
    (ctx.btn_id, ctx.btn_sertif,  'income',  '2026-11-19', '10:20:00', 3750000.00,  'SERT-2026-11',      'Gaji Sertifikasi bulan November 2026',                       NULL, NULL),
    (ctx.btn_id, ctx.btn_tabung,  'expense', '2026-11-20', '09:00:00', 1500000.00,  'INV-RD-202611',     'Setoran tabungan berjangka / reksadana',                     NULL, NULL),
    (ctx.btn_id, ctx.btn_cicilan, 'expense', '2026-11-22', '08:02:00', 1850000.00,  'KPR-2026-11',       'Angsuran cicilan rumah bulan November',                      NULL, NULL),
    (ctx.btn_id, ctx.btn_pokok,   'expense', '2026-11-24', '17:15:00', 980000.00,   NULL,                'Belanja kebutuhan pokok & listrik rumah',                    NULL, NULL),
    (ctx.btn_id, ctx.btn_admin,   'expense', '2026-11-30', '23:50:00', 15000.00,    'ADM-BTN-202611',    'Biaya administrasi bulanan Bank BTN',                        NULL, NULL),
    -- Desember 2026
    (ctx.bri_id, ctx.bri_gaji,    'income',  '2026-12-01', '08:10:00', 4850000.00,  'GAJI-2026-12',      'Gaji bulan Desember 2026',                                   NULL, NULL),
    (ctx.bri_id, ctx.bri_siplah,  'income',  '2026-12-10', '09:45:00', 15200000.00, 'SP2D-SIP-2026/132', 'Pencairan Dana SIPLah Tahap Akhir 2026',                     NULL, NULL),
    (ctx.bri_id, ctx.bri_belanja, 'expense', '2026-12-12', '11:30:00', 6150000.00,  'INV-SIP-2026-132',  'Belanja barang/jasa pengadaan buku perpustakaan',            NULL, NULL),
    (ctx.bri_id, ctx.bri_ops,     'expense', '2026-12-18', '14:00:00', 1650000.00,  'OPS-2026-12A',      'Operasional evaluasi semester & internet',                   NULL, NULL),
    (ctx.bri_id, ctx.bri_admin,   'expense', '2026-12-18', '14:05:00', 6500.00,     'TRF-20261218-01',   'Biaya transfer antar bank BI-Fast/Online (BRI ke BTN)',      NULL, NULL),
    (ctx.btn_id, ctx.btn_sertif,  'income',  '2026-12-15', '10:15:00', 3750000.00,  'SERT-2026-12',      'Gaji Sertifikasi bulan Desember 2026',                       NULL, NULL),
    (ctx.btn_id, ctx.btn_tabung,  'expense', '2026-12-19', '09:30:00', 2500000.00,  'TAB-2026-12',       'Setoran tabungan akhir tahun & dana darurat',                NULL, NULL),
    (ctx.btn_id, ctx.btn_cicilan, 'expense', '2026-12-22', '08:00:00', 1850000.00,  'KPR-2026-12',       'Angsuran cicilan rumah bulan Desember',                      NULL, NULL),
    (ctx.btn_id, ctx.btn_pokok,   'expense', '2026-12-23', '16:20:00', 1275000.00,  NULL,                'Belanja kebutuhan pokok akhir tahun',                        NULL, NULL),
    -- Contoh Transfer Antar Rekening (BRI -> BTN)
    (ctx.bri_id, ctx.bri_trf_out, 'expense', '2026-12-18', '14:05:00', 2000000.00,  'TRF-20261218-01',   'Transfer ke Bank BTN: Alokasi tabungan',                     '11111111-2222-4333-8444-555555555555', ctx.btn_id),
    (ctx.btn_id, ctx.btn_trf_in,  'income',  '2026-12-18', '14:05:00', 2000000.00,  'TRF-20261218-01',   'Transfer dari Bank BRI: Alokasi tabungan',                   '11111111-2222-4333-8444-555555555555', ctx.bri_id)
) AS v(account_id, category_id, type, tx_date, tx_time, amount, ref_no, descr, trf_gid, cp_id);

