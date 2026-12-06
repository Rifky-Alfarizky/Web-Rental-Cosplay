<?php
// ============================================================
// ADMIN - DASHBOARD
// Ringkasan angka penting. Datanya dihitung oleh get_statistik()
// di backend/dashboard.php.
// ============================================================
require_once '_boot.php';

// Ambil semua angka ringkasan dari backend (satu array berisi banyak data)
$s = get_statistik($pdo);

$halaman_admin = 'index';
$judul_halaman = 'Dashboard Admin';
// Bagian atas halaman (navbar). '../' karena file ini ada di dalam folder admin/
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <h1>Dashboard</h1>

    <!-- Kotak angka ringkasan -->
    <div class="grid-stat">
        <div class="kartu-stat"><span><?= (int) $s['total_kostum'] ?></span>Kostum aktif</div>
        <div class="kartu-stat"><span><?= (int) $s['total_pelanggan'] ?></span>Pelanggan</div>
        <div class="kartu-stat"><span><?= (int) $s['total_penyewaan'] ?></span>Total pesanan</div>
        <a class="kartu-stat sorot" href="pembayaran.php?status=menunggu_konfirmasi">
            <span><?= (int) $s['pembayaran_menunggu'] ?></span>Pembayaran perlu dicek
        </a>
        <div class="kartu-stat"><span class="kecil"><?= e(format_rupiah($s['pendapatan_sewa'])) ?></span>Pendapatan sewa</div>
        <div class="kartu-stat"><span class="kecil"><?= e(format_rupiah($s['pendapatan_denda'])) ?></span>Pendapatan denda</div>
    </div>

    <!-- Pesanan per status -->
    <section class="panel">
        <h2>Pesanan per Status</h2>
        <div class="baris-status">
            <?php foreach ($s['penyewaan_per_status'] as $status => $jumlah): ?>
                <a href="pesanan.php?status=<?= e($status) ?>" class="status st-<?= e($status) ?>">
                    <?= e(label_status($status)) ?>: <?= (int) $jumlah ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Pesanan yang sudah lewat tanggal kembali -->
    <section class="panel">
        <h2>Pesanan Terlambat</h2>
        <?php if (!$s['pesanan_terlambat']): ?>
            <p class="info">Tidak ada pesanan yang terlambat. </p>
        <?php else: ?>
            <ul class="daftar-polos">
                <?php foreach ($s['pesanan_terlambat'] as $t): ?>
                    <li>
                        <a href="../pesanan.php?id=<?= (int) $t['id'] ?>"><?= e($t['kode_sewa']) ?></a>
                        - <?= e($t['nama_lengkap']) ?> (seharusnya kembali <?= e(format_tanggal($t['tgl_kembali'])) ?>)
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <div class="dua-kolom">
        <!-- 5 kostum paling sering disewa -->
        <section class="panel">
            <h2>Kostum Terlaris</h2>
            <?php if (!$s['kostum_terlaris']): ?>
                <p class="info">Belum ada data penyewaan.</p>
            <?php endif; ?>
            <ol>
                <?php foreach ($s['kostum_terlaris'] as $k): ?>
                    <li><?= e($k['nama_kostum']) ?> <span class="info">(<?= (int) $k['total_disewa'] ?>x disewa)</span></li>
                <?php endforeach; ?>
            </ol>
        </section>

        <!-- Stok habis: seluruh kostum, dan ukuran tertentu yang habis -->
        <section class="panel">
            <h2>Stok Habis</h2>
            <?php if (!$s['kostum_stok_habis'] && !$s['ukuran_stok_habis']): ?>
                <p class="info">Semua kostum dan ukuran masih punya stok.</p>
            <?php endif; ?>
            <ul class="daftar-polos">
                <?php foreach ($s['kostum_stok_habis'] as $k): ?>
                    <li><a href="kostum-form.php?id=<?= (int) $k['id'] ?>"><?= e($k['nama_kostum']) ?></a> <span class="info">(semua ukuran)</span></li>
                <?php endforeach; ?>
                <!-- Ukuran yang habis, tetapi kostumnya masih punya ukuran lain -->
                <?php foreach ($s['ukuran_stok_habis'] as $k): ?>
                    <li><a href="kostum-form.php?id=<?= (int) $k['id'] ?>"><?= e($k['nama_kostum']) ?></a> <span class="info">(ukuran <?= e($k['ukuran']) ?>)</span></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
