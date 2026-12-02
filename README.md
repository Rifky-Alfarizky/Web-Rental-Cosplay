# CosRent — versi statis GitHub Pages

Versi ini mengubah antarmuka aplikasi PHP/MySQL menjadi HTML, CSS, dan JavaScript statis.

## Deploy ke GitHub Pages
1. Buat repository GitHub baru.
2. Upload seluruh isi folder ini ke root repository (pastikan `index.html` ada di root).
3. Di GitHub buka **Settings → Pages**.
4. Pada **Build and deployment**, pilih **Deploy from a branch**, branch `main`, folder `/ (root)`, lalu Save.
5. Tunggu proses deployment selesai dan buka URL GitHub Pages.

## Catatan penting tentang fitur dan database
- `database.sql` disimpan utuh sebagai arsip skema dan data awal MySQL dari project sebelumnya.
- GitHub Pages hanya menyajikan file statis; PHP, API PHP, session server, upload file ke server, dan MySQL tidak dapat dijalankan di sana.
- Versi statis ini menggunakan `localStorage` untuk demo akun, pesanan, profil, ulasan, dan pengelolaan katalog di browser. Data hanya tersimpan pada browser/perangkat yang digunakan, bukan database bersama.
- Akun demo admin: `admin` / `admin123`. Akun pelanggan dapat dibuat lewat halaman Daftar. Ini hanya simulasi frontend, bukan autentikasi aman untuk produksi.
- Untuk transaksi sungguhan, pembayaran, sinkronisasi pengguna, serta database bersama, hubungkan frontend ini ke backend/API eksternal (misalnya Supabase atau Firebase) dan jangan menyimpan kredensial rahasia di JavaScript.

## Struktur
- `index.html`, `detail.html`, `login.html`, `register.html`, `pesanan.html`, `pesanan-saya.html`, `akun.html`, `admin.html`: halaman statis.
- `data.js`: katalog awal hasil konversi dari data SQL.
- `assets/`: CSS, JavaScript, dan seluruh gambar kostum.
- `database.sql`: database asli, tidak diubah.
