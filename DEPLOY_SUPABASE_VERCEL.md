# Panduan Deploy Manual: Supabase (PostgreSQL) + Vercel

Aplikasi **SakuKas BRI & BTN** sudah siap berjalan di dua mode:
- **Lokal:** PHP 8 + MySQL/MariaDB (Laragon/XAMPP) + upload ke `uploads/receipts/`
- **Produksi Publik:** **Vercel** (`Dockerfile.vercel` container image, region Singapura `sin1`) + **Supabase PostgreSQL** + **Supabase Storage** (private bucket) + **Session PHP di Database** (`app_sessions`)

---

## Langkah 1 — Setup Database di Supabase

1. Buka https://supabase.com → login → **New project**.
2. Pilih region **Southeast Asia (Singapore / `ap-southeast-1`)** agar latensi ke Indonesia paling cepat.
3. Simpan **Database Password** yang kuat (catat sementara, jangan pakai karakter aneh yang susah di-encode; jika ada karakter khusus seperti `@`, `#`, `:`, `?`, lakukan URL-encode saat dimasukkan ke `DATABASE_URL`).
4. Setelah project siap, buka menu **SQL Editor** → **New query**.
5. Salin seluruh isi file **`database/supabase_schema.sql`** → tempel → klik **Run**.
   - File ini membuat tabel `users`, `accounts`, `categories`, `transactions`, dan `app_sessions`.
   - File ini **mengaktifkan RLS** dan **mencabut akses publik `anon` / `authenticated`** agar data keuangan tidak terbuka lewat Supabase REST API publik (akses hanya dari backend PHP Vercel).
   - Seed awal otomatis terpasang: user `admin` / `Admin123!`, rekening **Bank BRI** & **Bank BTN**, serta seluruh kategori default.
6. *(Opsional)* Jika ingin langsung melihat grafik & rekap dengan data contoh, jalankan isi file **`database/supabase_sample_transactions.sql`** di SQL Editor.

---

## Langkah 2 — Buat Private Storage Bucket untuk Bukti Transfer

Karena filesystem container Vercel bersifat sementara (*ephemeral*), bukti transfer/struk (JPG/PNG/PDF) harus disimpan di **Supabase Storage**.

1. Di Dashboard Supabase, buka menu **Storage** → **New bucket**.
2. Isi:
   - **Name:** `receipts`
   - **Public bucket:** **OFF (matikan / Private!)** — agar bukti transaksi hanya bisa dibuka setelah user login di aplikasi.
   - **File size limit:** `4 MB` (sesuai batas body request Vercel 4.5 MB).
   - **Allowed MIME types:** `image/jpeg`, `image/png`, `application/pdf`.
3. Klik **Save**.

---

## Langkah 3 — Ambil Kredensial Supabase

1. **DATABASE_URL (PostgreSQL Connection String):**
   - Klik tombol **Connect** di bagian atas Dashboard Supabase.
   - Pilih tab **Connection String** → pilih **Session pooler** *(port `5432`, direkomendasikan)* atau **Transaction pooler** *(port `6543`, sudah otomatis didukung di `config/database.php`)*.
   - Salin URI-nya dan ganti `[YOUR-PASSWORD]` dengan Database Password Anda. Pastikan berakhiran `?sslmode=require`, contoh:
     ```text
     postgresql://postgres.abcdefghijklmno:PasswordAnda@aws-0-ap-southeast-1.pooler.supabase.com:5432/postgres?sslmode=require
     ```
2. **URL & Service Role / Secret Key (untuk Supabase Storage):**
   - Buka **Project Settings** → **API Keys**.
   - Salin:
     - **Project URL** → `SUPABASE_URL` (contoh: `https://abcdefghijklmno.supabase.co`)
     - **Secret key** / **service_role key** → `SUPABASE_SERVICE_ROLE_KEY` *(rahasia, hanya masukkan di server-side Vercel, jangan pernah di-commit ke GitHub!)*

---

## Langkah 4 — Upload Kode ke GitHub

1. Buat repository baru di GitHub (disarankan **Private**).
2. Pastikan file `.env` tidak ada di repo (sudah otomatis dikecualikan oleh `.gitignore`).
3. Jalankan dari folder proyek:
   ```bash
   git init
   git add .
   git commit -m "SakuKas BRI & BTN ready for Supabase and Vercel"
   git branch -M main
   git remote add origin https://github.com/<USERNAME>/<NAMA-REPO>.git
   git push -u origin main
   ```

