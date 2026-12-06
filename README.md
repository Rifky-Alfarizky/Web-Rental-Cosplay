# 🎭 CosRent - Web Rental Cosplay

Website pengelola rental kostum cosplay (tugas mata kuliah Pemrograman Web). Dibuat dengan PHP native, MySQL, HTML, CSS, dan JavaScript, dijalankan dengan Laragon. Backend dan frontend sudah menyatu: halaman web memakai fungsi backend yang sama dengan API-nya.

## Status Pengembangan

| Milestone | Isi | Status |
|---|---|---|
| Tahap 1 | Rancangan awal antarmuka | Selesai |
| Tahap 2 | Login, create account, halaman utama | Selesai |
| Tahap 3 | Backend: database, logika penyewaan, pembayaran, ulasan, API | Selesai |
| Tahap 4 | Frontend: halaman utama per kategori dan halaman detail kostum | Selesai |
| Tahap 5 | Penyatuan: form sewa, pembayaran, riwayat, akun, dan panel admin | Selesai |

## Fitur

**Untuk pengunjung dan pelanggan**
- Halaman utama: 5 kategori (Anime, Game, Tokusatsu, Vtuber, Vocaloid), masing-masing 7 kostum.
- Halaman detail kostum: galeri foto, lightbox, spesifikasi, ulasan, kostum serupa.
- Daftar akun, login, "Ingat saya" (cookie 30 hari), logout.
- **Form sewa** di halaman detail dengan estimasi biaya langsung. Stok dan tanggal dicek otomatis oleh server.
- **Pesanan Saya**: riwayat, rincian biaya, kirim bukti pembayaran, batalkan pesanan, beri ulasan setelah kostum kembali.
- **Akun Saya**: ubah profil dan password.

**Untuk admin (menu Panel Admin)**
- **Dashboard**: ringkasan pesanan, pendapatan, kostum terlaris, stok habis, pesanan terlambat.
- **Kostum**: tambah, ubah, nonaktifkan, hapus, **ganti foto utama, tambah/hapus foto detail** (tanpa coding).
- **Kategori**: nama, deskripsi, warna tema.
- **Pesanan**: serahkan kostum, terima pengembalian (denda telat dihitung otomatis), batalkan.
- **Pembayaran**: setujui atau tolak bukti bayar (pesanan otomatis menjadi "dipesan" kalau disetujui).
- **Pengguna**: daftar akun.

**API JSON** untuk semua fitur di atas: lihat [docs/API.md](docs/API.md).

## Aturan Perhitungan

| Hal | Rumus |
|---|---|
| Lama sewa | Selisih tanggal + 1 (hari pertama dan terakhir sama-sama dihitung). Sewa 12-14 Des = 3 hari |
| Biaya sewa | `harga per hari x jumlah x lama sewa` |
| **Deposit** | `deposit per hari x jumlah x lama sewa` (makin lama disewa, makin besar deposit) |
| Total bayar | biaya sewa + deposit |
| Denda telat | `denda per hari x jumlah x hari telat` (dipotong dari deposit) |
| **Stok** | Dihitung **per ukuran**. Contoh: ukuran M stok 2 sudah dipesan 2 orang di tanggal yang sama -> ukuran M penuh, ukuran lain tetap bisa disewa |

## Alur Pesanan

```
Pelanggan pesan -> menunggu_pembayaran
   -> upload bukti bayar -> admin setujui -> dipesan
   -> admin serahkan kostum -> disewa
   -> admin terima kembali -> dikembalikan (denda dihitung kalau telat)
Pesanan bisa dibatalkan selama belum disewa.
```

## Struktur Database

```mermaid
erDiagram
    users ||--o{ penyewaan : membuat
    penyewaan ||--|{ detail_penyewaan : berisi
    kostum ||--o{ detail_penyewaan : disewa
    kategori ||--o{ kostum : mengelompokkan
    kostum ||--o{ kostum_ukuran : punya
    kostum ||--o{ kostum_foto : punya
    penyewaan ||--o{ pembayaran : dibayar
    users ||--o{ ulasan : menulis
    kostum ||--o{ ulasan : diulas
```

