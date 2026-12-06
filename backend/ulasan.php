<?php
// ============================================================
// BACKEND ULASAN: rating 1-5 dan komentar
// Syarat: pelanggan pernah menyewa kostum itu dan sudah mengembalikannya.
// ============================================================

function tambah_ulasan($pdo, $user_id, $d) {
    // Ambil isian ulasan. (int) mengubah teks menjadi angka
    $kostum_id = (int) ($d['kostum_id'] ?? 0);
    $rating    = (int) ($d['rating'] ?? 0);
    $komentar  = trim($d['komentar'] ?? '');

    // Rating harus 1 sampai 5 bintang
    if ($rating < 1 || $rating > 5) {
        throw new ValidasiException('Rating harus antara 1 sampai 5.');
    }
    // Komentar maksimal 500 karakter (sesuai kolom di database)
    if (strlen($komentar) > 500) {
        throw new ValidasiException('Komentar maksimal 500 karakter.');
    }

    // Pernah menyewa dan sudah mengembalikan?
    $cek = $pdo->prepare(
        "SELECT 1 FROM detail_penyewaan d
         JOIN penyewaan p ON p.id = d.penyewaan_id
         WHERE p.user_id = ? AND d.kostum_id = ? AND p.status = 'dikembalikan' LIMIT 1"
    );
    $cek->execute([$user_id, $kostum_id]);
    // fetch() kosong berarti user belum pernah menyewa kostum ini
    if (!$cek->fetch()) {
        throw new ValidasiException('Ulasan hanya bisa diberikan setelah kamu menyewa dan mengembalikan kostum ini.');
    }

    // Kalau sudah pernah mengulas, ulasan lama diperbarui
    $stmt = $pdo->prepare(
        "INSERT INTO ulasan (user_id, kostum_id, rating, komentar) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), komentar = VALUES(komentar)"
    );
    // ?: null artinya komentar kosong disimpan sebagai NULL
    $stmt->execute([$user_id, $kostum_id, $rating, $komentar ?: null]);
}

function get_ulasan_kostum($pdo, $kostum_id) {
    $stmt = $pdo->prepare(
        "SELECT ul.id, us.nama_lengkap, ul.rating, ul.komentar, ul.created_at
         FROM ulasan ul JOIN users us ON us.id = ul.user_id
         WHERE ul.kostum_id = ? ORDER BY ul.created_at DESC"
    );
    // Ambil semua ulasan untuk kostum ini, yang terbaru di atas
    $stmt->execute([$kostum_id]);
    // fetchAll() mengembalikan semua baris hasil query sebagai array
    return $stmt->fetchAll();
}

// Admin boleh menghapus ulasan siapa saja; pelanggan hanya miliknya sendiri
function hapus_ulasan($pdo, $id, $user_id, $admin = false) {
    if ($admin) {
        $stmt = $pdo->prepare("DELETE FROM ulasan WHERE id = ?");
        $stmt->execute([$id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM ulasan WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $user_id]);
    }
    // rowCount() = jumlah baris yang terhapus; 0 berarti ulasan tidak ada / bukan milik user
    if ($stmt->rowCount() === 0) {
        throw new ValidasiException('Ulasan tidak ditemukan.');
    }
}
