<?php
// ============================================================
// HALAMAN DETAIL SATU PESANAN
// Alamat: pesanan.php?id=NOMOR_PESANAN
// Di sini pelanggan bisa:
//   - melihat rincian biaya dan status pesanan
//   - mengirim bukti pembayaran
//   - membatalkan pesanan (selama belum dibayar)
//   - memberi ulasan (setelah kostum dikembalikan)
// Admin juga boleh melihat halaman ini (hanya melihat, tanpa tombol aksi).
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/penyewaan.php';
require_once 'backend/pembayaran.php';
require_once 'backend/ulasan.php';

wajib_login_web();

// Nomor pesanan dari alamat (pesanan.php?id=3)
$id = (int) ($_GET['id'] ?? 0);
// Ambil pesanan lengkap dari backend (null kalau tidak ada)
$p  = get_detail_penyewaan($pdo, $id);      // null kalau pesanan tidak ada

// Hanya pemilik pesanan (atau admin) yang boleh melihat
// true kalau pesanan ini milik user yang sedang login
$milik = $p && (int) $p['user_id'] === (int) $_SESSION['user_id'];
// Orang lain tidak boleh melihat pesanan yang bukan miliknya
if (!$p || (!$milik && !adalah_admin())) {
    http_response_code(404);
    $judul_halaman = "Pesanan tidak ditemukan";
    // Bagian atas halaman (navbar)
    include 'includes/header.php';
    echo '<main class="container kosong"><h1>Pesanan tidak ditemukan</h1>'
       . '<a href="pesanan-saya.php" class="btn">Kembali ke pesanan saya</a></main>';
    include 'includes/footer.php';
    exit;
}

// ---------- PROSES FORM (kirim bukti bayar / batalkan / ulasan) ----------
// Pesan kesalahan untuk ditampilkan di atas halaman
$error = '';
// Dijalankan saat salah satu tombol form ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Periksa token keamanan form
        cek_csrf();
        // Hanya pemilik pesanan yang boleh membayar / membatalkan / mengulas
        if (!$milik) {
            throw new ValidasiException('Aksi ini hanya untuk pemilik pesanan.');
        }
        $aksi = $_POST['aksi'] ?? '';    // setiap form punya kolom tersembunyi "aksi" sebagai penanda

        // FORM batalkan pesanan
        if ($aksi === 'batal') {
            batalkan_penyewaan($pdo, $id, $_SESSION['user_id']);
            set_flash('Pesanan dibatalkan.');
            alihkan('pesanan.php?id=' . $id);

        // FORM kirim bukti pembayaran ($_FILES berisi foto yang diupload)
        } elseif ($aksi === 'bayar') {
            // Jumlah tidak dikirim: backend otomatis memakai total yang harus dibayar
            kirim_pembayaran($pdo, $id, $_SESSION['user_id'],
                ['metode' => $_POST['metode'] ?? ''], $_FILES['bukti_bayar'] ?? null);
            set_flash('Bukti pembayaran terkirim. Mohon tunggu konfirmasi admin.');
            alihkan('pesanan.php?id=' . $id);

        // FORM beri ulasan
        } elseif ($aksi === 'ulasan') {
            tambah_ulasan($pdo, $_SESSION['user_id'], [
                'kostum_id' => $_POST['kostum_id'] ?? 0,
                'rating'    => $_POST['rating'] ?? 0,
                'komentar'  => $_POST['komentar'] ?? '',
            ]);
            set_flash('Terima kasih, ulasanmu tersimpan.');
            alihkan('pesanan.php?id=' . $id);
        }
    } catch (ValidasiException $e) {
        $error = $e->getMessage();
    }
}

// Apakah ada pembayaran yang masih menunggu dicek admin?
// Cek apakah ada pembayaran yang masih menunggu dicek admin
$menunggu_cek = false;
foreach ($p['pembayaran'] as $b) {
    if ($b['status'] === 'menunggu_konfirmasi') {
        $menunggu_cek = true;
    }
}

$judul_halaman = "Pesanan " . $p['kode_sewa'];
include 'includes/header.php';
?>

