<?php
// ============================================================
// HALAMAN DETAIL KOSTUM
// Dibuka dari halaman utama lewat alamat:  detail.php?id=NOMOR_KOSTUM
// Isinya: galeri foto, harga, spesifikasi, FORM SEWA, deskripsi,
//         foto detail, ulasan, dan kostum lain dari kategori yang sama.
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/kategori.php';
require_once 'backend/kostum.php';
require_once 'backend/penyewaan.php';

// 1) Ambil nomor kostum dari alamat (?id=5). (int) memastikan hasilnya angka (aman dari input aneh).
$id = (int) ($_GET['id'] ?? 0);

// 2) Ambil data lengkap kostum dari database (null kalau tidak ada)
$k = $id > 0 ? get_detail_kostum($pdo, $id) : null;

// 3) Kalau kostum tidak ada (atau sudah dinonaktifkan), tampilkan halaman "tidak ditemukan"
if (!$k || ($k['status'] !== 'aktif' && !adalah_admin())) {
    http_response_code(404);
    $judul_halaman = "Kostum tidak ditemukan";
    include 'includes/header.php';
    ?>
    <main class="container kosong">
        <h1>Kostum tidak ditemukan 😢</h1>
        <p>Kostum yang kamu cari tidak ada atau sudah tidak disewakan.</p>
        <a href="index.php#katalog" class="btn">Kembali ke katalog</a>
    </main>
    <?php
    include 'includes/footer.php';
    exit;   // hentikan halaman di sini
}

// 4) PROSES FORM SEWA (dijalankan saat tombol "Pesan Sekarang" ditekan)
$error_sewa = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cek_csrf();
        if (!sudah_login()) {
            alihkan('login.php');
        }

        // buat_penyewaan() (backend/penyewaan.php) memeriksa tanggal, ukuran, dan stok,
        // menghitung harga, lalu menyimpan pesanan ke database.
        $hasil = buat_penyewaan($pdo, $_SESSION['user_id'], [
            'tgl_sewa'    => $_POST['tgl_sewa'] ?? '',
            'tgl_kembali' => $_POST['tgl_kembali'] ?? '',
            'catatan'     => $_POST['catatan'] ?? '',
            'items'       => [[
                'kostum_id' => $k['id'],
                'ukuran'    => $_POST['ukuran'] ?? '',
                'jumlah'    => $_POST['jumlah'] ?? 1,
            ]],
        ]);

        // Berhasil -> pindah ke halaman pesanan untuk melakukan pembayaran
        set_flash('Pesanan berhasil dibuat. Silakan lakukan pembayaran.');
        alihkan('pesanan.php?id=' . $hasil['id']);
    } catch (ValidasiException $e) {
        $error_sewa = $e->getMessage();     // tampilkan alasan gagal di atas form
    }
}

// 5) Susun daftar foto untuk galeri: foto utama dulu, lalu foto-foto detail dari tabel kostum_foto
// Daftar foto galeri dimulai dari foto utama
$galeri = [['file' => $k['gambar'], 'ket' => 'Foto utama']];
// Tambahkan semua foto detail dari tabel kostum_foto
foreach ($k['foto'] as $f) {
    $galeri[] = ['file' => $f['file'], 'ket' => $f['keterangan'] ?: 'Foto detail'];
}

// 6) Data tambahan untuk tampilan
// true kalau masih ada unit yang bisa disewa hari ini
$ada     = $k['stok_tersedia'] > 0;                       // masih ada stok hari ini?
$slug    = buat_slug($k['nama_kategori']);                 // untuk link kembali ke kategori
$serupa  = get_kostum_serupa($pdo, $k['id'], $k['kategori_id'], 4);  // 4 kostum lain, kategori sama
// Stok dipisah per ukuran. Bentuknya: [ ['ukuran'=>'S','stok'=>1,'tersedia'=>1], ['ukuran'=>'M',...], ... ]
//   stok     = jumlah unit yang dimiliki untuk ukuran itu
//   tersedia = sisa yang masih bisa disewa hari ini
$stok_ukuran = $k['stok_ukuran'];
$punya_stok  = array_sum(array_column($stok_ukuran, 'stok')) > 0;   // true kalau minimal ada satu ukuran dengan stok

$judul_halaman = $k['nama_kostum'];
include 'includes/header.php';
?>

