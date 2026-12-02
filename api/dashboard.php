<?php
// ============================================================
// API DASHBOARD (admin)
//   GET api/dashboard.php   ringkasan angka: kostum, pelanggan, pesanan per status,
//                           pendapatan, kostum terlaris, stok habis, pesanan terlambat
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    // Hanya boleh dibuka dengan GET
    wajib_method('GET');
    // Hanya admin
    api_wajib_admin();
    // Kirim semua angka ringkasan sebagai JSON
    sukses(get_statistik($pdo));
});
