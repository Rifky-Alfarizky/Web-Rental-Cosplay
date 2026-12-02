<?php
// ============================================================
// FILE PEMBUKA UNTUK SEMUA ENDPOINT API
// Isinya: session, koneksi database, modul backend, dan beberapa penjaga akses.
// ============================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../backend/semua.php';

// Pastikan method HTTP sesuai (GET / POST)
function wajib_method($method) {
    // $_SERVER['REQUEST_METHOD'] berisi cara permintaan dikirim: GET (ambil data) atau POST (kirim data)
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        // 405 = method tidak diizinkan
        gagal("Aksi ini harus memakai method $method.", 405);
    }
}

// Harus login. Mengembalikan id user yang sedang login.
function api_wajib_login() {
    // Belum login
    if (!sudah_login()) {
        // 401 = belum login
        gagal('Silakan login terlebih dahulu.', 401);
    }
    // Kembalikan nomor user yang sedang login
    return (int) $_SESSION['user_id'];
}

// Harus login sebagai admin.
function api_wajib_admin() {
    api_wajib_login();
    // Sudah login, tetapi bukan admin
    if (!adalah_admin()) {
        // 403 = dilarang
        gagal('Hanya admin yang boleh mengakses ini.', 403);
    }
}

// Menjalankan isi endpoint dan menangkap semua error menjadi jawaban JSON yang rapi.
function tangani($isi) {
    try {
        // Jalankan isi endpoint
        $isi();
    // Kesalahan yang disengaja (contoh: stok habis). Pesannya aman ditampilkan
    } catch (ValidasiException $e) {
        gagal($e->getMessage(), 422);        // kesalahan input / aturan bisnis
    } catch (Throwable $e) {
        // Kesalahan program/database. Pesan detail ditampilkan agar mudah debug saat pengembangan.
        gagal('Terjadi kesalahan pada server.', 500, ['detail' => $e->getMessage()]);
    }
}
