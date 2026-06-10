# Bengkel Bpk. Ardians — Website UMKM Bengkel

Aplikasi website manajemen bengkel motor dan mobil milik Bapak Ardians. Dibangun menggunakan **Native PHP + MySQL** sebagai tugas kelompok Pemrograman Web.

---

## 👥 Anggota Kelompok

| No | Nama | NIM | Tugas |
|----|------|-----|-------|
| 1  | (Nama) | (NIM) | Database, Auth, Konfigurasi |
| 2  | (Nama) | (NIM) | Landing Page, Layanan, Sparepart, Peta |
| 3  | (Nama) | (NIM) | Booking, Dashboard User, Status, History |
| 4  | (Nama) | (NIM) | Pembayaran QRIS, Upload Bukti |
| 5  | (Nama) | (NIM) | Panel Admin: Dashboard, Reservasi, Pembayaran |
| 6  | (Nama) | (NIM) | CRUD Layanan & Sparepart, CS, History, Export CSV |

---

## 🗂️ Pilihan

**Pilihan A — UMKM** : Bengkel Motor & Mobil Bpk. Ardians, Surakarta

---

## ⚙️ Stack Teknologi

| Layer | Teknologi |
|-------|-----------|
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5.3 |
| Backend | PHP (Native, tanpa framework) |
| Database | MySQL 8+ |
| Koneksi DB | PDO dengan Prepared Statements |
| Password | `password_hash()` / `password_verify()` (BCRYPT) |
| Session | PHP Native Session |

---

## 🎯 Fitur Utama

### Publik (Tanpa Login)
- Landing page dengan profil bengkel, layanan unggulan, statistik, peta lokasi (OpenStreetMap)
- Halaman Layanan Servis (dengan filter kategori & pencarian)
- Halaman Katalog Sparepart (dengan filter harga, kategori, pencarian)
- Halaman Kontak + Formulir Pesan CS + FAQ
- Tombol WhatsApp floating di seluruh halaman

### User (Setelah Login)
- Registrasi & Login dengan data diri + kendaraan
- **Booking Servis**: pilih layanan (multi), tanggal & jam, data kendaraan otomatis dari akun
- **Pemantauan Status**: Real-time tracker — Menunggu → Dikonfirmasi → Diproses → Selesai
- **Pembayaran QRIS**: Pilih Bank Transfer / E-Wallet, generate QR Code, upload bukti bayar
- **Riwayat Servis**: Filter status, detail tiap reservasi
- Edit Profil & Ganti Password

### Admin (Panel Terlindungi)
- Dashboard ringkasan (antrian, pendapatan, notifikasi)
- Kelola Reservasi: update status, catatan mekanik
- Verifikasi Pembayaran: konfirmasi/tolak bukti bayar
- CRUD Layanan Servis + upload gambar
- CRUD Sparepart + kelola stok
- Manajemen Customer (aktif/nonaktif)
- Balas Pesan Customer Service
- Riwayat Transaksi + **Export CSV**

---

## 🗄️ Database

8 tabel saling berelasi:

```
admins          ← akun admin panel
customers       ← akun pelanggan
services        ← daftar layanan servis
spare_parts     ← katalog sparepart
reservations    ← data booking servis (FK: customers)
reservation_services ← pivot layanan per booking (FK: reservations, services)
payments        ← data pembayaran (FK: reservations)
cs_messages     ← pesan customer service (FK: customers)
```

Semua tabel menggunakan **Foreign Key** dan query menggunakan **JOIN**. Tidak ada ORM.

---

## 🚀 Cara Menjalankan

### Prasyarat
- PHP 8.0+
- MySQL 8.0+
- Web server (Apache/Nginx) atau PHP built-in server

### Langkah Instalasi

```bash
# 1. Clone repositori
git clone <url-repo>
cd bengkel-ardians

# 2. Salin dan isi file konfigurasi
cp .env.example .env
```

