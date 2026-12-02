<?php
// ============================================================
// ADMIN - KONFIRMASI PEMBAYARAN
// Pelanggan mengirim bukti bayar -> admin memeriksa di sini.
// Kalau DISETUJUI, status pesanan otomatis berubah menjadi "dipesan"
// (logika di proses_konfirmasi_pembayaran, backend/pembayaran.php).
// ============================================================
require_once '_boot.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Periksa token keamanan form
        cek_csrf();
        $id     = (int) ($_POST['id'] ?? 0);
        $setuju = ($_POST['aksi'] ?? '') === 'setuju';   // tombol "Setujui" -> true, "Tolak" -> false

        proses_konfirmasi_pembayaran($pdo, $id, $setuju, trim($_POST['catatan'] ?? ''));
        set_flash($setuju ? 'Pembayaran disetujui. Pesanan berstatus "dipesan".' : 'Pembayaran ditolak.');
    } catch (ValidasiException $e) {
        set_flash($e->getMessage(), 'error');
    }
    alihkan('pembayaran.php' . (!empty($_POST['status']) ? '?status=' . urlencode($_POST['status']) : ''));
}

// Filter status dari alamat (?status=menunggu_konfirmasi)
$status_filter = $_GET['status'] ?? '';
// Ambil daftar pembayaran dari backend/pembayaran.php
$daftar = get_daftar_pembayaran($pdo, $status_filter ?: null);

$halaman_admin = 'pembayaran';
$judul_halaman = 'Konfirmasi Pembayaran';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <h1>Pembayaran</h1>

    <form method="get" class="form-inline">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['menunggu_konfirmasi', 'dikonfirmasi', 'ditolak'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= e(label_status($st)) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-kecil">Terapkan</button></noscript>
    </form>

    <?php if (!$daftar): ?><p class="info">Tidak ada data pembayaran.</p><?php endif; ?>

    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr><th>Tanggal</th><th>Pesanan</th><th>Pemesan</th><th>Metode</th><th>Jumlah</th><th>Bukti</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $b): ?>
                <tr>
                    <td><?= e(format_tanggal($b['created_at'])) ?></td>
                    <td><a href="../pesanan.php?id=<?= (int) $b['penyewaan_id'] ?>"><?= e($b['kode_sewa']) ?></a></td>
                    <td><?= e($b['nama_lengkap']) ?></td>
                    <td><?= e(str_replace('_', ' ', $b['metode'])) ?></td>
                    <td><?= e(format_rupiah($b['jumlah'])) ?></td>
                    <td>
                        <?php if ($b['bukti_bayar']): ?>
                            <!-- Bukti bayar tersimpan di folder uploads/bukti/ -->
                            <a href="../uploads/bukti/<?= e($b['bukti_bayar']) ?>" target="_blank">
                                <img class="thumb-kecil" src="../uploads/bukti/<?= e($b['bukti_bayar']) ?>" alt="Bukti">
                            </a>
                        <?php else: ?>-<?php endif; ?>
                    </td>
                    <td>
                        <span class="status st-<?= e($b['status']) ?>"><?= e(label_status($b['status'])) ?></span>
                        <?php if ($b['catatan_admin']): ?><br><span class="info"><?= e($b['catatan_admin']) ?></span><?php endif; ?>
                    </td>
                    <td class="kolom-aksi">
                        <?php if ($b['status'] === 'menunggu_konfirmasi'): ?>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                                <input type="text" name="catatan" class="input-kecil" placeholder="Catatan (opsional)" maxlength="200">
                                <!-- Dua tombol dengan nama sama: nilai tombol yang ditekan terkirim sebagai "aksi" -->
                                <button type="submit" name="aksi" value="setuju" class="btn btn-kecil">Setujui</button>
                                <button type="submit" name="aksi" value="tolak" class="btn btn-kecil btn-bahaya">Tolak</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
