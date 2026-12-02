<?php
// ============================================================
// API AKUN
//   POST api/auth.php?aksi=daftar          (nama_lengkap, username, email, password, [no_hp, alamat])
//   POST api/auth.php?aksi=masuk           (username, password, [ingat])
//   POST api/auth.php?aksi=keluar
//   GET  api/auth.php?aksi=saya            data akun yang sedang login
//   POST api/auth.php?aksi=ubah_profil     (nama_lengkap, [no_hp, alamat])
//   POST api/auth.php?aksi=ubah_password   (password_lama, password_baru)
// ============================================================
require_once __DIR__ . '/_boot.php';

tangani(function () use ($pdo) {
    // Aksi dipilih lewat alamat, contoh api/auth.php?aksi=masuk. Bawaan: 'saya'
    $aksi  = $_GET['aksi'] ?? 'saya';
    // Gabungan data dari form, JSON, dan alamat
    $input = ambil_input();

    // Pilih pekerjaan sesuai aksi
    switch ($aksi) {
        // Membuat akun baru
        case 'daftar':
            wajib_method('POST');
            $errors = validasi_pendaftaran($pdo, $input);
            if ($errors) {
                gagal('Data pendaftaran tidak valid.', 422, $errors);
            }
            sukses(['id' => simpan_pengguna($pdo, $input)], 'Akun berhasil dibuat.', 201);

        // Login (session dibuat oleh proses_login)
        case 'masuk':
            wajib_method('POST');
            $user = proses_login($pdo, $input['username'] ?? '', $input['password'] ?? '', !empty($input['ingat']));
            if (!$user) {
                gagal('Username atau password salah.', 401);
            }
            sukses($user, 'Login berhasil.');

        // Logout
        case 'keluar':
            wajib_method('POST');
            proses_logout($pdo);
            sukses(null, 'Logout berhasil.');

        // Melihat data akun yang sedang login
        case 'saya':
            wajib_method('GET');
            sukses(get_pengguna($pdo, api_wajib_login()));

        // Mengubah nama, nomor HP, dan alamat
        case 'ubah_profil':
            wajib_method('POST');
            ubah_profil($pdo, api_wajib_login(), $input);
            sukses(get_pengguna($pdo, $_SESSION['user_id']), 'Profil diperbarui.');

        // Mengganti password
        case 'ubah_password':
            wajib_method('POST');
            ubah_password($pdo, api_wajib_login(), $input['password_lama'] ?? '', $input['password_baru'] ?? '');
            sukses(null, 'Password berhasil diganti.');

        // Aksi yang tidak dikenal
        default:
            gagal('Aksi tidak dikenal.', 404);
    }
});
