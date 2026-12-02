# Dokumentasi API CosRent (Backend)

Semua endpoint ada di folder `api/` dan menjawab dalam format **JSON**:

```json
{ "sukses": true, "pesan": "OK", "data": { ... } }
{ "sukses": false, "pesan": "Stok tidak cukup", "errors": null }
```

Kode status: `200/201` berhasil, `401` belum login, `403` bukan admin, `404` tidak ditemukan, `405` method salah, `422` input/aturan salah, `500` error server.

## Cara mencoba

- **GET** bisa langsung dibuka di browser, contoh: `http://localhost/Cosrent/api/kostum.php`
- **POST** pakai aplikasi pengetes API: **Thunder Client** (ekstensi VS Code), Postman, atau Insomnia.
- Login memakai **session cookie**, jadi lakukan `auth.php?aksi=masuk` dulu. Thunder Client dan Postman menyimpan cookie otomatis.
- Untuk body JSON: pilih Body -> JSON. Untuk upload gambar: pilih Body -> Form (multipart).

Catatan: halaman web (`index.php`, `admin/*.php`, dst.) memanggil fungsi `backend/` yang sama dengan API ini, sehingga hasilnya selalu konsisten. Form web dilindungi token CSRF; endpoint API memakai session cookie dan dimaksudkan untuk pengujian atau aplikasi lain.

Akun demo: `admin / admin123` (admin), `budi / user123` dan `sari / user123` (pelanggan).

## Akun - `api/auth.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| `?aksi=daftar` | POST | umum | nama_lengkap, username, email, password, [konfirmasi, no_hp, alamat] |
| `?aksi=masuk` | POST | umum | username, password, [ingat] |
| `?aksi=keluar` | POST | login | - |
| `?aksi=saya` | GET | login | - |
| `?aksi=ubah_profil` | POST | login | nama_lengkap, [no_hp, alamat] |
| `?aksi=ubah_password` | POST | login | password_lama, password_baru |

Contoh login (JSON):
```json
{ "username": "budi", "password": "user123", "ingat": true }
```

## Kategori - `api/kategori.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| (default) | GET | umum | - |
| `?aksi=tambah` | POST | admin | nama_kategori, [deskripsi, warna (contoh `#ec4899`)] |
| `?aksi=ubah&id=1` | POST | admin | nama_kategori, [deskripsi, warna] |
| `?aksi=hapus&id=1` | POST | admin | - (gagal jika masih dipakai kostum) |

## Kostum - `api/kostum.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| (default) | GET | umum | filter: kategori_id, cari, tgl_mulai, tgl_selesai, [status=semua/nonaktif khusus admin] |
| `?aksi=detail&id=1` | GET | umum | - |
| `?aksi=tambah` | POST | admin | form-data: nama_kostum, kategori_id, ukuran_tersedia (contoh `S,M,L`), harga_per_hari, [deposit, stok, asal_karakter, bahan, kelengkapan, deskripsi, kode_kostum, gambar (file)] |
| `?aksi=ubah&id=1` | POST | admin | kolom yang ingin diubah saja, [gambar (file)] |
| `?aksi=hapus&id=1` | POST | admin | - (kostum yang pernah disewa hanya dinonaktifkan) |
| `?aksi=tambah_foto&id=1` | POST | admin | form-data: foto (file), [keterangan]. Menambah foto detail ke kostum nomor 1 |
| `?aksi=hapus_foto&id=5` | POST | admin | - (id = nomor foto di tabel `kostum_foto`) |

Contoh cek stok untuk tanggal tertentu:
`api/kostum.php?tgl_mulai=2026-12-12&tgl_selesai=2026-12-14` -> kolom `stok_tersedia` dihitung untuk rentang itu.

## Penyewaan - `api/penyewaan.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| `?aksi=buat` | POST | login | JSON: tgl_sewa, tgl_kembali, items, [catatan] |
| `?aksi=saya` | GET | login | - |
| `?aksi=detail&id=1` | GET | pemilik / admin | - |
| `?aksi=batal&id=1` | POST | pemilik / admin | - |
| `?aksi=semua` | GET | admin | [status] |
| `?aksi=serahkan&id=1` | POST | admin | - |
| `?aksi=kembali&id=1` | POST | admin | [tgl_aktual] |

Contoh membuat pesanan:
```json
{
  "tgl_sewa": "2026-12-25",
  "tgl_kembali": "2026-12-27",
  "catatan": "Untuk event Comic Con",
  "items": [
    { "kostum_id": 1, "ukuran": "M", "jumlah": 1 },
    { "kostum_id": 5, "ukuran": "S", "jumlah": 1 }
  ]
}
```

Alur status: `menunggu_pembayaran` -> (pembayaran dikonfirmasi) `dipesan` -> (`serahkan`) `disewa` -> (`kembali`) `dikembalikan`. Pesanan bisa `dibatalkan` selama belum disewa.

Aturan yang dicek otomatis: tanggal valid dan tidak di masa lalu, lama sewa maksimal 14 hari, ukuran harus tersedia, stok dicek terhadap pesanan lain yang tanggalnya bertabrakan.

## Pembayaran - `api/pembayaran.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| `?aksi=kirim` | POST | login | form-data: penyewaan_id, metode (`transfer_bank`/`qris`/`tunai`), [jumlah], bukti_bayar (file gambar, wajib untuk transfer & qris) |
| `?aksi=daftar` | GET | admin | [status] |
| `?aksi=konfirmasi&id=1` | POST | admin | setuju (1/0), [catatan] |

Jumlah pembayaran harus sama dengan `total_sewa + total_deposit`.

## Ulasan - `api/ulasan.php`

| Aksi | Method | Akses | Input |
|---|---|---|---|
| `?kostum_id=1` | GET | umum | - |
| `?aksi=tambah` | POST | login | kostum_id, rating (1-5), [komentar] |
| `?aksi=hapus&id=1` | POST | pemilik / admin | - |

Ulasan hanya bisa diberikan setelah pelanggan menyewa dan mengembalikan kostum tersebut.

## Dashboard & pengguna (admin)

- `GET api/dashboard.php` : jumlah kostum, pelanggan, pesanan per status, pendapatan, kostum terlaris, stok habis, pesanan terlambat.
- `GET api/pengguna.php` : daftar semua akun.

## Urutan pengujian yang disarankan

1. `POST auth.php?aksi=masuk` sebagai **budi**, lalu `GET kostum.php` untuk melihat katalog.
2. `POST penyewaan.php?aksi=buat` (contoh JSON di atas). Catat `id` pesanan dari jawabannya.
3. `POST pembayaran.php?aksi=kirim` dengan form-data (penyewaan_id, metode=tunai).
4. Login sebagai **admin**, `GET pembayaran.php` lalu `POST pembayaran.php?aksi=konfirmasi&id=...` dengan `setuju=1`.
5. `POST penyewaan.php?aksi=serahkan&id=...` lalu `POST penyewaan.php?aksi=kembali&id=...` (coba isi `tgl_aktual` lebih lambat untuk melihat denda).
6. `GET dashboard.php` untuk melihat ringkasan.
