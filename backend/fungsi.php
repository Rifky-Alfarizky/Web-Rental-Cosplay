<?php
// ============================================================
// FUNGSI BANTU UMUM (dipakai oleh semua file backend)
// ============================================================

// Error khusus untuk kesalahan input / aturan bisnis
// (contoh: stok habis, tanggal salah). Pesannya aman ditampilkan ke user.
class ValidasiException extends Exception {}

// ---- Format jawaban JSON untuk API ----
function kirim_json($data, $kode = 200) {
    // Atur kode status HTTP (200 = berhasil, 404 = tidak ada, dst.)
    http_response_code($kode);
    // Beritahu browser bahwa isinya JSON
    header('Content-Type: application/json; charset=utf-8');
    // Ubah array PHP menjadi teks JSON lalu tampilkan
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    // Hentikan program: jawaban sudah dikirim
    exit;
}

function sukses($data = null, $pesan = 'OK', $kode = 200) {
    kirim_json(['sukses' => true, 'pesan' => $pesan, 'data' => $data], $kode);
}

function gagal($pesan, $kode = 400, $errors = null) {
    kirim_json(['sukses' => false, 'pesan' => $pesan, 'errors' => $errors], $kode);
}

// Ambil input dari form (POST), JSON body, atau URL (GET), digabung jadi satu array
function ambil_input() {
    // Mulai dari data URL (GET) dan form (POST)
    $input = array_merge($_GET, $_POST);
    // Baca isi permintaan mentah (dipakai kalau data dikirim sebagai JSON)
    $mentah = file_get_contents('php://input');
    if ($mentah) {
        // Ubah teks JSON menjadi array PHP
        $json = json_decode($mentah, true);
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }
    }
    return $input;
}

// ---- Teks & gambar untuk tampilan web ----

// Mengubah nama menjadi "slug" untuk id/anchor HTML. Contoh: "Vocaloid" -> "vocaloid"
function buat_slug($teks) {
    return trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $teks)), '-');
}

// Alamat lengkap sebuah foto kostum. Semua foto kostum disimpan di assets/img/kostum/
// (boleh di dalam sub-folder, contoh: "ani-01/cover.svg").
// Kalau kolom gambar kosong, dipakai gambar cadangan "kosong.svg".
// $base diisi '../' oleh halaman di dalam folder admin/ (karena letaknya satu tingkat lebih dalam).
function url_gambar($file, $base = '') {
    return $base . 'assets/img/kostum/' . ($file ?: 'kosong.svg');
}

// Nama status yang enak dibaca (di database tersimpan dengan garis bawah)
function label_status($status) {
    $peta = [
        'menunggu_pembayaran' => 'Menunggu pembayaran',
        'dipesan'             => 'Dipesan',
        'disewa'              => 'Sedang disewa',
        'dikembalikan'        => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'dikonfirmasi'        => 'Dikonfirmasi',
        'ditolak'             => 'Ditolak',
    ];
    return $peta[$status] ?? $status;
}

// Tanggal berformat Indonesia. Contoh: "2026-12-10" -> "10 Des 2026"
function format_tanggal($tgl) {
    if (!$tgl) {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tgl);
    return date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

// ---- Tanggal & angka ----
function valid_tanggal($tgl) {
    // Ubah teks menjadi tanggal; hasilnya false kalau formatnya salah
    $d = DateTime::createFromFormat('Y-m-d', (string) $tgl);
    // Dicocokkan lagi agar tanggal palsu seperti 2026-02-31 ditolak
    return $d && $d->format('Y-m-d') === $tgl;
}

// Lama sewa dihitung termasuk hari pertama dan hari terakhir.
// Contoh: sewa 10 Des, kembali 12 Des = 3 hari.
function hitung_durasi($mulai, $selesai) {
    // Selisih hari dihitung dengan objek DateTime
    $a = new DateTime($mulai);
    $b = new DateTime($selesai);
    // + 1 karena hari pertama dan hari terakhir sama-sama dihitung
    return $a->diff($b)->days + 1;
}

function format_rupiah($angka) {
    // number_format memberi titik pemisah ribuan: 75000 -> 75.000
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

// Membuat kode unik, contoh: INV-20261201-7F3A9
function buat_kode($awalan) {
    // Format: AWALAN-TANGGAL-5HURUFACAK, contoh INV-20261201-7F3A9
    return $awalan . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
}

// ---- Upload gambar (kostum & bukti bayar) ----
// Mengembalikan nama file baru, atau null kalau tidak ada file yang diupload.
function simpan_upload($file, $folder, $awalan) {
    // Tidak ada file yang dipilih: bukan kesalahan, cukup kembalikan null
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new ValidasiException('Upload file gagal, coba lagi.');
    }
    if ($file['size'] > MAKS_UKURAN_FILE) {
        throw new ValidasiException('Ukuran file maksimal 2 MB.');
    }

    // Cek isi file benar-benar gambar (bukan cuma lihat nama belakangnya)
    // getimagesize hanya berhasil kalau isi file benar-benar gambar (tidak bisa dipalsukan lewat nama file)
    $info = @getimagesize($file['tmp_name']);
    $ekstensi = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($ekstensi[$info['mime']])) {
        throw new ValidasiException('File harus berupa gambar JPG, PNG, atau WEBP.');
    }

    // Buat foldernya kalau belum ada
    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }
    // Nama file diacak supaya tidak bentrok dan tidak bisa ditebak
    $nama = $awalan . '-' . bin2hex(random_bytes(6)) . '.' . $ekstensi[$info['mime']];
    // Pindahkan file dari folder sementara PHP ke folder tujuan
    if (!move_uploaded_file($file['tmp_name'], $folder . $nama)) {
        throw new ValidasiException('Gagal menyimpan file.');
    }
    return $nama;
}
