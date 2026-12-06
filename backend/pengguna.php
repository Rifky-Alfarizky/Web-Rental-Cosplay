<?php
// ============================================================
// BACKEND PENGGUNA: daftar, login, logout, profil
// Dipakai oleh halaman web (login.php, register.php, logout.php)
// dan oleh API (api/auth.php).
// ============================================================

// ---- Validasi data pendaftaran. Mengembalikan array pesan error (kosong = valid) ----
function validasi_pendaftaran($pdo, $d) {
    // Tempat mengumpulkan pesan kesalahan (kosong = semua isian valid)
    $errors = [];
    // Ambil isian dari form. trim() membuang spasi di awal/akhir, ?? '' = nilai kosong kalau isian tidak dikirim
    $nama     = trim($d['nama_lengkap'] ?? '');
    $username = trim($d['username'] ?? '');
    $email    = trim($d['email'] ?? '');
    $no_hp    = trim($d['no_hp'] ?? '');
    $password = $d['password'] ?? '';
    $konfirm  = $d['konfirmasi'] ?? $password;   // API boleh tidak mengirim konfirmasi

    // Isian wajib tidak boleh kosong
    if ($nama === '' || $username === '' || $email === '' || $password === '') {
        $errors[] = "Nama, username, email, dan password wajib diisi.";
    }
    // Cek format email (harus ada @ dan domain)
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    // Username hanya boleh huruf, angka, underscore (4-20 karakter)
    if ($username !== '' && !preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $errors[] = "Username 4-20 karakter (huruf, angka, atau underscore).";
    }
    // Nomor HP (kalau diisi) hanya angka atau tanda +, 8-15 karakter
    if ($no_hp !== '' && !preg_match('/^[0-9+]{8,15}$/', $no_hp)) {
        $errors[] = "Nomor HP hanya boleh angka (8-15 digit).";
    }
    // Password minimal 6 karakter
    if ($password !== '' && strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    }
    // Password dan ulangi password harus sama
    if ($password !== $konfirm) {
        $errors[] = "Konfirmasi password tidak sama.";
    }

    // Username / email belum boleh dipakai orang lain
    if (empty($errors)) {
        // Tanda ? diisi oleh execute(). Ini prepared statement, aman dari SQL injection
        $cek = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $cek->execute([$username, $email]);
        if ($cek->fetch()) {
            $errors[] = "Username atau email sudah terdaftar.";
        }
    }
    // Kembalikan daftar kesalahan ke halaman yang memanggil
    return $errors;
}

// ---- Simpan akun baru (role selalu "pelanggan"). Mengembalikan id baru ----
function simpan_pengguna($pdo, $d) {
    $stmt = $pdo->prepare(
        "INSERT INTO users (nama_lengkap, username, email, no_hp, alamat, password)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        trim($d['nama_lengkap']),
        trim($d['username']),
        trim($d['email']),
        trim($d['no_hp'] ?? '') ?: null,
        trim($d['alamat'] ?? '') ?: null,
        // password_hash mengacak password. Yang disimpan di database BUKAN password asli
        password_hash($d['password'], PASSWORD_DEFAULT),
    ]);
    // Kembalikan nomor (id) akun yang baru dibuat
    return (int) $pdo->lastInsertId();
}

// ---- Login. Berhasil -> data user, gagal -> null ----
function proses_login($pdo, $username, $password, $ingat = false) {
    // Cari akun berdasarkan username
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([trim($username)]);
    $user = $stmt->fetch();

    // Gagal kalau akun tidak ada atau password tidak cocok dengan hash di database
    if (!$user || !password_verify($password, $user['password'])) {
        // null berarti login gagal
        return null;
    }

    // Simpan ke SESSION
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['nama']    = $user['nama_lengkap'];
    $_SESSION['role']    = $user['role'];

    // "Ingat saya": buat token acak, simpan hash-nya di database, kirim token ke browser (cookie 30 hari)
    if ($ingat) {
        $token = bin2hex(random_bytes(32));
        $upd = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
        $upd->execute([hash('sha256', $token), $user['id']]);

        setcookie('remember_me', $user['id'] . ':' . $token, [
            'expires'  => time() + (30 * 24 * 60 * 60),
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    // Buang data rahasia sebelum data user dikembalikan
    unset($user['password'], $user['remember_token']);
    // Login berhasil: kembalikan data user
    return $user;
}

// ---- Logout: hapus token, cookie, dan session ----
function proses_logout($pdo) {
    if (sudah_login()) {
        $stmt = $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    }
    setcookie('remember_me', '', time() - 3600, '/');
    // Kosongkan semua isi session lalu hancurkan session-nya
    session_unset();
    session_destroy();
}

// ---- Data satu pengguna (tanpa password) ----
function get_pengguna($pdo, $id) {
    $stmt = $pdo->prepare(
        "SELECT id, nama_lengkap, username, email, no_hp, alamat, role, created_at
         FROM users WHERE id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

// ---- Daftar semua pengguna (untuk admin) ----
function get_semua_pengguna($pdo) {
    return $pdo->query(
        "SELECT u.id, u.nama_lengkap, u.username, u.email, u.no_hp, u.role, u.created_at,
                (SELECT COUNT(*) FROM penyewaan p WHERE p.user_id = u.id) AS jumlah_sewa
         FROM users u ORDER BY u.id"
    )->fetchAll();
}

// ---- Ubah profil sendiri ----
function ubah_profil($pdo, $id, $d) {
    // Ambil isian profil dari form
    $nama  = trim($d['nama_lengkap'] ?? '');
    $no_hp = trim($d['no_hp'] ?? '');
    if ($nama === '') {
        throw new ValidasiException('Nama lengkap tidak boleh kosong.');
    }
    if ($no_hp !== '' && !preg_match('/^[0-9+]{8,15}$/', $no_hp)) {
        throw new ValidasiException('Nomor HP hanya boleh angka (8-15 digit).');
    }
    // Simpan perubahan profil
    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, no_hp = ?, alamat = ? WHERE id = ?");
    $stmt->execute([$nama, $no_hp ?: null, trim($d['alamat'] ?? '') ?: null, $id]);
    // Perbarui nama di session supaya langsung tampil di navbar
    $_SESSION['nama'] = $nama;
}

// ---- Ganti password ----
function ubah_password($pdo, $id, $lama, $baru) {
    if (strlen($baru) < 6) {
        throw new ValidasiException('Password baru minimal 6 karakter.');
    }
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$id]);
    // Ambil hash password yang tersimpan
    $hash = $stmt->fetchColumn();
    if (!$hash || !password_verify($lama, $hash)) {
        throw new ValidasiException('Password lama salah.');
    }
    // Simpan password baru (sudah di-hash). Token cookie dihapus supaya perangkat lain harus login ulang
    $upd = $pdo->prepare("UPDATE users SET password = ?, remember_token = NULL WHERE id = ?");
    $upd->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
}
