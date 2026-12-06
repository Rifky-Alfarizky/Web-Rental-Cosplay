<?php
// ============================================================
// ADMIN - DAFTAR KOSTUM
// Melihat semua kostum, mencari, menonaktifkan, dan menghapus.
// Tambah/ubah kostum (termasuk FOTO) ada di kostum-form.php.
// ============================================================
require_once '_boot.php';

// ---------- PROSES AKSI (tombol Hapus / Nonaktifkan / Aktifkan) ----------
// Kode di dalam blok ini hanya jalan saat sebuah tombol (form POST) ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Tolak kiriman form yang tidak membawa token keamanan yang benar
        cek_csrf();
        // Nomor kostum dan jenis aksi dikirim lewat kolom tersembunyi di form
        $id   = (int) ($_POST['id'] ?? 0);
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'hapus') {
            // Kostum yang sudah pernah disewa tidak dihapus, hanya dinonaktifkan (riwayat tetap aman)
            $hasil = hapus_kostum($pdo, $id);
            set_flash("Kostum berhasil $hasil.");

        } elseif ($aksi === 'nonaktif' || $aksi === 'aktif') {
            ubah_kostum($pdo, $id, ['status' => $aksi]);
            set_flash($aksi === 'aktif' ? 'Kostum diaktifkan kembali.' : 'Kostum dinonaktifkan (tidak tampil di website).');
        }
    } catch (ValidasiException $e) {
        set_flash($e->getMessage(), 'error');
    }
    // Setelah proses selesai, muat ulang halaman supaya tabel menampilkan data terbaru
    alihkan('kostum.php');
}

// ---------- AMBIL DATA (dengan pencarian & filter dari alamat) ----------
// Syarat pencarian diambil dari alamat (?cari=...&kategori_id=...)
$filter = [
    'status'      => 'semua',                          // admin melihat semua, termasuk yang nonaktif
    'kategori_id' => (int) ($_GET['kategori_id'] ?? 0),
    'cari'        => trim($_GET['cari'] ?? ''),
];
// Ambil daftar kostum dari backend/kostum.php
$daftar   = get_daftar_kostum($pdo, $filter);
$kategori = get_semua_kategori($pdo);

$halaman_admin = 'kostum';
$judul_halaman = 'Kelola Kostum';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <div class="judul-aksi">
        <h1>Kelola Kostum</h1>
        <a href="kostum-form.php" class="btn">+ Tambah Kostum</a>
    </div>

    <!-- Form pencarian (method get: kata kunci ikut di alamat) -->
    <form method="get" class="form-inline">
        <input type="text" name="cari" placeholder="Cari nama / kode kostum" value="<?= e($filter['cari']) ?>">
        <select name="kategori_id">
            <option value="0">Semua kategori</option>
            <?php foreach ($kategori as $kt): ?>
                <option value="<?= (int) $kt['id'] ?>" <?= $filter['kategori_id'] === (int) $kt['id'] ? 'selected' : '' ?>>
                    <?= e($kt['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-kecil">Cari</button>
    </form>

    <p class="info"><?= count($daftar) ?> kostum ditemukan.</p>

    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr><th>Foto</th><th>Kode</th><th>Nama</th><th>Kategori</th><th>Harga/hari</th><th>Stok per ukuran</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $k): ?>
                <tr>
                    <td><img class="thumb-kecil" src="<?= e(url_gambar($k['gambar'], $base)) ?>" alt=""></td>
                    <td><?= e($k['kode_kostum']) ?></td>
                    <td><?= e($k['nama_kostum']) ?></td>
                    <td><?= e($k['nama_kategori']) ?></td>
                    <td><?= e(format_rupiah($k['harga_per_hari'])) ?></td>
                    <!-- stok tiap ukuran (contoh: S:1 M:2 L:3 XL:2), total, dan sisa yang masih bisa disewa hari ini -->
                    <td>
                        <?= e($k['stok_per_ukuran'] ?: '-') ?><br>
                        <span class="info">total <?= (int) $k['stok'] ?>, sisa hari ini <?= (int) $k['stok_tersedia'] ?></span>
                    </td>
                    <td><span class="status <?= $k['status'] === 'aktif' ? 'ada' : 'habis' ?>"><?= e($k['status']) ?></span></td>
                    <td class="kolom-aksi">
                        <a class="btn btn-kecil" href="kostum-form.php?id=<?= (int) $k['id'] ?>">Edit</a>

                        <!-- Tombol aktif/nonaktif -->
                        <form method="post" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                            <input type="hidden" name="aksi" value="<?= $k['status'] === 'aktif' ? 'nonaktif' : 'aktif' ?>">
                            <button type="submit" class="btn btn-kecil btn-garis">
                                <?= $k['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>

                        <!-- data-konfirmasi: script.js menanyakan "Yakin?" sebelum form dikirim -->
                        <form method="post" class="inline"
                              data-konfirmasi="Hapus kostum '<?= e($k['nama_kostum']) ?>'? Kostum yang sudah pernah disewa hanya akan dinonaktifkan.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <button type="submit" class="btn btn-kecil btn-bahaya">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
