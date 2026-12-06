<?php
// ============================================================
// BACKEND DASHBOARD ADMIN: ringkasan angka untuk halaman admin
// ============================================================

function get_statistik($pdo) {
    // Semua angka dikumpulkan di satu array lalu dikembalikan
    $hasil = [];

    // fetchColumn() mengambil satu nilai saja (hasil COUNT)
    $hasil['total_kostum']    = (int) $pdo->query("SELECT COUNT(*) FROM kostum WHERE status = 'aktif'")->fetchColumn();
    $hasil['total_pelanggan'] = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();
    $hasil['total_penyewaan'] = (int) $pdo->query("SELECT COUNT(*) FROM penyewaan")->fetchColumn();

    // Jumlah pesanan per status
    // Siapkan semua status dengan nilai 0, supaya status yang belum ada pesanannya tetap tampil
    $per_status = ['menunggu_pembayaran' => 0, 'dipesan' => 0, 'disewa' => 0, 'dikembalikan' => 0, 'dibatalkan' => 0];
    // GROUP BY status = hitung jumlah pesanan untuk tiap status
    foreach ($pdo->query("SELECT status, COUNT(*) AS jumlah FROM penyewaan GROUP BY status") as $baris) {
        $per_status[$baris['status']] = (int) $baris['jumlah'];
    }
    // Simpan hitungan per status ke hasil
    $hasil['penyewaan_per_status'] = $per_status;

    // Pembayaran yang menunggu dicek admin
    $hasil['pembayaran_menunggu'] = (int) $pdo->query(
        "SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu_konfirmasi'"
    )->fetchColumn();

    // Pendapatan sewa = total sewa dari pesanan yang sudah dibayar (dipesan/disewa/dikembalikan).
    // Deposit adalah uang titipan, jadi tidak dihitung sebagai pendapatan. Denda dihitung terpisah.
    $hasil['pendapatan_sewa'] = (int) $pdo->query(
        "SELECT COALESCE(SUM(p.total_sewa), 0) FROM penyewaan p
         WHERE p.status IN ('dipesan', 'disewa', 'dikembalikan')"
    )->fetchColumn();
    $hasil['pendapatan_denda'] = (int) $pdo->query(
        "SELECT COALESCE(SUM(denda), 0) FROM penyewaan WHERE status = 'dikembalikan'"
    )->fetchColumn();

    // 5 kostum paling sering disewa
    // Kostum yang paling sering disewa (pesanan batal tidak dihitung)
    $hasil['kostum_terlaris'] = $pdo->query(
        "SELECT k.id, k.nama_kostum, SUM(d.jumlah) AS total_disewa
         FROM detail_penyewaan d
         JOIN penyewaan p ON p.id = d.penyewaan_id AND p.status <> 'dibatalkan'
         JOIN kostum k ON k.id = d.kostum_id
         GROUP BY k.id, k.nama_kostum
         ORDER BY total_disewa DESC, k.id LIMIT 5"
    )->fetchAll();

    // Stok sekarang dipisah per ukuran (tabel kostum_ukuran), jadi ada dua daftar:
    // 1) Kostum yang SEMUA ukurannya habis (total stok 0)
    $hasil['kostum_stok_habis'] = $pdo->query(
        "SELECT k.id, k.nama_kostum FROM kostum k
         WHERE k.status = 'aktif'
           AND COALESCE((SELECT SUM(ku.stok) FROM kostum_ukuran ku WHERE ku.kostum_id = k.id), 0) = 0"
    )->fetchAll();

    // 2) Ukuran tertentu yang stoknya 0 (kostumnya masih punya ukuran lain)
    $hasil['ukuran_stok_habis'] = $pdo->query(
        "SELECT k.id, k.nama_kostum, ku.ukuran
         FROM kostum_ukuran ku
         JOIN kostum k ON k.id = ku.kostum_id
         WHERE k.status = 'aktif' AND ku.stok = 0
           AND COALESCE((SELECT SUM(x.stok) FROM kostum_ukuran x WHERE x.kostum_id = k.id), 0) > 0
         ORDER BY k.id, FIELD(ku.ukuran, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL')"
    )->fetchAll();

    // Pesanan yang sudah lewat tanggal kembali tapi belum dikembalikan
    // Status masih 'disewa' tetapi tanggal kembali sudah lewat (CURDATE() = hari ini)
    $hasil['pesanan_terlambat'] = $pdo->query(
        "SELECT p.id, p.kode_sewa, u.nama_lengkap, p.tgl_kembali
         FROM penyewaan p JOIN users u ON u.id = p.user_id
         WHERE p.status = 'disewa' AND p.tgl_kembali < CURDATE()"
    )->fetchAll();

    // Kembalikan semua angka ke halaman yang memanggil
    return $hasil;
}
