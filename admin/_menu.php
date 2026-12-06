<?php
// ============================================================
// MENU PANEL ADMIN (ditampilkan di bawah navbar pada semua halaman admin)
// Variabel $halaman_admin diisi tiap halaman supaya menu yang sedang dibuka diberi warna.
// Untuk menambah menu baru, cukup tambahkan satu baris pada daftar $daftar_menu.
// ============================================================
$daftar_menu = [
    'index'      => 'Dashboard',
    'kostum'     => 'Kostum',
    'kategori'   => 'Kategori',
    'pesanan'    => 'Pesanan',
    'pembayaran' => 'Pembayaran',
    'pengguna'   => 'Pengguna',
];
?>
<nav class="admin-menu">
    <div class="container admin-menu-isi">
        <?php foreach ($daftar_menu as $kode => $nama): ?>
            <a href="<?= e($kode) ?>.php" class="<?= ($halaman_admin ?? '') === $kode ? 'aktif' : '' ?>">
                <?= e($nama) ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>