<main class="container halaman-daftar">
    <p class="breadcrumb">
        <a href="pesanan-saya.php">Pesanan Saya</a> › <span><?= e($p['kode_sewa']) ?></span>
    </p>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <!-- ===== Ringkasan pesanan ===== -->
    <section class="panel">
        <div class="kartu-pesanan-atas">
            <h1><?= e($p['kode_sewa']) ?></h1>
            <span class="status st-<?= e($p['status']) ?>"><?= e(label_status($p['status'])) ?></span>
        </div>
        <?php if (!$milik): ?>
            <p class="info">Dilihat sebagai admin. Pemesan: <strong><?= e($p['nama_lengkap']) ?></strong> (<?= e($p['no_hp'] ?: '-') ?>)</p>
        <?php endif; ?>

        <table class="tabel-spek">
            <tr><th>Tanggal sewa</th><td><?= e(format_tanggal($p['tgl_sewa'])) ?></td></tr>
            <tr><th>Tanggal kembali</th><td><?= e(format_tanggal($p['tgl_kembali'])) ?> (<?= (int) $p['durasi_hari'] ?> hari)</td></tr>
            <?php if ($p['tgl_kembali_aktual']): ?>
                <tr><th>Dikembalikan</th><td><?= e(format_tanggal($p['tgl_kembali_aktual'])) ?></td></tr>
            <?php endif; ?>
            <?php if ($p['catatan']): ?>
                <tr><th>Catatan</th><td><?= e($p['catatan']) ?></td></tr>
            <?php endif; ?>
        </table>
    </section>

    <!-- ===== Daftar kostum & rincian biaya ===== -->
    <section class="panel">
        <h2>Kostum yang disewa</h2>
        <div class="tabel-bungkus">
            <table class="tabel">
                <thead><tr><th>Kostum</th><th>Ukuran</th><th>Jumlah</th><th>Harga/hari</th><th>Subtotal sewa</th><th>Deposit</th></tr></thead>
                <tbody>
                <?php foreach ($p['items'] as $it): ?>
                    <tr>
                        <td><a href="detail.php?id=<?= (int) $it['kostum_id'] ?>"><?= e($it['nama_kostum']) ?></a></td>
                        <td><?= e($it['ukuran']) ?></td>
                        <td><?= (int) $it['jumlah'] ?></td>
                        <td><?= e(format_rupiah($it['harga_satuan'])) ?></td>
                        <td><?= e(format_rupiah($it['subtotal'])) ?></td>
                        <!-- Deposit = deposit per hari x jumlah x lama sewa -->
                        <td><?= e(format_rupiah($it['deposit_subtotal'])) ?>
                            <span class="info">(<?= e(format_rupiah($it['deposit_per_hari'])) ?> x <?= (int) $it['jumlah'] ?> x <?= (int) $p['durasi_hari'] ?> hari)</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <table class="tabel-spek total">
            <tr><th>Total sewa</th><td><?= e(format_rupiah($p['total_sewa'])) ?></td></tr>
            <tr><th>Deposit (<?= (int) $p['durasi_hari'] ?> hari)</th><td><?= e(format_rupiah($p['total_deposit'])) ?></td></tr>
            <tr><th>Total bayar</th><td><strong><?= e(format_rupiah($p['total_bayar'])) ?></strong></td></tr>
            <?php if ($p['denda'] > 0): ?>
                <tr><th>Denda telat</th><td><?= e(format_rupiah($p['denda'])) ?> (dipotong dari deposit)</td></tr>
            <?php endif; ?>
        </table>
        <p class="info">Deposit dikembalikan saat kostum kembali dalam kondisi baik, setelah dipotong denda (jika ada).</p>
    </section>

    <!-- ===== Pembayaran ===== -->
    <section class="panel">
        <h2>Pembayaran</h2>

        <?php if (count($p['pembayaran']) > 0): ?>
            <div class="tabel-bungkus">
                <table class="tabel">
                    <thead><tr><th>Tanggal</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Catatan admin</th></tr></thead>
                    <tbody>
                    <?php foreach ($p['pembayaran'] as $b): ?>
                        <tr>
                            <td><?= e(format_tanggal($b['created_at'])) ?></td>
                            <td><?= e(str_replace('_', ' ', $b['metode'])) ?></td>
                            <td><?= e(format_rupiah($b['jumlah'])) ?></td>
                            <td><span class="status st-<?= e($b['status']) ?>"><?= e(label_status($b['status'])) ?></span></td>
                            <td><?= e($b['catatan_admin'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="info">Belum ada pembayaran.</p>
        <?php endif; ?>

        <!-- Form bukti bayar: hanya untuk pemilik, saat status "menunggu pembayaran" -->
        <?php if ($milik && $p['status'] === 'menunggu_pembayaran'): ?>
            <?php if ($menunggu_cek): ?>
                <p class="pesan-sewa">Bukti pembayaranmu sudah terkirim dan sedang dicek admin.</p>
            <?php else: ?>
                <div class="petunjuk-bayar"><?= nl2br(e(INFO_PEMBAYARAN)) ?></div>

                <!-- enctype multipart/form-data WAJIB agar file bisa dikirim -->
                <form method="post" enctype="multipart/form-data" class="form-umum">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="bayar">

                    <label for="metode">Metode pembayaran</label>
                    <select id="metode" name="metode" required>
                        <option value="transfer_bank">Transfer bank</option>
                        <option value="qris">QRIS</option>
                        <option value="tunai">Tunai di toko (tanpa bukti)</option>
                    </select>

                    <label for="bukti">Foto bukti pembayaran (JPG/PNG/WEBP, maks 2 MB)</label>
                    <input type="file" id="bukti" name="bukti_bayar" accept="image/*">

                    <button type="submit" class="btn">Kirim Bukti Pembayaran</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Tombol batal: hanya pemilik, selama belum dibayar -->
        <?php if ($milik && $p['status'] === 'menunggu_pembayaran'): ?>
            <form method="post" class="form-batal" data-konfirmasi="Yakin ingin membatalkan pesanan ini?">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="batal">
                <button type="submit" class="btn btn-bahaya">Batalkan Pesanan</button>
            </form>
        <?php endif; ?>
    </section>

    <!-- ===== Ulasan: hanya setelah kostum dikembalikan ===== -->
    <?php if ($milik && $p['status'] === 'dikembalikan'): ?>
        <section class="panel">
            <h2>Beri Ulasan</h2>
            <?php foreach ($p['items'] as $it): ?>
                <form method="post" class="form-umum ulasan-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="ulasan">
                    <input type="hidden" name="kostum_id" value="<?= (int) $it['kostum_id'] ?>">

                    <strong><?= e($it['nama_kostum']) ?></strong>
                    <div class="baris-form">
                        <div>
                            <label>Rating</label>
                            <select name="rating" required>
                                <option value="5">★★★★★ (5)</option>
                                <option value="4">★★★★ (4)</option>
                                <option value="3">★★★ (3)</option>
                                <option value="2">★★ (2)</option>
                                <option value="1">★ (1)</option>
                            </select>
                        </div>
                        <div>
                            <label>Komentar</label>
                            <input type="text" name="komentar" maxlength="500" placeholder="Ceritakan pengalamanmu">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-kecil">Kirim Ulasan</button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

<?php include 'includes/footer.php'; ?>
