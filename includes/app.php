<?php
// ============================================================
// PENGATURAN UMUM APLIKASI
// File ini berisi angka dan teks yang SERING DIUBAH.
// Cukup ubah nilai di sebelah kanan (di dalam tanda kutip atau angkanya).
// Panduan lengkap: docs/PANDUAN_MENGGANTI.md
// ============================================================

// Zona waktu (WIB untuk Pontianak). Dipakai untuk tanggal "hari ini".
date_default_timezone_set('Asia/Pontianak');

// ---------- IDENTITAS TOKO (tampil di navbar, footer, dan halaman pesanan) ----------
define('NAMA_TOKO',   'CosRent');
define('SLOGAN_TOKO', 'Anime, game, tokusatsu, vtuber, sampai vocaloid. Pilih kostum favorit dan tampil percaya diri di event berikutnya.');
define('ALAMAT_TOKO', 'Pontianak, Kalimantan Barat');
define('NO_WHATSAPP', '081200000000');   // nomor WhatsApp admin (tampil di footer)

// Petunjuk pembayaran yang dilihat pelanggan di halaman pesanan.
// Tanda \n berarti pindah baris.
define('INFO_PEMBAYARAN', "Transfer ke Bank BCA 1234567890 a.n. CosRent\nAtau bayar lewat QRIS di toko.\nSetelah membayar, upload foto bukti pembayaran di bawah ini.");

// ---------- ATURAN RENTAL ----------
define('DENDA_PER_HARI',     25000);   // denda telat: Rp per kostum per hari
define('MAKS_HARI_SEWA',     14);      // lama sewa maksimal (hari)
define('KOSTUM_PER_KATEGORI', 7);      // jumlah kostum yang tampil per kategori di halaman utama

// ---------- UPLOAD GAMBAR ----------
define('MAKS_UKURAN_FILE', 2 * 1024 * 1024);   // batas upload gambar: 2 MB (2 * 1024 * 1024 byte)

// Lokasi folder penyimpanan di komputer (jangan diubah kecuali memindah folder)
define('FOLDER_GAMBAR_KOSTUM', __DIR__ . '/../assets/img/kostum/');   // foto kostum
define('FOLDER_BUKTI_BAYAR',   __DIR__ . '/../uploads/bukti/');       // bukti pembayaran
