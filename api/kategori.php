<?php
// ============================================================
// API KATEGORI
//   GET  api/kategori.php                     daftar kategori
//   POST api/kategori.php?aksi=tambah         (admin) nama_kategori, [deskripsi]
//   POST api/kategori.php?aksi=ubah&id=1      (admin)
//   POST api/kategori.php?aksi=hapus&id=1     (admin)
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    $aksi  = $_GET['aksi'] ?? 'daftar';
    $input = ambil_input();
    $id    = (int) ($_GET['id'] ?? 0);

    switch ($aksi) {
        // Daftar kategori (terbuka untuk umum)
        case 'daftar':
            wajib_method('GET');
            sukses(get_semua_kategori($pdo));

        // Tambah kategori (admin)
        case 'tambah':
            wajib_method('POST');
            api_wajib_admin();
            sukses(['id' => tambah_kategori($pdo, $input)], 'Kategori ditambahkan.', 201);

        // Ubah kategori (admin)
        case 'ubah':
            wajib_method('POST');
            api_wajib_admin();
            ubah_kategori($pdo, $id, $input);
            sukses(null, 'Kategori diubah.');

        // Hapus kategori (admin)
        case 'hapus':
            wajib_method('POST');
            api_wajib_admin();
            hapus_kategori($pdo, $id);
            sukses(null, 'Kategori dihapus.');

        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
