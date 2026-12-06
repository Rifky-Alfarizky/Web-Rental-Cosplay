# Panduan: Apa Saja yang Bisa Kamu Ganti Sendiri

Dokumen ini menjelaskan bagian mana yang boleh diubah, di mana letaknya, dan cara mengubahnya.
Urutannya dari yang paling mudah (tanpa menulis kode) sampai yang perlu mengedit file.

## Ringkasan cepat

| Mau mengganti... | Caranya | Letaknya |
|---|---|---|
| **Foto kostum** (utama dan detail) | Panel admin, tanpa coding | Login admin → Panel Admin → Kostum → Edit |
| Nama, harga, stok, ukuran, deskripsi kostum | Panel admin | Kostum → Edit |
| Menambah / menghapus kostum | Panel admin | Kostum → + Tambah Kostum |
| Nama kategori dan warna tema | Panel admin | Kategori |
| Password admin | Halaman akun | Klik nama kamu di navbar → Ganti Password |
| Nama toko, nomor WhatsApp, rekening, denda | Edit satu file | `includes/app.php` |
| Warna utama website | Edit satu file | `assets/css/style.css` (bagian `:root`) |
| Jumlah kostum per kategori di halaman depan | Edit satu angka | `includes/app.php` (`KOSTUM_PER_KATEGORI`) |

---

## 1. Mengganti FOTO kostum (paling sering dipakai)

Setiap kostum punya dua jenis foto:

| Jenis | Tampil di mana | Jumlah |
|---|---|---|
| **Foto utama** | Kartu di halaman depan, dan foto pertama di halaman detail | 1 per kostum |
| **Foto detail** | Galeri di halaman detail (foto kecil di bawah foto besar, dan bagian "Foto Detail Kostum") | Bebas, disarankan 3-5 |

### Cara A: lewat Panel Admin (disarankan)

1. Login memakai akun admin (`admin` / `admin123`, segera ganti passwordnya, lihat bagian 6).
2. Klik **Panel Admin** di navbar, lalu menu **Kostum**.
3. Cari kostum yang fotonya mau diganti, lalu klik **Edit**.
4. **Mengganti foto utama:** di bagian *Foto Utama*, klik **Choose File** dan pilih foto. Pratinjau langsung berubah. Klik **Simpan Perubahan**.
5. **Menambah foto detail:** scroll ke bagian *Foto Detail*, pilih foto, isi keterangan (misalnya "Tampak belakang"), lalu klik **Upload Foto**.
6. **Mengganti tulisan keterangan:** ketik di kolom keterangan di bawah foto, klik **Simpan**.
7. **Menghapus foto detail:** klik **Hapus** di bawah foto yang tidak diinginkan. Untuk mengganti satu foto detail, hapus yang lama lalu upload yang baru.

Buka halaman detail kostum di website untuk melihat hasilnya. Kalau tampilan belum berubah, tekan **Ctrl + F5**.

**Ketentuan foto:**
- Format: JPG, PNG, atau WEBP.
- Ukuran file: maksimal **2 MB** (batas bisa diubah di `includes/app.php`, bagian `MAKS_UKURAN_FILE`).
- Bentuk: **potret rasio 4:5**, misalnya 800 x 1000 piksel. Foto dengan rasio lain tetap tampil, tetapi bagian tepinya dipotong otomatis.
- Foto yang diupload diberi nama acak dan disimpan di `assets/img/kostum/`. Foto lama yang diganti ikut terhapus dari folder.
- Foto bawaan (gambar contoh berwarna) hanya penanda. Foto itu tidak terhapus dari folder, tetapi tidak dipakai lagi setelah kamu menggantinya.

### Cara B: lewat folder dan HeidiSQL (kalau mau mengganti banyak foto sekaligus)

1. Taruh semua foto di folder `assets/img/kostum/`. Disarankan satu sub-folder per kostum, misalnya `assets/img/kostum/ani-01/`.
   Gunakan nama file sederhana: huruf kecil, tanpa spasi, contoh `depan.jpg`.
2. Buka HeidiSQL (tombol **Database** di Laragon), pilih database `rental_cosplay`, lalu buka tab **Query**.
3. Jalankan perintah seperti ini:

