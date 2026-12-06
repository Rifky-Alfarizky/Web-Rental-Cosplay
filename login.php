<?php
// ============================================================
// HALAMAN LOGIN
// Logika login ada di backend/pengguna.php (fungsi proses_login),
// halaman ini hanya menampilkan form dan memanggil fungsi tersebut.
// ============================================================
require_once 'includes/auth.php';        // session, koneksi database, fungsi bantu
require_once 'backend/fungsi.php';
require_once 'backend/pengguna.php';

// Kalau sudah login, tidak perlu lihat halaman login lagi
if (sudah_login()) {
    alihkan('index.php');
}

$error = "";

// Form dikirim lewat method POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cek_csrf();   // pastikan form benar-benar berasal dari halaman ini

        // proses_login mengembalikan data user kalau berhasil, atau null kalau gagal
        $user = proses_login(
            $pdo,
            $_POST['username'] ?? '',
            $_POST['password'] ?? '',
            isset($_POST['ingat'])          // true kalau kotak "Ingat saya" dicentang
        );

        if ($user) {
            // Admin langsung diarahkan ke panel admin, pelanggan ke beranda
            alihkan($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
        }
        $error = "Username atau password salah.";
    } catch (ValidasiException $e) {
        $error = $e->getMessage();
    }
}

// Pesan sukses setelah mendaftar (dibawa lewat alamat ?daftar=berhasil)
$sukses = isset($_GET['daftar']) ? "Akun berhasil dibuat! Silakan login." : "";

$judul_halaman = "Login";
include 'includes/header.php';
?>

<main class="halaman-form">
    <div class="kartu-form">
        <h1>Selamat Datang 👋</h1>
        <p class="sub">Login untuk mulai menyewa kostum.</p>

        <?php if ($sukses): ?><div class="alert alert-sukses"><?= e($sukses) ?></div><?php endif; ?>
        <?php if ($error):  ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="post">
            <?= csrf_field() ?>

            <label for="username">Username</label>
            <input type="text" id="username" name="username" required
                   value="<?= e($_POST['username'] ?? '') ?>">

            <label for="password">Password</label>
            <div class="kolom-password">
                <input type="password" id="password" name="password" required>
                <!-- Tombol ini diatur script.js untuk menampilkan/menyembunyikan password -->
                <button type="button" class="lihat-password" data-target="password">Lihat</button>
            </div>

            <label class="centang">
                <input type="checkbox" name="ingat"> Ingat saya (30 hari)
            </label>

            <button type="submit" class="btn btn-penuh">Login</button>
        </form>

        <p class="link-bawah">Belum punya akun? <a href="register.php">Daftar di sini</a></p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
