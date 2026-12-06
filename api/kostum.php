<?php
// ============================================================
// API KOSTUM
//   GET  api/kostum.php                       daftar kostum aktif
//        filter: ?kategori_id=1 &cari=ninja &tgl_mulai=2026-12-10 &tgl_selesai=2026-12-12
//        (admin boleh tambah ?status=semua atau ?status=nonaktif)
//   GET  api/kostum.php?aksi=detail&id=1      detail + ulasan
//   POST api/kostum.php?aksi=tambah           (admin) form-data, gambar = file
//   POST api/kostum.php?aksi=ubah&id=1        (admin) kirim kolom yang mau diubah saja
//   POST api/kostum.php?aksi=hapus&id=1       (admin)
//   POST api/kostum.php?aksi=tambah_foto&id=1 (admin) form-data: foto = file, [keterangan]
//   POST api/kostum.php?aksi=hapus_foto&id=5  (admin) id = id foto
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    // Bawaan: menampilkan daftar kostum
    $aksi  = $_GET['aksi'] ?? 'daftar';
    $input = ambil_input();
    $id    = (int) ($_GET['id'] ?? 0);

    switch ($aksi) {
        // Daftar kostum (bisa difilter lewat alamat)
        case 'daftar':
            wajib_method('GET');
            // Hanya admin yang boleh melihat kostum nonaktif
            if (!adalah_admin()) {
                $input['status'] = 'aktif';
            }
            sukses(get_daftar_kostum($pdo, $input));

        // Detail satu kostum beserta foto dan ulasan
        case 'detail':
            wajib_method('GET');
            $kostum = get_detail_kostum($pdo, $id);
            if (!$kostum) {
                gagal('Kostum tidak ditemukan.', 404);
            }
            sukses($kostum);

        // Menambah kostum baru (khusus admin)
        case 'tambah':
            wajib_method('POST');
            api_wajib_admin();
            $baru = tambah_kostum($pdo, $input, $_FILES['gambar'] ?? null);
            sukses(['id' => $baru], 'Kostum berhasil ditambahkan.', 201);

        // Mengubah kostum (khusus admin)
        case 'ubah':
            wajib_method('POST');
            api_wajib_admin();
            ubah_kostum($pdo, $id, $input, $_FILES['gambar'] ?? null);
            sukses(get_detail_kostum($pdo, $id), 'Kostum berhasil diubah.');

        // Menghapus atau menonaktifkan kostum (khusus admin)
        case 'hapus':
            wajib_method('POST');
            api_wajib_admin();
            $hasil = hapus_kostum($pdo, $id);
            sukses(null, "Kostum berhasil $hasil.");

        // Menambah foto detail (khusus admin)
        case 'tambah_foto':
            wajib_method('POST');
            api_wajib_admin();
            $foto_id = tambah_foto_kostum($pdo, $id, $_FILES['foto'] ?? null, $input['keterangan'] ?? null);
            sukses(['id' => $foto_id], 'Foto ditambahkan.', 201);

        // Menghapus foto detail (khusus admin)
        case 'hapus_foto':
            wajib_method('POST');
            api_wajib_admin();
            hapus_foto_kostum($pdo, $id);
            sukses(null, 'Foto dihapus.');

        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
