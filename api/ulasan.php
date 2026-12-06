<?php
// ============================================================
// API ULASAN
//   GET  api/ulasan.php?kostum_id=1           daftar ulasan satu kostum
//   POST api/ulasan.php?aksi=tambah           (login) kostum_id, rating (1-5), [komentar]
//   POST api/ulasan.php?aksi=hapus&id=1       (login) pemilik ulasan / admin
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    $aksi  = $_GET['aksi'] ?? 'daftar';
    $input = ambil_input();
    $id    = (int) ($_GET['id'] ?? 0);

    switch ($aksi) {
        // Daftar ulasan satu kostum
        case 'daftar':
            wajib_method('GET');
            sukses(get_ulasan_kostum($pdo, (int) ($input['kostum_id'] ?? 0)));

        // Pelanggan memberi ulasan
        case 'tambah':
            wajib_method('POST');
            tambah_ulasan($pdo, api_wajib_login(), $input);
            sukses(null, 'Terima kasih, ulasan tersimpan.', 201);

        // Menghapus ulasan
        case 'hapus':
            wajib_method('POST');
            $user_id = api_wajib_login();
            hapus_ulasan($pdo, $id, $user_id, adalah_admin());
            sukses(null, 'Ulasan dihapus.');

        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
