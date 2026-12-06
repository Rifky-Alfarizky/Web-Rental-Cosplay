<?php
// ============================================================
// API PENGGUNA (admin)
//   GET api/pengguna.php   daftar semua akun beserta jumlah pesanannya
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    // Hanya boleh dibuka dengan GET
    wajib_method('GET');
    // Hanya admin
    api_wajib_admin();
    // Kirim daftar semua akun sebagai JSON
    sukses(get_semua_pengguna($pdo));
});
