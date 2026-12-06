<?php
// ============================================================
// BACKEND KATEGORI KOSTUM
// ============================================================

// Warna tema kategori harus berformat hex 6 digit, contoh #ec4899.
// Kalau kosong atau salah format, dipakai warna ungu bawaan.
function warna_valid($warna) {
    return preg_match('/^#[0-9A-Fa-f]{6}$/', $warna) ? $warna : '#7c3aed';
}

function get_semua_kategori($pdo) {
    // query() dipakai karena tidak ada nilai dari user. Subquery menghitung jumlah kostum aktif di tiap kategori
    return $pdo->query(
        "SELECT kt.id, kt.nama_kategori, kt.deskripsi, kt.warna,
                (SELECT COUNT(*) FROM kostum k WHERE k.kategori_id = kt.id AND k.status = 'aktif') AS jumlah_kostum
         FROM kategori kt ORDER BY kt.id"
    )->fetchAll();
}

function tambah_kategori($pdo, $d) {
    // Ambil nama kategori dari form
    $nama = trim($d['nama_kategori'] ?? '');
    if ($nama === '') {
        throw new ValidasiException('Nama kategori wajib diisi.');
    }
    // Nama kategori tidak boleh kembar
    $cek = $pdo->prepare("SELECT id FROM kategori WHERE nama_kategori = ?");
    $cek->execute([$nama]);
    if ($cek->fetch()) {
        throw new ValidasiException('Nama kategori sudah ada.');
    }
    $stmt = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi, warna) VALUES (?, ?, ?)");
    $stmt->execute([$nama, trim($d['deskripsi'] ?? '') ?: null, warna_valid($d['warna'] ?? '')]);
    return (int) $pdo->lastInsertId();
}

function ubah_kategori($pdo, $id, $d) {
    $nama = trim($d['nama_kategori'] ?? '');
    if ($nama === '') {
        throw new ValidasiException('Nama kategori wajib diisi.');
    }
    // Cek nama kembar, selain kategori yang sedang diubah ini
    $cek = $pdo->prepare("SELECT id FROM kategori WHERE nama_kategori = ? AND id <> ?");
    $cek->execute([$nama, $id]);
    if ($cek->fetch()) {
        throw new ValidasiException('Nama kategori sudah dipakai kategori lain.');
    }
    $stmt = $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ?, warna = ? WHERE id = ?");
    $stmt->execute([$nama, trim($d['deskripsi'] ?? '') ?: null, warna_valid($d['warna'] ?? ''), $id]);
}

function hapus_kategori($pdo, $id) {
    // Kategori yang masih punya kostum tidak boleh dihapus
    $cek = $pdo->prepare("SELECT COUNT(*) FROM kostum WHERE kategori_id = ?");
    $cek->execute([$id]);
    if ($cek->fetchColumn() > 0) {
        throw new ValidasiException('Kategori masih dipakai kostum, tidak bisa dihapus.');
    }
    $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
    $stmt->execute([$id]);
}
