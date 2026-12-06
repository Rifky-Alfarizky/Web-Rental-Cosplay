<?php
// ============================================================
// HALAMAN AKUN SAYA
// Mengubah data profil dan mengganti password.
// Fungsi yang dipakai ada di backend/pengguna.php (ubah_profil, ubah_password).
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/pengguna.php';

wajib_login_web();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        cek_csrf();
        // Penanda form mana yang dikirim: 'profil' atau 'password'
        $aksi = $_POST['aksi'] ?? '';   // penanda form mana yang dikirim

        // FORM ubah profil
        if ($aksi === 'profil') {
            ubah_profil($pdo, $_SESSION['user_id'], $_POST);
            set_flash('Profil berhasil diperbarui.');
            alihkan('akun.php');

        // FORM ganti password
        } elseif ($aksi === 'password') {
            // Konfirmasi password baru harus sama
            if (($_POST['password_baru'] ?? '') !== ($_POST['konfirmasi'] ?? '')) {
                throw new ValidasiException('Konfirmasi password baru tidak sama.');
            }
            ubah_password($pdo, $_SESSION['user_id'], $_POST['password_lama'] ?? '', $_POST['password_baru'] ?? '');
            set_flash('Password berhasil diganti.');
            alihkan('akun.php');
        }
    } catch (ValidasiException $e) {
        $error = $e->getMessage();
    }
}

// Data akun terbaru untuk mengisi form
// Data akun terbaru dari backend
$akun = get_pengguna($pdo, $_SESSION['user_id']);

$judul_halaman = "Akun Saya";
include 'includes/header.php';
?>

<main class="container halaman-daftar">
    <h1>Akun Saya</h1>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

    <!-- ===== Data profil ===== -->
    <section class="panel">
        <h2>Data Profil</h2>
        <p class="info">Username: <strong><?= e($akun['username']) ?></strong> &middot; Email: <strong><?= e($akun['email']) ?></strong></p>

        <form method="post" class="form-umum">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="profil">

            <label for="nama_lengkap">Nama lengkap</label>
            <input type="text" id="nama_lengkap" name="nama_lengkap" required value="<?= e($akun['nama_lengkap']) ?>">

            <label for="no_hp">Nomor HP</label>
            <input type="text" id="no_hp" name="no_hp" inputmode="numeric" value="<?= e($akun['no_hp']) ?>">

            <label for="alamat">Alamat</label>
            <textarea id="alamat" name="alamat" rows="3"><?= e($akun['alamat']) ?></textarea>

            <button type="submit" class="btn">Simpan Profil</button>
        </form>
    </section>

    <!-- ===== Ganti password ===== -->
    <section class="panel">
        <h2>Ganti Password</h2>
        <form method="post" class="form-umum">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="password">

            <label for="password_lama">Password lama</label>
            <input type="password" id="password_lama" name="password_lama" required>

            <label for="password_baru">Password baru (minimal 6 karakter)</label>
            <input type="password" id="password_baru" name="password_baru" required>

            <label for="konfirmasi">Ulangi password baru</label>
            <input type="password" id="konfirmasi" name="konfirmasi" required>

            <button type="submit" class="btn">Ganti Password</button>
        </form>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
