# SakuKas BRI & BTN — Aplikasi Pencatatan Keuangan (PHP 8 Native/PDO + MySQL)

Aplikasi web pencatatan keuangan pribadi/instansi yang responsif (mobile-first dan desktop) untuk mengelola transaksi dari **Bank BRI** dan **Bank BTN** dengan format Rupiah (`Rp`), zona waktu **Asia/Jakarta (WIB)**, grafik **Chart.js**, transfer antar rekening berpasangan, ekspor **CSV/Excel**, dan cetak **PDF A4**.

## 1. Struktur Folder Proyek

```text
Catatan Keuangan/
├── config/
│   ├── app.php             # Zona waktu WIB, session aman, security headers, base URL
│   ├── database.php        # Koneksi PDO MySQL/MariaDB (prepared statements asli)
│   ├── helpers.php         # XSS escape, CSRF, presisi angka sen/DECIMAL, upload bukti, toast
│   ├── auth.php            # Guard login, role (admin/operator/viewer)
│   ├── queries.php         # Query terpusat dashboard, filter, rekap SIPLah/Gaji/Sertifikasi
│   └── .htaccess           # Blokir akses HTTP langsung
├── auth/
│   ├── login.php           # Halaman login + rate limit sederhana
│   └── logout.php          # Logout aman (POST + CSRF)
├── actions/
│   ├── transaction_action.php  # CRUD transaksi & transfer antar rekening atomik
│   ├── account_action.php      # Kelola saldo awal, label bank, & kategori
│   ├── user_action.php         # Manajemen multi-user (khusus admin)
│   ├── profile_action.php      # Update profil & ubah password
│   └── receipt_download.php    # Endpoint aman preview/unduh bukti (JPG/PNG/PDF)
├── views/
│   ├── layouts/            # header.php, sidebar.php, footer.php
│   ├── partials/           # toast.php, transaction_modal.php
│   ├── dashboard.php       # Total saldo gabungan, kartu BRI/BTN, Chart.js
│   ├── transactions.php    # CRUD, filter lengkap, pencarian, pagination
│   ├── transfer.php        # Transfer BRI <-> BTN (+ opsional biaya admin)
│   ├── accounts.php        # Pengaturan rekening & kategori per bank
│   ├── reports.php         # Rekap khusus SIPLah, Gaji BRI, Sertifikasi BTN + Print A4
│   ├── users.php           # Kelola pengguna (admin)
│   └── profile.php         # Profil & ganti password
├── exports/
│   ├── export_csv.php      # Ekspor CSV UTF-8 BOM (aman dari formula injection)
│   └── export_excel.php    # Ekspor Excel (.xls) terformat rapi
├── uploads/
│   ├── receipts/           # Penyimpanan bukti transfer/struk (nama acak)
│   └── .htaccess           # Blokir eksekusi PHP & akses langsung
├── public/
│   ├── css/app.css         # Desain bersih (putih, navy, royal blue, oranye) + print A4
│   └── js/app.js           # Filter kategori dinamis, modal, toast, format Rupiah, Chart.js
├── database/
│   ├── schema.sql          # Skema lengkap + seed akun admin, BRI, BTN, kategori
│   └── sample_transactions.sql  # Data contoh transaksi (opsional)
├── tools/
│   └── set_admin_password.php   # Utilitas CLI reset password admin
└── index.php               # Router utama berbasis allowlist
```

## 2. Akun & Kategori Default

### Login Default
- **Username:** `admin`
- **Password:** `Admin123!`
- *(Segera ubah password di menu **Profil & Password** setelah login pertama)*

### Rekening & Kategori Bawaan
- **Bank BRI**
  - Pemasukan: `Pencairan Dana SIPLah`, `Gaji` *(+ sistem: `Transfer Masuk`)*
  - Pengeluaran: `Operasional`, `Belanja Barang/Jasa`, `Transfer`, `Pajak/Biaya Admin`, `Lainnya`