Edit file `.env`:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=bengkel_ardians
DB_USER=root
DB_PASS=password_anda

APP_NAME=Bengkel Ardians
APP_URL=http://localhost:8000
WA_NUMBER=6281234567890
BENGKEL_ALAMAT=Jl. Contoh No. 1, Surakarta
BENGKEL_JAM_BUKA=Senin - Sabtu, 08.00 - 17.00 WIB
```

```bash
# 3. Buat database
mysql -u root -p -e "CREATE DATABASE bengkel_ardians CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. Jalankan schema dan seed
mysql -u root -p bengkel_ardians < database/schema.sql
mysql -u root -p bengkel_ardians < database/seed.sql

# 5. Jalankan server development
php -S localhost:8000 -t public/
```

Buka browser: **http://localhost:8000**

### Akun Bawaan (dari seed.sql)

| Role | Username/Email | Password |
|------|---------------|----------|
| Admin | `ardians` | `admin123` |
| Admin | `admin` | `admin123` |
| Customer | `budi@gmail.com` | `user123` |
| Customer | `siti@gmail.com` | `user123` |

> **Catatan:** Ganti password admin segera setelah deployment!

---

## 📁 Struktur Direktori

```
bengkel-ardians/
├── public/                    ← Document root (index.php, aset publik)
│   ├── index.php              ← Landing page
│   ├── layanan.php            ← Halaman layanan servis
│   ├── sparepart.php          ← Halaman katalog sparepart
│   ├── kontak.php             ← Halaman kontak & CS
│   ├── css/
│   │   ├── style.css          ← CSS publik
│   │   └── admin.css          ← CSS admin panel
│   ├── js/
│   │   └── main.js            ← JavaScript utama
│   └── uploads/               ← Gambar upload (diexclude dari git)
├── src/
│   ├── config/
│   │   └── database.php       ← Koneksi PDO
│   ├── pages/
│   │   ├── auth/              ← login, register, logout (user & admin)
│   │   ├── user/              ← dashboard, booking, status, pembayaran, history, profil
│   │   └── admin/             ← dashboard, reservasi, pembayaran, layanan,
│   │                             sparepart, customers, pesan, history
│   └── includes/
│       ├── header.php         ← Header HTML publik
│       ├── footer.php         ← Footer HTML publik
│       ├── admin_header.php   ← Header admin panel
│       ├── admin_footer.php   ← Footer admin panel
│       └── helpers.php        ← Fungsi bantu (auth, flash, format, upload, QRIS)
├── database/
│   ├── schema.sql             ← DDL semua tabel
│   └── seed.sql               ← Data contoh
├── .env.example               ← Template konfigurasi
├── .gitignore
└── README.md
```

---

## 🔒 Keamanan

- Password di-hash dengan `password_hash()` menggunakan BCRYPT
- Semua query menggunakan PDO Prepared Statements (anti SQL Injection)
- CSRF Token pada semua form POST
- Session PHP untuk manajemen autentikasi
- File `.env` tidak di-commit (ada di `.gitignore`)
- Halaman admin dilindungi `requireAdmin()` di setiap halaman

---

## 📊 Pembagian Tugas & Commit

Pastikan setiap anggota melakukan commit dari akun GitHub masing-masing dengan pesan commit yang deskriptif, contoh:
- `feat: tambah fitur booking servis dengan multi-layanan`
- `fix: perbaiki validasi upload bukti pembayaran`
- `docs: update README cara instalasi`

---

## 📝 Catatan Pengembangan

- QR Code dibuat menggunakan **Google Charts QR API** (tidak butuh library tambahan)
- Peta lokasi menggunakan **OpenStreetMap embed** (gratis, tanpa API key)
- Upload gambar disimpan di `public/uploads/` dengan nama unik (`uniqid`)
- Export CSV menggunakan `fputcsv()` bawaan PHP dengan BOM UTF-8 agar kompatibel Excel
