<?php
// ============================================================
// FILE PEMBUKA UNTUK SEMUA HALAMAN ADMIN
// Dipanggil paling atas oleh setiap file di folder admin/.
// Tugasnya: memuat semua kebutuhan dan MENOLAK siapa pun yang bukan admin.
// ============================================================
require_once __DIR__ . '/../includes/auth.php';    // session, koneksi database, fungsi bantu
require_once __DIR__ . '/../backend/semua.php';    // semua modul backend

// Halaman di folder admin/ berada satu tingkat lebih dalam,
// jadi alamat CSS, gambar, dan link harus diberi awalan "../" (dipakai header.php)
$base = '../';

// Penjaga akses: bukan admin -> pindah halaman
if (!adalah_admin()) {
    set_flash('Halaman ini khusus admin.', 'error');
    alihkan(sudah_login() ? '../index.php' : '../login.php');
}
