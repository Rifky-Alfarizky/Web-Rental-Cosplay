<?php
// ============================================================
// FILE INI DIPANGGIL DI SEMUA HALAMAN (paling atas)
// Tugasnya:
//   1) menyalakan SESSION (ingatan sementara di server)
//   2) cek COOKIE "ingat saya" supaya user otomatis login
//   3) menyediakan fungsi bantu: sudah_login, adalah_admin, e, alihkan,
//      pesan flash, dan perlindungan CSRF untuk form
// ============================================================
session_start();                                   // wajib dipanggil sebelum memakai $_SESSION
require_once __DIR__ . '/app.php';       // pengaturan aplikasi
require_once __DIR__ . '/koneksi.php';   // menghasilkan variabel $pdo (koneksi database)

// ---------- Fungsi bantu status login ----------

// Apakah user sedang login? (ada user_id di session)
function sudah_login() {
    return isset($_SESSION['user_id']);
}

// Apakah user yang login adalah admin?
function adalah_admin() {
    return sudah_login() && ($_SESSION['role'] ?? '') === 'admin';
}

// ---------- Fungsi bantu tampilan ----------

// Mengamankan teks sebelum ditampilkan di HTML (mencegah serangan XSS).
// WAJIB dipakai setiap menampilkan data dari database atau input user.
function e($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Pindah halaman lalu hentikan program
function alihkan($url) {
    header("Location: $url");
    exit;
}

// ---------- Pesan sekali tampil (flash message) ----------
// Dipakai setelah proses berhasil/gagal, lalu pindah halaman.
// Contoh: set_flash('Pesanan dibuat.'); alihkan('pesanan.php');
function set_flash($pesan, $tipe = 'sukses') {      // $tipe: 'sukses' atau 'error'
    $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
}

// Menampilkan pesan flash (kalau ada) lalu menghapusnya, jadi tidak muncul dua kali
function tampil_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['tipe']) . '">' . e($f['pesan']) . '</div>';
    }
}

// ---------- Perlindungan CSRF ----------
// CSRF = serangan yang memaksa user mengirim form tanpa sadar dari website lain.
// Caranya: setiap form membawa token rahasia, lalu server mencocokkannya.

// Mengambil token milik sesi ini (dibuat otomatis kalau belum ada)
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Kolom tersembunyi yang HARUS ada di setiap <form method="post">
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

// Dipanggil di awal pemrosesan form: menolak kalau token tidak cocok
function cek_csrf() {
    $kiriman = $_POST['csrf'] ?? '';
    if (!is_string($kiriman) || !hash_equals($_SESSION['csrf'] ?? '', $kiriman)) {
        throw new ValidasiException('Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Halaman khusus pelanggan ----------
// Dipanggil di awal halaman yang butuh login. Kalau belum login -> ke halaman login.
function wajib_login_web() {
    if (!sudah_login()) {
        set_flash('Silakan login terlebih dahulu.', 'error');
        alihkan('login.php');
    }
}

// ---------- Cek cookie "remember_me" ----------
// Isi cookie formatnya:  idUser:tokenAcak
if (!sudah_login() && isset($_COOKIE['remember_me'])) {
    $bagian = explode(':', $_COOKIE['remember_me']);

    if (count($bagian) === 2) {
        $id    = (int) $bagian[0];
        $token = $bagian[1];

        // Cari user pemilik cookie
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();

        // Token di database disimpan dalam bentuk hash, jadi dibandingkan dengan hash juga
        if ($user && $user['remember_token'] && hash_equals($user['remember_token'], hash('sha256', $token))) {
            session_regenerate_id(true);               // ganti id session agar lebih aman
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama_lengkap'];
            $_SESSION['role']    = $user['role'];
        } else {
            // Cookie tidak valid -> hapus
            setcookie('remember_me', '', time() - 3600, '/');
        }
    }
}