- **Bank BTN**
  - Pemasukan: `Gaji Sertifikasi` *(+ sistem: `Transfer Masuk`)*
  - Pengeluaran: `Tabungan/Investasi`, `Cicilan`, `Kebutuhan Pokok`, `Transfer`, `Biaya Admin`, `Lainnya`

## 3. Panduan Instalasi

### A. Laragon (Windows)
1. Salin folder proyek ke `C:\laragon\www\catatan-keuangan`.
2. Jalankan **Start All** di Laragon (Apache/Nginx + MySQL).
3. Buka **HeidiSQL / phpMyAdmin**, lalu impor `database/schema.sql`.
4. *(Opsional)* Impor `database/sample_transactions.sql` jika ingin mencoba grafik & rekap dengan data contoh.
5. Periksa kredensial database di `config/database.php` (default: host `127.0.0.1`, user `root`, password kosong `""`).
6. Akses di browser: `http://localhost/catatan-keuangan/` atau `http://catatan-keuangan.test/`.

### B. XAMPP (Windows / macOS / Linux)
1. Salin folder proyek ke `C:\xampp\htdocs\catatan-keuangan` (atau `/opt/lampp/htdocs/` di Linux).
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin`, lalu impor `database/schema.sql`.
4. *(Opsional)* Impor `database/sample_transactions.sql`.
5. Pastikan ekstensi `fileinfo` aktif di `php.ini` (`extension=fileinfo`) untuk validasi MIME upload bukti.
6. Buka `http://localhost/catatan-keuangan/` dan login dengan `admin` / `Admin123!`.

### C. LEMP / LAMP Server (Ubuntu / Debian)
1. Pastikan PHP >= 8.0 terpasang beserta ekstensi:
   ```bash
   sudo apt install php8.2 php8.2-mysql php8.2-mbstring php8.2-fileinfo php8.2-fpm mariadb-server
   ```
2. Buat database dan impor skema:
   ```bash
   mysql -u root -p < database/schema.sql
   # Opsional data contoh:
   mysql -u root -p < database/sample_transactions.sql
   ```
3. Atur environment variable atau edit `config/database.php`:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
4. Pastikan folder upload dapat ditulis web server:
   ```bash
   sudo chown -R www-data:www-data uploads/receipts
   sudo chmod -R 755 uploads/receipts
   ```
5. **Penting untuk Nginx (LEMP):** Nginx tidak membaca file `.htaccess`. Tambahkan blok perlindungan ini di konfigurasi server block Nginx Anda:
   ```nginx
   location ~* ^/(config|database|views|tools)/ {
       deny all;
       return 403;
   }
   location ~* ^/uploads/ {
       deny all;
       return 403;
   }
   ```
6. Reset password admin kapan saja lewat CLI:
   ```bash
   php tools/set_admin_password.php admin PasswordBaruKuat123!
   ```

## 4. Fitur Keamanan yang Diterapkan
- **Prepared Statements PDO asli** (`PDO::ATTR_EMULATE_PREPARES => false`) mencegah SQL Injection.
- **Presisi angka aman**: seluruh nominal disimpan sebagai `DECIMAL(15,2)` dan diolah dalam satuan **sen (integer)** di PHP sehingga bebas dari error pembulatan floating-point.
- **Multi-user & password hashing**: `password_hash()` / `password_verify()`, `session_regenerate_id(true)`, cookie `HttpOnly` & `SameSite=Lax`, serta rate limiting percobaan login.
- **CSRF Token** pada setiap form dan aksi `POST` (termasuk tambah/edit/hapus transaksi, transfer, manajemen rekening/user, dan logout).
- **Upload bukti aman**: validasi ukuran maks. 5 MB, cek MIME aktual via `finfo` (`JPG`, `PNG`, `PDF`), nama file acak, `.htaccess` anti-eksekusi, dan pengunduhan terautentikasi lewat `actions/receipt_download.php`.
- **Proteksi XSS & CSV Injection**: semua output di-escape dengan `e()`, dan ekspor CSV melindungi sel formula (`=`, `+`, `-`, `@`).