```sql
-- Mengganti FOTO UTAMA kostum berkode ANI-01
UPDATE kostum SET gambar = 'ani-01/foto-utama.jpg' WHERE kode_kostum = 'ANI-01';

-- Mengganti FOTO DETAIL ke-2 (urutan 2) milik kostum nomor 1, sekaligus keterangannya
UPDATE kostum_foto SET file = 'ani-01/belakang.jpg', keterangan = 'Tampak belakang'
 WHERE kostum_id = 1 AND urutan = 2;

-- Menambah foto detail baru untuk kostum nomor 1
INSERT INTO kostum_foto (kostum_id, file, keterangan, urutan)
VALUES (1, 'ani-01/samping.jpg', 'Tampak samping', 5);
```

Nilai `gambar` dan `file` adalah alamat foto **di dalam** folder `assets/img/kostum/` (tanpa awalan `assets/img/kostum/`).

### Kostum nomor berapa? Kode apa?

Kode kostum: `ANI-xx` (Anime), `GAM-xx` (Game), `TOK-xx` (Tokusatsu), `VTB-xx` (Vtuber), `VOC-xx` (Vocaloid). Daftar lengkap bisa dilihat di Panel Admin → Kostum.

### Foto tidak muncul? Cek ini

- Nama file di database harus **persis sama** dengan nama file di folder (huruf besar/kecil dan ekstensi `.jpg` vs `.jpeg`).
- File harus ada di dalam `assets/img/kostum/`.
- Hindari spasi dan karakter aneh pada nama file.
- Tekan **Ctrl + F5** supaya browser memuat ulang gambar.

---

## 2. Mengubah data kostum

Di **Panel Admin → Kostum → Edit** kamu bisa mengubah:

- **Nama, kategori, deskripsi**
- **Stok per ukuran**: setiap ukuran punya stok sendiri. Isi angka di kotak ukuran yang kamu sewakan, contoh S = 1, M = 2, L = 3, XL = 2. Kosongkan kotak kalau ukuran itu tidak ada, isi 0 kalau ukuran itu ada tetapi habis. Website otomatis menghitung sisa stok tiap ukuran berdasarkan pesanan yang bertabrakan tanggalnya.
- **Harga sewa per hari** dan **deposit per hari**. Deposit mengikuti lama sewa: `deposit per hari x jumlah kostum x lama sewa`. Contoh: deposit per hari Rp 25.000, disewa 3 hari = deposit Rp 75.000. Kalau mau deposit lebih besar untuk kostum yang mahal, naikkan angka deposit per harinya.
- **Bahan** dan **Isi paket** (tampil di tabel spesifikasi halaman detail)
- **Status**: *Nonaktif* menyembunyikan kostum dari website tanpa menghapusnya.

**Menambah kostum baru:** klik **+ Tambah Kostum**, isi data, klik **Tambah Kostum**. Setelah tersimpan, kamu langsung bisa menambah foto detailnya.

**Menghapus kostum:** klik **Hapus**. Kostum yang pernah disewa tidak benar-benar dihapus, hanya dinonaktifkan, supaya riwayat pesanan tetap utuh.

> **Catatan jumlah kostum di halaman depan:** setiap kategori hanya menampilkan sejumlah kostum pertama (bawaan 7, urut berdasarkan nomor). Kostum ke-8 dan seterusnya tidak tampil di halaman depan. Untuk memunculkan kostum baru, nonaktifkan salah satu kostum lama di kategori itu, atau naikkan angka `KOSTUM_PER_KATEGORI` di `includes/app.php`.

---

## 3. Mengubah kategori

**Panel Admin → Kategori.** Kamu bisa mengubah nama, deskripsi, dan **warna tema** (warna ini dipakai di tombol kategori, garis judul, dan harga). Kategori baru langsung tampil di halaman depan. Kategori yang masih berisi kostum tidak bisa dihapus.

---

## 4. Identitas toko dan aturan rental (`includes/app.php`)

Buka file `includes/app.php` dengan VS Code atau Notepad, lalu ubah nilai di sebelah kanan.

