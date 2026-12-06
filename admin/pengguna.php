<?php
// ============================================================
// ADMIN - DAFTAR PENGGUNA
// Hanya untuk melihat siapa saja yang terdaftar.
// Data dari get_semua_pengguna() di backend/pengguna.php.
// ============================================================
require_once '_boot.php';

$daftar = get_semua_pengguna($pdo);

$halaman_admin = 'pengguna';
$judul_halaman = 'Daftar Pengguna';
// Bagian atas halaman (navbar)
include '../includes/header.php';
// Menu panel admin
include '_menu.php';
?>

<main class="container halaman-daftar">
    <h1>Pengguna</h1>
    <p class="info"><?= count($daftar) ?> akun terdaftar.</p>

    <div class="tabel-bungkus">
        <table class="tabel">
            <thead>
                <tr><th>Nama</th><th>Username</th><th>Email</th><th>No HP</th><th>Peran</th><th>Jumlah sewa</th><th>Daftar</th></tr>
            </thead>
            <tbody>
            <?php foreach ($daftar as $u): ?>
                <tr>
                    <td><?= e($u['nama_lengkap']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['no_hp'] ?: '-') ?></td>
                    <td><span class="status <?= $u['role'] === 'admin' ? 'st-dipesan' : 'st-dikembalikan' ?>"><?= e($u['role']) ?></span></td>
                    <td><?= (int) $u['jumlah_sewa'] ?></td>
                    <td><?= e(format_tanggal($u['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
