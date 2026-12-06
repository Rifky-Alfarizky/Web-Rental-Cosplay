<?php
// ============================================================
// ADMIN - TAMBAH / UBAH KOSTUM  (TEMPAT MENGGANTI FOTO KOSTUM)
//   kostum-form.php           -> menambah kostum baru
//   kostum-form.php?id=5      -> mengubah kostum nomor 5
//
// Di halaman ini kamu bisa:
//   1) mengisi/mengubah data kostum (nama, harga, ukuran, stok, dst.)
//   2) mengganti FOTO UTAMA (yang tampil di halaman depan)
//   3) menambah, menghapus, dan memberi keterangan FOTO DETAIL (galeri di halaman detail)
// ============================================================
require_once '_boot.php';

$id     = (int) ($_GET['id'] ?? 0);                         // 0 = mode tambah baru
$kostum = $id > 0 ? get_detail_kostum($pdo, $id) : null;    // data kostum yang sedang diedit

if ($id > 0 && !$kostum) {
    set_flash('Kostum tidak ditemukan.', 'error');
    alihkan('kostum.php');
}
// Daftar kategori untuk pilihan dropdown
$kategori = get_semua_kategori($pdo);
$error = '';

// ---------- PROSES FORM ----------
// Satu halaman punya beberapa form; kolom tersembunyi "aksi" menandai form yang mana
// Dijalankan saat salah satu tombol form ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Periksa token keamanan form
        cek_csrf();
        // Penanda form: simpan / tambah_foto / ket_foto / hapus_foto
        $aksi = $_POST['aksi'] ?? 'simpan';

        // FORM 1: data kostum + foto utama
        if ($aksi === 'simpan') {
            // Stok per ukuran dikirim form sebagai array: $_POST['stok_ukuran'] = ['S' => '1', 'M' => '2', ...]
            // Kolom yang dikosongkan berarti ukuran itu tidak dijual (diproses oleh siapkan_stok_ukuran di backend/kostum.php)

            if ($id > 0) {
                // $_FILES berisi file yang diupload. Foto utama baru otomatis menggantikan yang lama
                ubah_kostum($pdo, $id, $_POST, $_FILES['gambar'] ?? null);
                set_flash('Perubahan kostum disimpan.');
                alihkan('kostum-form.php?id=' . $id);
            } else {
                // Kostum baru disimpan; $baru = nomor kostum yang baru dibuat
                $baru = tambah_kostum($pdo, $_POST, $_FILES['gambar'] ?? null);
                set_flash('Kostum ditambahkan. Sekarang kamu bisa menambah foto detail.');
                alihkan('kostum-form.php?id=' . $baru);
            }

        // FORM 2: upload foto detail baru
        } elseif ($id > 0 && $aksi === 'tambah_foto') {
            tambah_foto_kostum($pdo, $id, $_FILES['foto'] ?? null, $_POST['keterangan'] ?? null);
            set_flash('Foto detail ditambahkan.');
            alihkan('kostum-form.php?id=' . $id);

        // FORM 3: ubah keterangan foto
        } elseif ($id > 0 && $aksi === 'ket_foto') {
            ubah_keterangan_foto($pdo, (int) ($_POST['foto_id'] ?? 0), $_POST['keterangan'] ?? '');
            set_flash('Keterangan foto disimpan.');
            alihkan('kostum-form.php?id=' . $id);

        // FORM 4: hapus foto detail
        } elseif ($id > 0 && $aksi === 'hapus_foto') {
            hapus_foto_kostum($pdo, (int) ($_POST['foto_id'] ?? 0));
            set_flash('Foto dihapus.');
            alihkan('kostum-form.php?id=' . $id);
        }
    } catch (ValidasiException $e) {
        // Tampilkan alasan gagal di atas form
        $error = $e->getMessage();
        if ($id > 0) {
            $kostum = get_detail_kostum($pdo, $id);   // muat ulang data terbaru
        }
    }
}

// Fungsi kecil: nilai untuk mengisi kolom form.
// Urutan: isi yang baru dikirim (kalau ada error) -> data dari database -> nilai bawaan
function nilai($nama, $bawaan = '') {
    global $kostum;
    return $_POST[$nama] ?? ($kostum[$nama] ?? $bawaan);
}

