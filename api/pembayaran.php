<?php
// ============================================================
// API PEMBAYARAN
//   POST api/pembayaran.php?aksi=kirim        (login) form-data: penyewaan_id, metode, [jumlah], bukti_bayar = file
//   GET  api/pembayaran.php?aksi=daftar       (admin) boleh &status=menunggu_konfirmasi
//   POST api/pembayaran.php?aksi=konfirmasi&id=1   (admin) setuju=1 atau 0, [catatan]
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    $aksi  = $_GET['aksi'] ?? 'daftar';
    $input = ambil_input();
    $id    = (int) ($_GET['id'] ?? 0);

    switch ($aksi) {
        // Pelanggan mengirim bukti pembayaran
        case 'kirim':
            wajib_method('POST');
            $user_id = api_wajib_login();
            $baru = kirim_pembayaran($pdo, (int) ($input['penyewaan_id'] ?? 0), $user_id, $input, $_FILES['bukti_bayar'] ?? null);
            sukses(['id' => $baru], 'Pembayaran terkirim, menunggu konfirmasi admin.', 201);

        // Daftar pembayaran (admin)
        case 'daftar':
            wajib_method('GET');
            api_wajib_admin();
            sukses(get_daftar_pembayaran($pdo, $input['status'] ?? null));

        // Admin menyetujui / menolak pembayaran
        case 'konfirmasi':
            wajib_method('POST');
            api_wajib_admin();
            // Ubah nilai kiriman (1, true, 'ya') menjadi true/false
            $setuju = filter_var($input['setuju'] ?? false, FILTER_VALIDATE_BOOLEAN);
            proses_konfirmasi_pembayaran($pdo, $id, $setuju, $input['catatan'] ?? null);
            sukses(null, $setuju ? 'Pembayaran dikonfirmasi. Pesanan berstatus "dipesan".' : 'Pembayaran ditolak.');

        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
