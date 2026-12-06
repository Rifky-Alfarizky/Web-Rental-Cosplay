<?php
// ============================================================
// ADMIN - KELOLA KATEGORI
// Menambah, mengubah nama/deskripsi/warna, dan menghapus kategori.
// Warna kategori dipakai sebagai warna tema di halaman depan.
// ============================================================
require_once '_boot.php';

// Dijalankan saat tombol Simpan / Hapus / Tambah ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Periksa token keamanan form
        cek_csrf();
        $aksi = $_POST['aksi'] ?? '';
        $id   = (int) ($_POST['id'] ?? 0);

        // Tambah kategori baru
        if ($aksi === 'tambah') {
            tambah_kategori($pdo, $_POST);
            set_flash('Kategori ditambahkan.');
        // Simpan perubahan nama, deskripsi, dan warna
        } elseif ($aksi === 'ubah') {
            ubah_kategori($pdo, $id, $_POST);
            set_flash('Kategori diperbarui.');
        // Hapus kategori
        } elseif ($aksi === 'hapus') {
            hapus_kategori($pdo, $id);      // ditolak kalau masih ada kostum di kategori ini
            set_flash('Kategori dihapus.');
        }
    } catch (ValidasiException $e) {
        set_flash($e->getMessage(), 'error');
    }
    alihkan('kategori.php');
}

// Ambil semua kategori untuk ditampilkan
$daftar = get_semua_kategori($pdo);

$halaman_admin = 'kategori';
$judul_halaman = 'Kelola Kategori';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <h1>Kelola Kategori</h1>
    <p class="info">Halaman depan menampilkan kategori sesuai urutan di bawah ini, masing-masing maksimal <?= (int) KOSTUM_PER_KATEGORI ?> kostum.</p>

    <!-- Satu form per kategori -->
    <?php foreach ($daftar as $kt): ?>
        <form method="post" class="panel baris-kategori">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $kt['id'] ?>">

            <input type="text" name="nama_kategori" required maxlength="50" value="<?= e($kt['nama_kategori']) ?>">
            <input type="text" name="deskripsi" maxlength="255" placeholder="Deskripsi singkat" value="<?= e($kt['deskripsi']) ?>">
            <!-- type="color" menampilkan pemilih warna bawaan browser -->
            <input type="color" name="warna" value="<?= e($kt['warna']) ?>" title="Warna tema">
            <span class="info"><?= (int) $kt['jumlah_kostum'] ?> kostum</span>

            <button type="submit" name="aksi" value="ubah" class="btn btn-kecil">Simpan</button>
            <button type="submit" name="aksi" value="hapus" class="btn btn-kecil btn-bahaya"
                    data-konfirmasi="Hapus kategori '<?= e($kt['nama_kategori']) ?>'?">Hapus</button>
        </form>
    <?php endforeach; ?>

    <!-- Form tambah kategori baru -->
    <form method="post" class="panel baris-kategori">
        <?= csrf_field() ?>
        <input type="text" name="nama_kategori" required maxlength="50" placeholder="Nama kategori baru">
        <input type="text" name="deskripsi" maxlength="255" placeholder="Deskripsi singkat">
        <input type="color" name="warna" value="#7c3aed" title="Warna tema">
        <button type="submit" name="aksi" value="tambah" class="btn btn-kecil">+ Tambah</button>
    </form>
</main>

<?php include '../includes/footer.php'; ?>
