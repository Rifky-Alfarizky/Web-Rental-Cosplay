<?php
// ============================================================
// LOGOUT: logika ada di backend/pengguna.php (proses_logout)
// Menghapus token "Ingat saya" di database, cookie, dan session.
// ============================================================
require_once 'includes/auth.php';
require_once 'backend/fungsi.php';
require_once 'backend/pengguna.php';

proses_logout($pdo);

// Setelah logout, kembali ke halaman login
alihkan('login.php');