---

## Langkah 5 — Deploy Manual di Vercel

1. Buka https://vercel.com/new → login dengan GitHub → **Import** repository yang baru dibuat.
2. Vercel akan otomatis mendeteksi **`Dockerfile.vercel`** di root proyek dan membaca region **`sin1`** dari `vercel.json`.
   *(Tidak perlu mengubah Build Command atau Output Directory.)*
3. Buka bagian **Environment Variables** dan tambahkan:

   | Key | Value |
   |-----|-------|
   | `DATABASE_URL` | URI **Session pooler** Supabase Anda (`...?sslmode=require`) |
   | `SESSION_DRIVER` | `database` |
   | `SUPABASE_URL` | `https://<PROJECT_REF>.supabase.co` |
   | `SUPABASE_SERVICE_ROLE_KEY` | Secret / `service_role` key dari Supabase |
   | `SUPABASE_STORAGE_BUCKET` | `receipts` |

4. Pastikan seluruh variabel di atas dicentang untuk **Production** (dan Preview jika perlu).
5. Klik **Deploy** dan tunggu hingga build container image PHP 8.2 + `pdo_pgsql` selesai.
6. Setelah status **Ready**, buka domain publik `https://<nama-project>.vercel.app`.

### Alternatif: Deploy Manual via Vercel CLI
Jika Anda memasang Node.js & Vercel CLI:
```bash
npm i -g vercel
vercel login
vercel link
vercel env add DATABASE_URL production
vercel env add SESSION_DRIVER production        # isi: database
vercel env add SUPABASE_URL production
vercel env add SUPABASE_SERVICE_ROLE_KEY production
vercel env add SUPABASE_STORAGE_BUCKET production  # isi: receipts
vercel --prod
```

---

## Langkah 6 — Checklist Keamanan Setelah Online

1. Login ke URL Vercel dengan username `admin` dan password `Admin123!`.
2. **Segera ganti password admin** melalui menu **Profil & Password**.
3. Jika tadi menggunakan `supabase_sample_transactions.sql` dan ingin mulai bersih, jalankan di Supabase SQL Editor:
   ```sql
   TRUNCATE TABLE public.transactions RESTART IDENTITY;
   UPDATE public.accounts SET initial_balance = 0.00;
   ```
4. Cek **Security Advisors** di Dashboard Supabase → pastikan tidak ada tabel di schema `public` yang tanpa RLS.
5. Uji upload 1 bukti struk JPG/PNG/PDF (< 4 MB) di menu **Transaksi** dan pastikan file muncul di bucket private `receipts` di Supabase Storage serta bisa dibuka dari tombol **Lihat**.

---

## Pemecahan Masalah Umum

- **`Koneksi database gagal`**: cek password di `DATABASE_URL` (lakukan URL-encode bila berisi `@`, `#`, `/`, `%`, `?`), pastikan memakai host **pooler** (IPv4-friendly untuk Vercel, bukan direct `db.<ref>.supabase.co` yang IPv6-only!).
- **`prepared statement already exists`**: gunakan port `5432` (**Session pooler**). Jika tetap memakai port `6543`, aplikasi sudah otomatis mengaktifkan `PDO::ATTR_EMULATE_PREPARES => true`.
- **Login selalu kembali ke halaman login**: pastikan `SESSION_DRIVER=database` aktif dan tabel `app_sessions` sudah dibuat oleh `database/supabase_schema.sql`.
- **Upload bukti gagal**: pastikan bucket `receipts` sudah ada, `SUPABASE_URL` dan `SUPABASE_SERVICE_ROLE_KEY` benar, serta ukuran file ≤ 4 MB (batas payload Vercel Functions adalah 4.5 MB).
- **Lupa password admin**: jalankan di Supabase SQL Editor hash baru dari `php -r "echo password_hash('PasswordBaruKuat123!', PASSWORD_BCRYPT);"`, lalu:
  ```sql
  UPDATE public.users SET password_hash = '<HASH_BARU>' WHERE username = 'admin';
  ```

