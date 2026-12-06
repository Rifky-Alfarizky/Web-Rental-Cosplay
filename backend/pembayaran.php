<?php
// ============================================================
// BACKEND PEMBAYARAN
// Pelanggan upload bukti bayar -> admin konfirmasi -> pesanan jadi "dipesan"
// ============================================================

const METODE_BAYAR = ['transfer_bank', 'qris', 'tunai'];

// ---- Pelanggan mengirim pembayaran ----
// $file = $_FILES['bukti_bayar'] (wajib untuk transfer_bank dan qris)
function kirim_pembayaran($pdo, $penyewaan_id, $user_id, $d, $file = null) {
    // Pastikan pesanan ini benar milik user yang membayar
    $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ? AND user_id = ?");
    $stmt->execute([$penyewaan_id, $user_id]);
    $p = $stmt->fetch();
    if (!$p) {
        throw new ValidasiException('Pesanan tidak ditemukan.');
    }
    // Hanya pesanan yang menunggu pembayaran yang boleh dibayar
    if ($p['status'] !== 'menunggu_pembayaran') {
        throw new ValidasiException('Pesanan ini tidak sedang menunggu pembayaran.');
    }

    // Metode bayar harus salah satu dari daftar METODE_BAYAR
    $metode = $d['metode'] ?? '';
    if (!in_array($metode, METODE_BAYAR, true)) {
        throw new ValidasiException('Metode bayar tidak valid. Pilihan: ' . implode(', ', METODE_BAYAR));
    }

    // Jumlah harus pas: total sewa + deposit
    $total = $p['total_sewa'] + $p['total_deposit'];
    $jumlah = (int) ($d['jumlah'] ?? $total);
    // (int) agar perbandingan angka dengan angka
    if ($jumlah !== (int) $total) {
        throw new ValidasiException('Jumlah pembayaran harus ' . format_rupiah($total) . '.');
    }

    // Kalau masih ada pembayaran yang belum dicek admin, tidak boleh kirim lagi
    $cek = $pdo->prepare("SELECT id FROM pembayaran WHERE penyewaan_id = ? AND status = 'menunggu_konfirmasi'");
    $cek->execute([$penyewaan_id]);
    if ($cek->fetch()) {
        throw new ValidasiException('Pembayaran sebelumnya masih menunggu konfirmasi admin.');
    }

    // Simpan foto bukti ke folder uploads/bukti/ (hasilnya nama file acak, atau null kalau tidak ada file)
    $bukti = simpan_upload($file, FOLDER_BUKTI_BAYAR, 'bukti');
    // Transfer dan QRIS wajib melampirkan bukti; tunai tidak perlu
    if ($metode !== 'tunai' && !$bukti) {
        throw new ValidasiException('Bukti pembayaran (gambar) wajib diupload.');
    }

    // Simpan data pembayaran, statusnya otomatis 'menunggu_konfirmasi'
    $ins = $pdo->prepare("INSERT INTO pembayaran (penyewaan_id, metode, jumlah, bukti_bayar) VALUES (?, ?, ?, ?)");
    $ins->execute([$penyewaan_id, $metode, $jumlah, $bukti]);
    return (int) $pdo->lastInsertId();
}

// ---- Daftar pembayaran (admin), boleh difilter status ----
function get_daftar_pembayaran($pdo, $status = null) {
    $sql = "SELECT b.id, b.penyewaan_id, p.kode_sewa, u.nama_lengkap, b.metode, b.jumlah,
                   b.bukti_bayar, b.status, b.catatan_admin, b.created_at, b.dikonfirmasi_at
            FROM pembayaran b
            JOIN penyewaan p ON p.id = b.penyewaan_id
            JOIN users u ON u.id = p.user_id";
    $params = [];
    if ($status) {
        $sql .= " WHERE b.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY b.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ---- Admin menyetujui / menolak pembayaran ----
// Disetujui -> status pesanan otomatis menjadi "dipesan"
function proses_konfirmasi_pembayaran($pdo, $pembayaran_id, $setuju, $catatan = null) {
    // Transaksi: dua perubahan (pembayaran + status pesanan) harus berhasil bersamaan atau dibatalkan semua
    $pdo->beginTransaction();
    try {
        // FOR UPDATE mengunci baris agar tidak diproses dua admin sekaligus
        $stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ? FOR UPDATE");
        $stmt->execute([$pembayaran_id]);
        $b = $stmt->fetch();
        if (!$b || $b['status'] !== 'menunggu_konfirmasi') {
            throw new ValidasiException('Pembayaran tidak ditemukan atau sudah diproses.');
        }

        // Tombol Setujui -> 'dikonfirmasi', Tolak -> 'ditolak'
        $status_baru = $setuju ? 'dikonfirmasi' : 'ditolak';
        $upd = $pdo->prepare(
            "UPDATE pembayaran SET status = ?, catatan_admin = ?, dikonfirmasi_at = NOW() WHERE id = ?"
        );
        $upd->execute([$status_baru, $catatan ?: null, $pembayaran_id]);

        // Kalau disetujui, pesanan otomatis menjadi 'dipesan' (stok terkunci untuk pelanggan)
        if ($setuju) {
            $p = $pdo->prepare("UPDATE penyewaan SET status = 'dipesan'
                                WHERE id = ? AND status = 'menunggu_pembayaran'");
            $p->execute([$b['penyewaan_id']]);
        }
        // Semua langkah berhasil: simpan perubahan secara permanen
        $pdo->commit();
    } catch (Throwable $e) {
        // Ada yang gagal: batalkan semua perubahan lalu lempar ulang error-nya
        $pdo->rollBack();
        throw $e;
    }
}