<!-- --aksen = warna tema kategori, dipakai CSS untuk memberi warna senada -->
<main class="container halaman-detail" style="--aksen: <?= e($k['warna']) ?>">

    <!-- ===== Jejak halaman (breadcrumb): Beranda > Kategori > Nama kostum ===== -->
    <nav class="breadcrumb">
        <a href="index.php">Beranda</a> ›
        <a href="index.php#<?= e($slug) ?>"><?= e($k['nama_kategori']) ?></a> ›
        <span><?= e($k['nama_kostum']) ?></span>
    </nav>

    <!-- ===== Bagian atas: galeri (kiri) dan informasi (kanan) ===== -->
    <section class="detail-atas">

        <!-- ---------- GALERI FOTO ---------- -->
        <div class="galeri">
            <!-- Foto besar. data-lightbox = kalau diklik, foto dibuka layar penuh (script.js) -->
            <img id="fotoUtama" class="foto-utama" data-lightbox
                 src="<?= e(url_gambar($galeri[0]['file'])) ?>"
                 alt="<?= e($k['nama_kostum']) ?>">
            <p class="ket-foto" id="ketFoto"><?= e($galeri[0]['ket']) ?></p>

            <!-- Deretan foto kecil. Kalau diklik, foto besar di atas berganti (script.js) -->
            <div class="thumb-list">
                <?php foreach ($galeri as $i => $foto): ?>
                    <button type="button"
                            class="thumb <?= $i === 0 ? 'aktif' : '' ?>"
                            data-foto="<?= e(url_gambar($foto['file'])) ?>"
                            data-ket="<?= e($foto['ket']) ?>"
                            aria-label="<?= e($foto['ket']) ?>">
                        <img src="<?= e(url_gambar($foto['file'])) ?>" alt="<?= e($foto['ket']) ?>">
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ---------- INFORMASI KOSTUM ---------- -->
        <div class="info-detail">
            <span class="label"><?= e($k['nama_kategori']) ?></span>
            <h1><?= e($k['nama_kostum']) ?></h1>

            <!-- Rating bintang (hanya tampil kalau sudah ada ulasan) -->
            <?php if ($k['jumlah_ulasan'] > 0): ?>
                <p class="rating">
                    <?= str_repeat('★', (int) round($k['rating_rata'])) ?><?= str_repeat('☆', 5 - (int) round($k['rating_rata'])) ?>
                    <?= e($k['rating_rata']) ?> (<?= (int) $k['jumlah_ulasan'] ?> ulasan)
                </p>
            <?php endif; ?>

            <p class="harga-besar">
                <?= e(format_rupiah($k['harga_per_hari'])) ?> <small>/ hari</small>
            </p>
            <!-- Deposit mengikuti lama sewa: deposit per hari x jumlah x lama sewa (dihitung di backend/penyewaan.php) -->
            <p class="info">Deposit: <?= e(format_rupiah($k['deposit_per_hari'])) ?> / hari sewa</p>

            <!-- Status stok -->
            <?php if ($ada): ?>
                <span class="status ada">Tersedia hari ini: <?= (int) $k['stok_tersedia'] ?> unit</span>
            <?php else: ?>
                <span class="status habis">Sedang disewa</span>
            <?php endif; ?>

            <!-- Tabel spesifikasi -->
            <table class="tabel-spek">
                <tr><th>Kode</th><td><?= e($k['kode_kostum']) ?></td></tr>
                <tr>
                    <th>Ukuran dan stok</th>
                    <td>
                        <!-- Setiap ukuran punya stok sendiri. Merah = ukuran itu habis hari ini -->
                        <?php foreach ($stok_ukuran as $u): ?>
                            <span class="chip <?= $u['tersedia'] < 1 ? 'chip-habis' : '' ?>">
                                <?= e($u['ukuran']) ?>: <?= (int) $u['tersedia'] ?> tersedia
                            </span>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <?php if ($k['bahan']): ?>
                    <tr><th>Bahan</th><td><?= e($k['bahan']) ?></td></tr>
                <?php endif; ?>
                <?php if ($k['kelengkapan']): ?>
                    <tr><th>Isi paket</th><td><?= e($k['kelengkapan']) ?></td></tr>
                <?php endif; ?>
            </table>

            <!-- ===== FORM SEWA ===== -->
            <?php if ($k['status'] !== 'aktif'): ?>
                <!-- Hanya admin yang bisa membuka kostum nonaktif -->
                <p class="alert alert-error">Kostum ini berstatus nonaktif.</p>

            <?php elseif (!$punya_stok): ?>
                <!-- Semua ukuran tidak punya stok -->
                <button type="button" class="btn btn-penuh btn-mati" disabled>Tidak tersedia</button>

            <?php elseif (!sudah_login()): ?>
                <!-- Pengunjung belum login: arahkan ke login -->
                <a href="login.php" class="btn btn-besar btn-penuh">Login untuk Menyewa</a>

            <?php else: ?>
                <h2 class="judul-form-sewa">Pesan Kostum Ini</h2>
                <?php if ($error_sewa): ?>
                    <div class="alert alert-error"><?= e($error_sewa) ?></div>
                <?php endif; ?>

                <!-- data-harga & data-deposit dibaca script.js untuk menghitung estimasi total secara langsung -->
                <form method="post" class="form-sewa" id="formSewa"
                      data-harga="<?= (int) $k['harga_per_hari'] ?>"
                      data-deposit="<?= (int) $k['deposit_per_hari'] ?>">   <!-- deposit PER HARI -->
                    <?= csrf_field() ?>

                    <div class="baris-form">
                        <div>
                            <label for="tglSewa">Tanggal sewa</label>
                            <!-- min = hari ini, supaya tidak bisa memilih tanggal yang sudah lewat -->
                            <input type="date" id="tglSewa" name="tgl_sewa" required
                                   min="<?= date('Y-m-d') ?>" value="<?= e($_POST['tgl_sewa'] ?? '') ?>">
                        </div>
                        <div>
                            <label for="tglKembali">Tanggal kembali</label>
                            <input type="date" id="tglKembali" name="tgl_kembali" required
                                   min="<?= date('Y-m-d') ?>" value="<?= e($_POST['tgl_kembali'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="baris-form">
                        <div>
                            <label for="ukuran">Ukuran</label>
                            <select id="ukuran" name="ukuran" required>
                                <!-- Satu pilihan per ukuran. data-stok dipakai script.js untuk membatasi jumlah.
                                     Ukuran yang stoknya 0 tidak bisa dipilih. -->
                                <?php foreach ($stok_ukuran as $u): ?>
                                    <option value="<?= e($u['ukuran']) ?>" data-stok="<?= (int) $u['stok'] ?>"
                                            <?= $u['stok'] < 1 ? 'disabled' : '' ?>
                                            <?= (($_POST['ukuran'] ?? '') === $u['ukuran']) ? 'selected' : '' ?>>
                                        <?= e($u['ukuran']) ?> (stok <?= (int) $u['stok'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="jumlahSewa">Jumlah</label>
                            <input type="number" id="jumlahSewa" name="jumlah" min="1" max="10"
                                   value="<?= (int) ($_POST['jumlah'] ?? 1) ?>" required>
                        </div>
                    </div>

                    <label for="catatan">Catatan (opsional)</label>
                    <input type="text" id="catatan" name="catatan" maxlength="200"
                           placeholder="Contoh: untuk event Comic Con"
                           value="<?= e($_POST['catatan'] ?? '') ?>">

                    <!-- Kotak estimasi harga, diisi otomatis oleh script.js -->
                    <div class="estimasi" id="estimasi">Pilih tanggal sewa dan kembali untuk melihat estimasi biaya.</div>

                    <button type="submit" class="btn btn-besar btn-penuh">Pesan Sekarang</button>
                    <p class="info">Stok dicek otomatis pada tanggal yang kamu pilih. Maksimal sewa <?= (int) MAKS_HARI_SEWA ?> hari.</p>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <!-- ===== Deskripsi ===== -->
    <?php if ($k['deskripsi']): ?>
        <section class="blok">
            <h2>Deskripsi</h2>
            <!-- nl2br mengubah baris baru menjadi <br>; e() menjaga keamanan teks -->
            <p><?= nl2br(e($k['deskripsi'])) ?></p>
        </section>
    <?php endif; ?>

    <!-- ===== Foto detail: semua foto detail ditampilkan besar beserta keterangannya ===== -->
    <?php if (count($k['foto']) > 0): ?>
        <section class="blok">
            <h2>Foto Detail Kostum dan Wig</h2>
            <div class="grid-foto-detail">
                <?php foreach ($k['foto'] as $f): ?>
                    <figure>
                        <img src="<?= e(url_gambar($f['file'])) ?>" data-lightbox loading="lazy"
                             alt="<?= e($f['keterangan'] ?: 'Foto detail') ?>">
                        <figcaption><?= e($f['keterangan'] ?: 'Foto detail') ?></figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===== Ulasan pelanggan ===== -->
    <section class="blok">
        <h2>Ulasan Pelanggan</h2>
        <?php if (count($k['ulasan']) === 0): ?>
            <p class="info">Belum ada ulasan untuk kostum ini.</p>
        <?php endif; ?>
        <?php foreach ($k['ulasan'] as $u): ?>
            <div class="ulasan">
                <strong><?= e($u['nama_lengkap']) ?></strong>
                <span class="rating"><?= str_repeat('★', (int) $u['rating']) ?><?= str_repeat('☆', 5 - (int) $u['rating']) ?></span>
                <?php if ($u['komentar']): ?><p><?= e($u['komentar']) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- ===== Kostum lain dari kategori yang sama ===== -->
    <?php if ($serupa): ?>
        <section class="blok">
            <h2>Kostum <?= e($k['nama_kategori']) ?> Lainnya</h2>
            <div class="grid-kostum">
                <?php foreach ($serupa as $s): ?>
                    <a class="kartu" href="detail.php?id=<?= (int) $s['id'] ?>">
                        <div class="kartu-foto">
                            <img src="<?= e(url_gambar($s['gambar'])) ?>" alt="<?= e($s['nama_kostum']) ?>" loading="lazy">
                        </div>
                        <div class="kartu-isi">
                            <h3><?= e($s['nama_kostum']) ?></h3>
                            <p class="harga"><?= e(format_rupiah($s['harga_per_hari'])) ?> <small>/ hari</small></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<!-- ===== Lightbox: lapisan hitam untuk melihat foto layar penuh (dikendalikan script.js) ===== -->
<div class="lightbox" id="lightbox" hidden>
    <button type="button" class="lightbox-tutup" id="lightboxTutup" aria-label="Tutup">✕</button>
    <img id="lightboxFoto" src="" alt="">
    <p id="lightboxKet"></p>
</div>

<?php include 'includes/footer.php'; ?>
