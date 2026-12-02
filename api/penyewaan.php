<?php
// ============================================================
// API PENYEWAAN
//   POST api/penyewaan.php?aksi=buat          (login) JSON: tgl_sewa, tgl_kembali, items[], [catatan]
//   GET  api/penyewaan.php?aksi=saya          (login) riwayat pesanan sendiri
//   GET  api/penyewaan.php?aksi=detail&id=1   (login) pemilik pesanan atau admin
//   POST api/penyewaan.php?aksi=batal&id=1    (login) pemilik / admin
//   GET  api/penyewaan.php?aksi=semua         (admin) boleh &status=disewa
//   POST api/penyewaan.php?aksi=serahkan&id=1 (admin) dipesan -> disewa
//   POST api/penyewaan.php?aksi=kembali&id=1  (admin) disewa -> dikembalikan, [tgl_aktual]
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    $aksi  = $_GET['aksi'] ?? 'saya';
    $input = ambil_input();
    $id    = (int) ($_GET['id'] ?? 0);

    switch ($aksi) {
        // Pelanggan membuat pesanan baru
        case 'buat':
            wajib_method('POST');
            $user_id = api_wajib_login();
            sukses(buat_penyewaan($pdo, $user_id, $input), 'Pesanan dibuat. Silakan lakukan pembayaran.', 201);

        // Riwayat pesanan milik user yang login
        case 'saya':
            wajib_method('GET');
            sukses(get_penyewaan_user($pdo, api_wajib_login()));

        // Detail satu pesanan (hanya pemilik atau admin)
        case 'detail':
            wajib_method('GET');
            $user_id = api_wajib_login();
            $p = get_detail_penyewaan($pdo, $id);
            // Pesanan orang lain disamarkan sebagai 'tidak ditemukan'
            if (!$p || (!adalah_admin() && (int) $p['user_id'] !== $user_id)) {
                gagal('Pesanan tidak ditemukan.', 404);
            }
            sukses($p);

        // Membatalkan pesanan
        case 'batal':
            wajib_method('POST');
            $user_id = api_wajib_login();
            batalkan_penyewaan($pdo, $id, $user_id, adalah_admin());
            sukses(null, 'Pesanan dibatalkan.');

        // Semua pesanan (admin)
        case 'semua':
            wajib_method('GET');
            api_wajib_admin();
            sukses(get_semua_penyewaan($pdo, $input['status'] ?? null));

        // Admin menyerahkan kostum ke pelanggan
        case 'serahkan':
            wajib_method('POST');
            api_wajib_admin();
            serahkan_kostum($pdo, $id);
            sukses(null, 'Kostum diserahkan ke pelanggan. Status: disewa.');

        // Admin menerima kostum kembali (denda dihitung otomatis)
        case 'kembali':
            wajib_method('POST');
            api_wajib_admin();
            sukses(kembalikan_kostum($pdo, $id, $input['tgl_aktual'] ?? null), 'Kostum dikembalikan.');

        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
