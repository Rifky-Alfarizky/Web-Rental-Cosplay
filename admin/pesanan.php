<?php
// ============================================================
// ADMIN - KELOLA PESANAN
// Alur status pesanan:
//   menunggu_pembayaran -> (pembayaran disetujui) dipesan
//   dipesan -> [Serahkan] -> disewa -> [Kembalikan] -> dikembalikan
//   Pesanan bisa [Batalkan] selama belum disewa.
// Aturan dan perhitungan denda ada di backend/penyewaan.php.
// ============================================================
require_once '_boot.php';

// ---------- PROSES AKSI ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Periksa token keamanan form
        cek_csrf();
        $id   = (int) ($_POST['id'] ?? 0);
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'serahkan') {
            serahkan_kostum($pdo, $id);                 // dipesan -> disewa
            set_flash('Kostum diserahkan ke pelanggan. Status: sedang disewa.');

        } elseif ($aksi === 'kembali') {
            // Kostum dikembalikan: backend menghitung denda kalau terlambat
            $h = kembalikan_kostum($pdo, $id, $_POST['tgl_aktual'] ?? null);
            $pesan = 'Kostum dikembalikan.';
            if ($h['hari_telat'] > 0) {
                $pesan .= ' Telat ' . $h['hari_telat'] . ' hari, denda ' . format_rupiah($h['denda']) . '.';
            }
            $pesan .= ' Deposit yang dikembalikan: ' . format_rupiah($h['deposit_dikembalikan']) . '.';
            if ($h['kekurangan_denda'] > 0) {
                $pesan .= ' Kekurangan denda yang ditagih: ' . format_rupiah($h['kekurangan_denda']) . '.';
            }
            set_flash($pesan);

        } elseif ($aksi === 'batal') {
            batalkan_penyewaan($pdo, $id, $_SESSION['user_id'], true);   // true = bertindak sebagai admin
            set_flash('Pesanan dibatalkan.');
        }
    } catch (ValidasiException $e) {
        set_flash($e->getMessage(), 'error');
    }
    alihkan('pesanan.php' . (!empty($_POST['status']) ? '?status=' . urlencode($_POST['status']) : ''));
}

// ---------- AMBIL DATA ----------
// Filter status dari alamat (?status=disewa). Kosong = semua pesanan
$status_filter = $_GET['status'] ?? '';
// Ambil daftar pesanan dari backend/penyewaan.php
$daftar = get_semua_penyewaan($pdo, $status_filter ?: null);

$halaman_admin = 'pesanan';
$judul_halaman = 'Kelola Pesanan';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <h1>Kelola Pesanan</h1>

    <!-- Filter status: memilih langsung memuat ulang halaman (onchange) -->
    <form method="get" class="form-inline">
        <select name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['menunggu_pembayaran', 'dipesan', 'disewa', 'dikembalikan', 'dibatalkan'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= e(label_status($st)) ?></option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit" class="btn btn-kecil">Terapkan</button></noscript>
    </form>

    <?php if (!$daftar): ?><p class="info">Tidak ada pesanan.</p><?php endif; ?>

    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr><th>Kode</th><th>Pemesan</th><th>Tanggal</th><th>Total</th><th>Denda</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $p): ?>
                <tr>
                    <td><a href="../pesanan.php?id=<?= (int) $p['id'] ?>"><?= e($p['kode_sewa']) ?></a></td>
                    <td><?= e($p['nama_lengkap']) ?></td>
                    <td><?= e(format_tanggal($p['tgl_sewa'])) ?> - <?= e(format_tanggal($p['tgl_kembali'])) ?></td>
                    <td><?= e(format_rupiah($p['total_sewa'] + $p['total_deposit'])) ?></td>
                    <td><?= $p['denda'] > 0 ? e(format_rupiah($p['denda'])) : '-' ?></td>
                    <td><span class="status st-<?= e($p['status']) ?>"><?= e(label_status($p['status'])) ?></span></td>
                    <td class="kolom-aksi">
                        <!-- Tombol yang muncul tergantung status pesanan -->
                        <?php if ($p['status'] === 'dipesan'): ?>
                            <form method="post" class="inline" data-konfirmasi="Serahkan kostum ke pelanggan?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                                <input type="hidden" name="aksi" value="serahkan">
                                <button type="submit" class="btn btn-kecil">Serahkan</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($p['status'] === 'disewa'): ?>
                            <!-- Tanggal kembali yang sebenarnya (bawaan: hari ini) -->
                            <form method="post" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                                <input type="hidden" name="aksi" value="kembali">
                                <input type="date" name="tgl_aktual" value="<?= date('Y-m-d') ?>" class="input-kecil">
                                <button type="submit" class="btn btn-kecil">Kembalikan</button>
                            </form>
                        <?php endif; ?>

                        <?php if (in_array($p['status'], ['menunggu_pembayaran', 'dipesan'], true)): ?>
                            <form method="post" class="inline" data-konfirmasi="Batalkan pesanan ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($status_filter) ?>">
                                <input type="hidden" name="aksi" value="batal">
                                <button type="submit" class="btn btn-kecil btn-bahaya">Batalkan</button>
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
