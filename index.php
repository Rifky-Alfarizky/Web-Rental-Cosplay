<?php
// ============================================================
// HALAMAN UTAMA
// Menampilkan 5 kategori (Anime, Game, Tokusatsu, Vtuber, Vocaloid).
// Tiap kategori menampilkan 7 foto kostum. Kalau foto ditekan,
// pengunjung dipindahkan ke halaman detail.php?id=...
//
// Data diambil dari DATABASE lewat fungsi get_kostum_per_kategori()
// (ada di backend/kostum.php), jadi halaman ini hanya bertugas menampilkan.
// ============================================================
require_once 'includes/auth.php';        // session + cookie "Ingat saya"
require_once 'backend/fungsi.php';       // fungsi bantu (url_gambar, buat_slug, format_rupiah)
require_once 'backend/kategori.php';     // get_semua_kategori()
require_once 'backend/kostum.php';       // get_kostum_per_kategori()

// Hasilnya berupa daftar kategori; tiap kategori punya kunci 'kostum' berisi beberapa kostum (bawaan 7)
$daftar_kategori = get_kostum_per_kategori($pdo, KOSTUM_PER_KATEGORI);   // jumlah per kategori diatur di includes/app.php

$judul_halaman = "Beranda";
include 'includes/header.php';
?>

<!-- ===== BAGIAN 1: Banner atas ===== -->
<section class="hero">
    <div class="container">
        <h1>Sewa Kostum Cosplay Impianmu 🎭</h1>
        <!-- Teks slogan diatur di includes/app.php (SLOGAN_TOKO) -->
        <p><?= e(SLOGAN_TOKO) ?></p>
        <?php if (!sudah_login()): ?>
            <a href="register.php" class="btn btn-besar">Mulai Sekarang</a>
        <?php else: ?>
            <a href="#katalog" class="btn btn-besar">Lihat Katalog</a>
        <?php endif; ?>
    </div>
</section>

<!-- ===== BAGIAN 2: Menu kategori (tombol loncat ke tiap kategori) =====
     Menempel di bawah navbar saat halaman di-scroll (diatur di CSS: position: sticky) -->
<nav class="kategori-nav" id="katalog">
    <div class="container kategori-nav-isi">
        <?php foreach ($daftar_kategori as $kt): ?>
            <!-- href="#anime" akan meloncat ke elemen yang punya id="anime" -->
            <a href="#<?= e(buat_slug($kt['nama_kategori'])) ?>"
               style="--aksen: <?= e($kt['warna']) ?>">
                <?= e($kt['nama_kategori']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<!-- ===== BAGIAN 3: Satu blok untuk setiap kategori ===== -->
<?php foreach ($daftar_kategori as $kt): ?>
    <!-- --aksen = warna tema kategori (diambil dari database, dipakai oleh CSS) -->
    <section class="container bagian-kategori"
             id="<?= e(buat_slug($kt['nama_kategori'])) ?>"
             style="--aksen: <?= e($kt['warna']) ?>">

        <div class="judul-kategori">
            <h2><?= e($kt['nama_kategori']) ?></h2>
            <p><?= e($kt['deskripsi']) ?></p>
        </div>

        <!-- Grid kartu kostum: 4 kolom di desktop, 3 di tablet, 2 di HP (diatur di CSS) -->
        <div class="grid-kostum">
            <?php foreach ($kt['kostum'] as $k): ?>
                <?php $ada = $k['stok_tersedia'] > 0;   // true kalau masih ada stok hari ini ?>

                <!-- Seluruh kartu adalah LINK ke halaman detail. ?id= membawa nomor kostum -->
                <a class="kartu" href="detail.php?id=<?= (int) $k['id'] ?>">

                    <div class="kartu-foto">
                        <!-- Foto utama kostum. loading="lazy" = gambar dimuat saat mendekati layar -->
                        <img src="<?= e(url_gambar($k['gambar'])) ?>"
                             alt="<?= e($k['nama_kostum']) ?>" loading="lazy">

                        <!-- Label status di pojok foto -->
                        <span class="badge <?= $ada ? 'badge-ada' : 'badge-habis' ?>">
                            <?= $ada ? 'Tersedia' : 'Sedang disewa' ?>
                        </span>
                    </div>

                    <div class="kartu-isi">
                        <h3><?= e($k['nama_kostum']) ?></h3>
                        <p class="info">Ukuran: <?= e(str_replace(',', ', ', $k['ukuran_tersedia'])) ?></p>

                        <?php if ($k['jumlah_ulasan'] > 0): ?>
                            <p class="info">⭐ <?= e($k['rating_rata']) ?> (<?= (int) $k['jumlah_ulasan'] ?>)</p>
                        <?php endif; ?>

                        <p class="harga"><?= e(format_rupiah($k['harga_per_hari'])) ?> <small>/ hari</small></p>
                        <span class="lihat-detail">Lihat detail →</span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<?php include 'includes/footer.php'; ?>
