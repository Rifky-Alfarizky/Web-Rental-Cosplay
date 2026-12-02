<?php
// ============================================================
// HALAMAN CREATE ACCOUNT (DAFTAR)
// Validasi dan penyimpanan ada di backend/pengguna.php
// (fungsi validasi_pendaftaran dan simpan_pengguna).
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/pengguna.php';

if (sudah_login()) {
    alihkan('index.php');
}

$errors = [];   // daftar pesan kesalahan yang akan ditampilkan

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cek_csrf();

        // Cek semua isian. Hasilnya daftar pesan error (kosong = semua valid)
        $errors = validasi_pendaftaran($pdo, $_POST);

        if (empty($errors)) {
            simpan_pengguna($pdo, $_POST);          // simpan akun baru ke database
            alihkan('login.php?daftar=berhasil');
        }
    } catch (ValidasiException $e) {
        $errors[] = $e->getMessage();
    }
}

$judul_halaman = "Buat Akun";
include 'includes/header.php';
?>

<main class="halaman-form">
    <div class="kartu-form">
        <h1>Buat Akun Baru ✨</h1>
        <p class="sub">Gratis dan cuma butuh satu menit.</p>

        <?php foreach ($errors as $pesan): ?>
            <div class="alert alert-error"><?= e($pesan) ?></div>
        <?php endforeach; ?>

        <!-- value="..." mengisi ulang kolom supaya user tidak mengetik dari awal kalau ada kesalahan -->
        <form method="post">
            <?= csrf_field() ?>

            <label for="nama_lengkap">Nama Lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" required
                   value="<?= e($_POST['nama_lengkap'] ?? '') ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username" required
                   value="<?= e($_POST['username'] ?? '') ?>">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" required
                   value="<?= e($_POST['email'] ?? '') ?>">

            <label for="no_hp">Nomor HP (opsional)</label>
            <input type="text" id="no_hp" name="no_hp" inputmode="numeric"
                   value="<?= e($_POST['no_hp'] ?? '') ?>">

            <label for="password">Password</label>
            <div class="kolom-password">
                <input type="password" id="password" name="password" required>
                <button type="button" class="lihat-password" data-target="password">Lihat</button>
            </div>

            <label for="konfirmasi">Ulangi Password</label>
            <div class="kolom-password">
                <input type="password" id="konfirmasi" name="konfirmasi" required>
                <button type="button" class="lihat-password" data-target="konfirmasi">Lihat</button>
            </div>

            <button type="submit" class="btn btn-penuh">Daftar</button>
        </form>

        <p class="link-bawah">Sudah punya akun? <a href="login.php">Login</a></p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