| Pengaturan | Fungsi | Contoh isi |
|---|---|---|
| `NAMA_TOKO` | Nama di navbar, judul tab, dan footer | `'CosRent'` |
| `SLOGAN_TOKO` | Kalimat di banner halaman depan | `'Sewa kostum terlengkap di Pontianak'` |
| `ALAMAT_TOKO` | Alamat di footer | `'Jl. Contoh No. 1, Pontianak'` |
| `NO_WHATSAPP` | Nomor WhatsApp di footer | `'081234567890'` |
| `INFO_PEMBAYARAN` | Petunjuk bayar di halaman pesanan (nomor rekening, QRIS, dst.) | `"Transfer ke BCA 123456 a.n. Nama Kamu"` |
| `DENDA_PER_HARI` | Denda telat per kostum per hari (Rp) | `25000` |
| `MAKS_HARI_SEWA` | Lama sewa maksimal (hari) | `14` |
| `KOSTUM_PER_KATEGORI` | Jumlah kostum per kategori di halaman depan | `7` |
| `MAKS_UKURAN_FILE` | Batas ukuran foto yang diupload | `2 * 1024 * 1024` (2 MB) |

Aturan menulis: teks harus berada di dalam tanda kutip `'...'`, angka tanpa tanda kutip, dan setiap baris diakhiri titik koma `;`.

---

## 5. Tampilan (warna dan teks)

- **Warna utama:** buka `assets/css/style.css`, cari bagian `:root` di paling atas. Ubah kode warna `--warna-utama` (ungu) dan `--warna-aksen` (pink). Kode warna berformat `#7c3aed`, bisa dicari lewat "color picker" di Google.
- **Logo (emoji 🎭):** `includes/header.php`, cari tulisan `🎭`.
- **Teks banner dan judul halaman depan:** `index.php`, bagian *BAGIAN 1: Banner atas*.
- **Menu navigasi:** `includes/header.php`.
- **Jumlah kolom kartu kostum:** `assets/css/style.css`, cari `.grid-kostum` (desktop 4 kolom) dan aturan `@media` di bagian paling bawah (tablet dan HP).

---

## 6. Akun dan data contoh

**Mengganti password admin (lakukan segera):** login sebagai `admin`, klik nama di navbar (👤), lalu isi form **Ganti Password**.

**Membuat admin baru:** daftar akun biasa lewat halaman Daftar, lalu di HeidiSQL ubah kolom `role` pada tabel `users` untuk akun itu dari `pelanggan` menjadi `admin`.

**Menghapus akun contoh (`budi`, `sari`) dan transaksi contoh** sebelum website dipakai sungguhan, jalankan di HeidiSQL (urutannya jangan diubah):

```sql
DELETE FROM ulasan;
DELETE FROM pembayaran;
DELETE FROM detail_penyewaan;
DELETE FROM penyewaan;
DELETE FROM users WHERE username IN ('budi', 'sari');
```

**Mengembalikan semua data ke kondisi awal:** impor ulang `database.sql` (semua data lama akan hilang).

---

## 7. Yang sebaiknya JANGAN diubah

| Bagian | Alasannya |
|---|---|
| Nama tabel dan kolom di database | Dipakai langsung oleh kode PHP. Kalau diubah, kodenya ikut harus diubah |
| Nama fungsi di folder `backend/` | Dipanggil dari banyak halaman |
| Pemanggilan `e( ... )` di sekitar data yang ditampilkan | Mencegah serangan XSS (penyisipan skrip jahat) |
| `<?= csrf_field() ?>` dan `cek_csrf();` pada form | Melindungi form dari serangan CSRF |
| File `.htaccess` di folder `backend`, `config`, `includes`, `uploads/bukti` | Mencegah file penting dibuka langsung lewat browser |
| Folder `uploads/bukti/` | Tempat bukti pembayaran pelanggan |

Boleh diubah kalau kamu paham: teks komentar, teks tampilan di halaman, dan isi CSS.

---

## 8. Mau menambah fitur sendiri? Petunjuk singkat

- **Halaman baru untuk pelanggan:** salin `akun.php` sebagai contoh, mulai dari baris `require_once` dan `wajib_login_web();`.
- **Halaman baru untuk admin:** salin `admin/pengguna.php`, simpan di folder `admin/`, lalu daftarkan di `admin/_menu.php` (tambah satu baris pada `$daftar_menu`).
- **Aturan bisnis baru** (misalnya diskon): tambahkan di `backend/penyewaan.php`, di fungsi `buat_penyewaan()`.
- **Kolom baru untuk kostum:** tambahkan kolom di tabel `kostum` (HeidiSQL), tambahkan namanya di `siapkan_data_kostum()` (`backend/kostum.php`), tambahkan kolomnya di form `admin/kostum-form.php`, lalu tampilkan di `detail.php`.