// Isi awal kolom stok per ukuran: dari form yang baru dikirim (kalau ada error), atau dari database
// Bentuknya array ukuran => stok, contoh ['S' => 1, 'M' => 2]
$stok_isi = [];
if (isset($_POST['stok_ukuran']) && is_array($_POST['stok_ukuran'])) {
    $stok_isi = $_POST['stok_ukuran'];
} elseif ($kostum) {
    foreach ($kostum['stok_ukuran'] as $u) {
        $stok_isi[$u['ukuran']] = $u['stok'];
    }
}

$halaman_admin = 'kostum';
$judul_halaman = $id > 0 ? 'Edit Kostum' : 'Tambah Kostum';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <p class="breadcrumb"><a href="kostum.php">Kelola Kostum</a> › <span><?= e($judul_halaman) ?></span></p>
    <h1><?= e($judul_halaman) ?><?= $kostum ? ': ' . e($kostum['nama_kostum']) : '' ?></h1>

    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <!-- ===================== FORM DATA KOSTUM + FOTO UTAMA ===================== -->
    <!-- enctype="multipart/form-data" WAJIB agar file foto bisa dikirim -->
    <form method="post" enctype="multipart/form-data" class="panel form-umum">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="simpan">

        <h2>Data Kostum</h2>

        <label for="nama_kostum">Nama kostum</label>
        <input type="text" id="nama_kostum" name="nama_kostum" required value="<?= e(nilai('nama_kostum')) ?>">

        <div class="baris-form">
            <div>
                <label for="kategori_id">Kategori</label>
                <select id="kategori_id" name="kategori_id" required>
                    <?php foreach ($kategori as $kt): ?>
                        <option value="<?= (int) $kt['id'] ?>" <?= (int) nilai('kategori_id') === (int) $kt['id'] ? 'selected' : '' ?>>
                            <?= e($kt['nama_kategori']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="kode_kostum">Kode kostum <?= $id > 0 ? '(tidak bisa diubah)' : '(kosongkan = otomatis)' ?></label>
                <input type="text" id="kode_kostum" name="kode_kostum" maxlength="20"
                       <?= $id > 0 ? 'disabled' : '' ?> value="<?= e(nilai('kode_kostum')) ?>">
            </div>
        </div>

        <!-- STOK PER UKURAN: setiap ukuran punya jumlah stok sendiri -->
        <label>Stok per ukuran</label>
        <p class="info">Isi jumlah unit untuk setiap ukuran yang kamu sewakan, contoh S = 1, M = 2, L = 3, XL = 2.
            Kosongkan kolom kalau ukuran itu tidak ada. Isi 0 kalau ukuran itu ada tetapi sedang habis.</p>
        <div class="grid-stok-ukuran">
            <?php foreach (UKURAN_VALID as $u): ?>
                <div class="kotak-stok">
                    <span><?= e($u) ?></span>
                    <!-- name="stok_ukuran[S]" -> PHP menerimanya sebagai array: $_POST['stok_ukuran']['S'] -->
                    <input type="number" name="stok_ukuran[<?= e($u) ?>]" min="0" placeholder="-"
                           value="<?= e($stok_isi[$u] ?? '') ?>" aria-label="Stok ukuran <?= e($u) ?>">
                </div>
            <?php endforeach; ?>
        </div>

        <div class="baris-form">
            <div>
                <label for="harga_per_hari">Harga sewa per hari (Rp)</label>
                <input type="number" id="harga_per_hari" name="harga_per_hari" min="1" required value="<?= e(nilai('harga_per_hari')) ?>">
            </div>
            <div>
                <label for="deposit_per_hari">Deposit per hari (Rp)</label>
                <input type="number" id="deposit_per_hari" name="deposit_per_hari" min="0" value="<?= e(nilai('deposit_per_hari', 0)) ?>">
            </div>
        </div>
        <p class="info">Deposit mengikuti lama sewa: <strong>deposit per hari x jumlah kostum x lama sewa</strong>.
            Contoh: deposit per hari Rp 25.000, disewa 3 hari = deposit Rp 75.000.</p>

        <label for="bahan">Bahan</label>
        <input type="text" id="bahan" name="bahan" maxlength="1500" value="<?= e(nilai('bahan')) ?>">

        <label for="kelengkapan">Isi paket / kelengkapan</label>
        <input type="text" id="kelengkapan" name="kelengkapan" maxlength="1500"
               placeholder="Contoh: Atasan, celana, topi, sarung tangan" value="<?= e(nilai('kelengkapan')) ?>">

        <label for="asal_karakter">Asal karakter / tema (opsional)</label>
        <input type="text" id="asal_karakter" name="asal_karakter" maxlength="100" value="<?= e(nilai('asal_karakter')) ?>">

        <label for="deskripsi">Deskripsi</label>
        <textarea id="deskripsi" name="deskripsi" rows="4"><?= e(nilai('deskripsi')) ?></textarea>

        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="aktif" <?= nilai('status', 'aktif') === 'aktif' ? 'selected' : '' ?>>Aktif (tampil di website)</option>
            <option value="nonaktif" <?= nilai('status', 'aktif') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif (disembunyikan)</option>
        </select>

        <!-- ----- FOTO UTAMA ----- -->
        <h2>Foto Utama</h2>
        <p class="info">Foto ini tampil di halaman depan dan sebagai foto pertama di halaman detail.
            Disarankan foto potret rasio 4:5 (contoh 800 x 1000 piksel), JPG/PNG/WEBP, maksimal 2 MB.</p>
        <div class="foto-admin-satu">
            <!-- id="previewUtama" diisi script.js saat kamu memilih file baru -->
            <img id="previewUtama" src="<?= e(url_gambar($kostum['gambar'] ?? '', $base)) ?>" alt="Foto utama">
            <input type="file" name="gambar" accept="image/*" data-preview="previewUtama">
        </div>

        <button type="submit" class="btn btn-besar"><?= $id > 0 ? 'Simpan Perubahan' : 'Tambah Kostum' ?></button>
    </form>

    <!-- ===================== FOTO DETAIL (hanya saat mengedit) ===================== -->
    <?php if ($id > 0): ?>
        <section class="panel">
            <h2>Foto Detail (galeri di halaman detail)</h2>
            <p class="info">Contoh: tampak depan, tampak belakang, close-up aksesori, close-up bahan.
                Foto tampil sesuai urutan upload.</p>

            <?php if (!$kostum['foto']): ?><p class="info">Belum ada foto detail.</p><?php endif; ?>

            <div class="grid-foto-admin">
                <?php foreach ($kostum['foto'] as $f): ?>
                    <div class="foto-admin">
                        <img src="<?= e(url_gambar($f['file'], $base)) ?>" alt="<?= e($f['keterangan']) ?>">

                        <!-- Ubah tulisan keterangan -->
                        <form method="post" class="form-umum">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="ket_foto">
                            <input type="hidden" name="foto_id" value="<?= (int) $f['id'] ?>">
                            <input type="text" name="keterangan" maxlength="100" placeholder="Keterangan foto"
                                   value="<?= e($f['keterangan']) ?>">
                            <button type="submit" class="btn btn-kecil">Simpan</button>
                        </form>

                        <!-- Hapus foto -->
                        <form method="post" data-konfirmasi="Hapus foto ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus_foto">
                            <input type="hidden" name="foto_id" value="<?= (int) $f['id'] ?>">
                            <button type="submit" class="btn btn-kecil btn-bahaya">Hapus</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Tambah foto detail baru -->
            <h3>Tambah Foto Detail</h3>
            <form method="post" enctype="multipart/form-data" class="form-umum">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="tambah_foto">

                <label for="foto">Pilih foto</label>
                <input type="file" id="foto" name="foto" accept="image/*" required>

                <label for="keterangan">Keterangan (muncul di bawah foto)</label>
                <input type="text" id="keterangan" name="keterangan" maxlength="100" placeholder="Contoh: Tampak belakang">

                <button type="submit" class="btn">Upload Foto</button>
            </form>
        </section>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?>