| Tabel | Fungsi |
|---|---|
| `users` | Akun admin dan pelanggan (password disimpan sebagai hash) |
| `kategori` | Kelompok kostum beserta warna tema |
| `kostum` | Data kostum: kode, nama, bahan, kelengkapan, harga per hari, deposit per hari, foto utama, status |
| `kostum_ukuran` | **Stok per ukuran** (satu baris = satu ukuran milik satu kostum, contoh S:1, M:2, L:3, XL:2) |
| `kostum_foto` | Foto detail tiap kostum |
| `penyewaan` | Satu baris per pesanan |
| `detail_penyewaan` | Kostum apa saja dalam satu pesanan |
| `pembayaran` | Bukti bayar dan status konfirmasi |
| `ulasan` | Rating dan komentar |

## Struktur Folder dan Cara Kerjanya

```
Web-Rental-Cosplay/
├── index.php, detail.php               # Halaman publik: beranda dan detail kostum (+ form sewa)
├── login.php, register.php, logout.php # Akun
├── pesanan-saya.php, pesanan.php       # Riwayat dan detail pesanan pelanggan
├── akun.php                            # Profil dan ganti password
├── admin/                              # Panel admin (hanya untuk role admin)
│   ├── _boot.php, _menu.php            #   penjaga akses dan menu
│   ├── index.php, kostum.php, kostum-form.php,
│   └── kategori.php, pesanan.php, pembayaran.php, pengguna.php
├── backend/                            # LOGIKA BISNIS dan query database
│   ├── fungsi.php, pengguna.php, kategori.php, kostum.php,
│   └── penyewaan.php, pembayaran.php, ulasan.php, dashboard.php, semua.php
├── api/                                # Endpoint JSON (memakai fungsi backend yang sama)
├── includes/                           # auth, header, footer, koneksi database, pengaturan aplikasi
├── assets/css, assets/js               # Tampilan dan interaksi
├── assets/img/kostum/                  # FOTO KOSTUM
├── uploads/bukti/                      # Bukti pembayaran
├── database.sql                        # Struktur tabel + data contoh
└── docs/                               # API.md dan PANDUAN_MENGGANTI.md
```

Pembagian tugas (supaya mudah dijelaskan):
1. **Halaman web** (`index.php`, `detail.php`, `admin/*.php`, dst.) menerima form dan menampilkan hasil.
2. **`backend/`** berisi aturan dan query database. Halaman web dan API memanggil fungsi yang sama.
3. **`includes/auth.php`** menangani session, cookie "Ingat saya", pesan flash, dan token CSRF.
4. **`api/`** adalah pintu masuk JSON untuk aplikasi lain atau untuk pengujian.

## Cara Menjalankan dengan Laragon

1. Letakkan folder proyek di `C:\laragon\www\`.
2. Buka Laragon, klik **Start All**.
3. Impor database. Klik **Terminal** di Laragon, masuk ke folder proyek, lalu jalankan:
   ```bash
   mysql -u root < database.sql
   ```
   Atau lewat HeidiSQL: **File → Run SQL file...** lalu pilih `database.sql`. File ini menghapus dan membuat ulang semua tabel.
4. Buka `http://localhost/Web-Rental-Cosplay/` (sesuaikan nama folder).

### Akun contoh

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin123` | Admin |
| `budi` | `user123` | Pelanggan |
| `sari` | `user123` | Pelanggan |

Ganti password admin sebelum website dipakai sungguhan.

## Yang Bisa Kamu Ganti Sendiri

Panduan lengkap (terutama **cara mengganti foto kostum**) ada di **[docs/PANDUAN_MENGGANTI.md](docs/PANDUAN_MENGGANTI.md)**. Ringkasnya:

| Mau mengganti | Caranya |
|---|---|
| Foto kostum, data kostum, kategori | Panel Admin (tanpa coding) |
| Nama toko, WhatsApp, rekening, denda, lama sewa maksimal | `includes/app.php` |
| Warna website | `assets/css/style.css` (bagian `:root`) |

## Keamanan yang Sudah Diterapkan

- Password disimpan sebagai hash; query memakai prepared statement (aman dari SQL injection).
- Output HTML di-escape dengan `e()` (aman dari XSS).
- Semua form web memakai token CSRF.
- Token "Ingat saya" disimpan sebagai hash, cookie memakai `httponly`.
- Upload dibatasi gambar (isi file dicek), maksimal 2 MB, nama file diacak.
- Pembuatan pesanan dan konfirmasi pembayaran memakai transaksi database.
- Halaman admin hanya bisa dibuka oleh akun berperan `admin`.
- Folder `backend/` dan `includes/` tidak bisa dibuka langsung dari browser.

## Pengembang

Rifky Alfarizky
