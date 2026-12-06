<?php
// ============================================================
// HALAMAN "PESANAN SAYA" (riwayat sewa milik user yang login)
// Data diambil dari get_penyewaan_user() di backend/penyewaan.php
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/penyewaan.php';

wajib_login_web();   // hanya untuk user yang sudah login

// Semua pesanan milik user ini (terbaru di atas), lengkap dengan daftar kostumnya
$daftar = get_penyewaan_user($pdo, $_SESSION['user_id']);

$judul_halaman = "Pesanan Saya";
include 'includes/header.php';
?>

<main class="container halaman-daftar">
    <h1>Pesanan Saya</h1>

    <?php if (count($daftar) === 0): ?>
        <div class="panel kosong-kecil">
            <p>Kamu belum pernah memesan kostum.</p>
            <a href="index.php#katalog" class="btn">Lihat Katalog</a>
        </div>
    <?php endif; ?>

    <!-- Satu kotak per pesanan -->
    <?php foreach ($daftar as $p): ?>
        <a class="panel kartu-pesanan" href="pesanan.php?id=<?= (int) $p['id'] ?>">
            <div class="kartu-pesanan-atas">
                <strong><?= e($p['kode_sewa']) ?></strong>
                <!-- class "st-..." memberi warna sesuai status (lihat style.css) -->
                <span class="status st-<?= e($p['status']) ?>"><?= e(label_status($p['status'])) ?></span>
            </div>

            <!-- Daftar nama kostum dalam pesanan ini -->
            <p class="info">
                <?php
                // Susun teks daftar kostum, contoh: 'Ninja Shadow (M) x1, Witch Magician (S) x1'
                $nama = [];
                foreach ($p['items'] as $it) {
                    $nama[] = $it['nama_kostum'] . ' (' . $it['ukuran'] . ') x' . $it['jumlah'];
                }
                // implode() menggabungkan daftar menjadi satu teks dengan pemisah koma
                echo e(implode(', ', $nama));
                ?>
            </p>

            <p class="info">
                <?= e(format_tanggal($p['tgl_sewa'])) ?> - <?= e(format_tanggal($p['tgl_kembali'])) ?>
                (<?= (int) $p['durasi_hari'] ?> hari)
            </p>
            <p class="harga">Total bayar: <?= e(format_rupiah($p['total_bayar'])) ?></p>
        </a>
    <?php endforeach; ?>
</main>

<?php include 'includes/footer.php'; ?>
