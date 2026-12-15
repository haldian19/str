# Starbas Coffee POS (Laravel)

Aplikasi Point of Sale untuk Starbas Coffee: pemesanan pengunjung lewat QR, verifikasi pembayaran QRIS oleh kasir, POS staf, stok & resep, shift harian, laporan, dan keuangan.

Dibangun dengan **Laravel 13**, **SQLite**, dan frontend **JavaScript + fetch (AJAX)** tanpa framework CSS tambahan.

## Fitur

### Pengunjung (`/?mode=visitor`)

1. Menu dari seluruh kategori langsung tampil (Espresso Based, Manual Brew, Non-Coffee, Pastry & Bakery, Main Course).
2. Setelah memilih menu, klik **Lanjut ke Pembayaran**, lalu isi nama, nomor HP, dan alamat (tanpa memilih meja).
3. Halaman pembayaran QRIS menampilkan total, QR, dan unggah bukti pembayaran (JPG/PNG/WEBP, maks. 2 MB).
4. Pesanan masuk ke kasir dengan status **menunggu verifikasi** dan kode pesanan (`QR-YYYYMMDD-XXX`).

Lokasi toko (latitude/longitude) dan jarak maksimal pemesanan diatur oleh **Owner/Admin** di menu **Pengaturan**. Pengunjung tidak perlu mengisi koordinat; alamat pengiriman cukup diisi pada langkah data pemesan. Jika koordinat pengunjung tidak dikirim (mis. melalui API), validasi jarak dilewati.

### Staf

- **Kasir**: POS, pesanan masuk (lihat bukti QRIS, verifikasi, selesaikan, batalkan), dan shift harian.
- **Owner**: seluruh akses Kasir ditambah stok & resep, laporan penjualan, laporan keuangan, dan pengaturan toko.

Fitur utama:

- POS dengan keranjang, PPN otomatis, pembayaran **Tunai** atau **QRIS**, kembalian, dan struk cetak.
- Harga, subtotal, pajak, dan total selalu dihitung ulang di server.
- Stok menu dan bahan baku berkurang otomatis saat transaksi; pembatalan mengembalikan stok.
- HPP dihitung dari resep (harga bahan × jumlah), dengan cadangan nilai HPP menu.
- Peringatan stok menipis (min. stok per bahan/menu).
- Laporan harian/mingguan/bulanan/tahunan, produk terlaris, metode pembayaran, dan pencarian pesanan berdasarkan nomor HP.
- Keuangan: modal awal, pengeluaran, pendapatan, dan saldo.
- Shift harian (jam masuk/keluar, riwayat).

## Menjalankan

Persyaratan: PHP **8.3+** dengan ekstensi `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `gd`, dan Composer.

```bash
cd laravel
composer install
cp .env.example .env        # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

> Repositori ini sudah berisi `.env` dengan SQLite, session/cache file, dan zona waktu `Asia/Jakarta`. Jika database belum ada, buat `database/database.sqlite` lalu jalankan migrasi.

### Akun demo

| Peran | Nama         | PIN    |
|-------|--------------|--------|
| Owner | Raka (Owner) | `1234` |
| Kasir | Nadia (Kasir) | `0000` |

Login staf: `http://127.0.0.1:8000/login`  
Aplikasi staf: `http://127.0.0.1:8000/app`  
Pemesanan pengunjung: `http://127.0.0.1:8000/?mode=visitor`

PIN disimpan sebagai hash, login dibatasi rate limit, dan percobaan gagal berulang akan terkunci sementara. Untuk produksi, ganti PIN demo dan gunakan HTTPS.

## Konfigurasi

Pengaturan toko dapat diubah dari menu **Pengaturan** (Owner):

- Identitas toko dan catatan struk
- PPN (%)
- Jarak maksimal pemesanan (meter) dan koordinat toko (latitude/longitude) — khusus Owner/Admin, tidak ditampilkan di halaman pengunjung
- Footer struk

Bukti pembayaran disimpan privat di `storage/app/private/proofs` dan hanya dapat diakses staf yang login melalui route `orders/{order}/proof`.

## Struktur

```text
laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/     # Tipis: validasi request, panggil service, balas JSON
│   │   ├── Middleware/      # EnsureRole, SecurityHeaders
│   │   └── Requests/        # Form Request untuk validasi
│   ├── Models/              # Eloquent: User, Menu, Ingredient, Recipe, Order, ...
│   └── Services/            # Logika bisnis: OrderService, InventoryService, ...
├── database/
│   ├── migrations/
│   └── seeders/             # 14 menu, 20 bahan, 40 resep, pengaturan awal
├── public/
│   ├── css/app.css
│   └── js/{staff,visitor}.js
├── resources/views/
│   ├── auth/login.blade.php
│   ├── layouts/app.blade.php
│   ├── staff/index.blade.php
│   └── visitor/index.blade.php
└── routes/web.php
```

Alur arsitektur:

- Controller hanya menangani HTTP/AJAX, memanggil Form Request dan Service.
- Semua aturan bisnis (harga, stok, jarak, status pesanan) berada di `app/Services`.
- Endpoint AJAX mengembalikan JSON; halaman memakai `fetch` dengan CSRF token.
- Status pesanan: `pending_verification → processing → completed`, serta `cancelled`.

## Verifikasi

Alur berikut sudah diuji end-to-end: login Owner/Kasir, pembatasan peran, POS Tunai, laporan, keuangan, shift, pengaturan (termasuk lokasi toko), pemesanan pengunjung + unggah bukti, verifikasi pembayaran, penyelesaian pesanan, serta pencarian nomor HP.

Uji manual cepat:

1. Login Owner, buat transaksi Tunai di POS, lalu cek struk dan laporan.
2. Buka `/?mode=visitor` di jendela privat, pesan menu, unggah bukti, kirim.
3. Login Kasir, buka **Pesanan Masuk**, lihat bukti, verifikasi, lalu selesaikan.
4. Login Owner, buka **Pengaturan**, atur lokasi toko (GPS/manual) dan jarak maksimal.

## Catatan

- Aplikasi Node lama di root repositori dipertahankan sebagai referensi; aplikasi utama ada di folder `laravel/`.
- Jika port 8000 dipakai, jalankan `php artisan serve --port=8001`.
- Untuk mengosongkan data demo: `php artisan migrate:fresh --seed`.
