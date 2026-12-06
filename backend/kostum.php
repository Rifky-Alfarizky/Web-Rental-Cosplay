<?php
// ============================================================
// BACKEND KOSTUM: daftar, detail, tambah, ubah, hapus, cek stok
// ============================================================

// Daftar ukuran yang boleh dipakai
const UKURAN_VALID = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL'];

// Potongan SQL yang menghitung berapa unit sebuah ukuran sedang terpakai pada rentang tanggal tertentu.
// Dipakai ulang oleh beberapa fungsi di bawah. "ku" = alias tabel kostum_ukuran.
// Unit terpakai = pesanan lain yang tanggalnya bertabrakan dan statusnya masih aktif
// (menunggu_pembayaran / dipesan / disewa), khusus untuk kostum dan ukuran yang sama.
const SQL_TERPAKAI = "COALESCE((
                SELECT SUM(d.jumlah)
                FROM detail_penyewaan d
                JOIN penyewaan p ON p.id = d.penyewaan_id
                WHERE d.kostum_id = ku.kostum_id
                  AND d.ukuran = ku.ukuran
                  AND p.status IN ('menunggu_pembayaran', 'dipesan', 'disewa')
                  AND p.tgl_sewa <= :selesai
                  AND p.tgl_kembali >= :mulai
            ), 0)";

// ---- Stok yang masih bisa disewa untuk SATU ukuran pada rentang tanggal tertentu ----
// Contoh: kostum 5 ukuran M, 12-14 Des -> 2
function hitung_stok_tersedia($pdo, $kostum_id, $ukuran, $mulai, $selesai) {
    $stmt = $pdo->prepare(
        "SELECT GREATEST(0, ku.stok - " . SQL_TERPAKAI . ") AS sisa
         FROM kostum_ukuran ku
         WHERE ku.kostum_id = :id AND ku.ukuran = :ukuran"
    );
    // Nilai diisi ke placeholder bernama (:selesai, :mulai, :id, :ukuran)
    $stmt->execute([':selesai' => $selesai, ':mulai' => $mulai, ':id' => $kostum_id, ':ukuran' => $ukuran]);
    $sisa = $stmt->fetchColumn();
    // Kalau ukuran tidak ada hasilnya false -> 0 (artinya tidak tersedia)
    return $sisa === false ? 0 : (int) $sisa;
}

// ---- Stok setiap ukuran milik satu kostum ----
// Hasil: [ ['ukuran'=>'S','stok'=>1,'tersedia'=>1], ['ukuran'=>'M','stok'=>2,'tersedia'=>1], ... ]
//   stok     = jumlah unit yang dimiliki untuk ukuran itu
//   tersedia = sisa yang masih bisa disewa pada rentang tanggal (bawaan: hari ini)
function get_stok_ukuran($pdo, $kostum_id, $mulai = null, $selesai = null) {
    $mulai   = $mulai ?: date('Y-m-d');
    $selesai = $selesai ?: $mulai;
    $stmt = $pdo->prepare(
        "SELECT ku.ukuran, ku.stok, GREATEST(0, ku.stok - " . SQL_TERPAKAI . ") AS tersedia
         FROM kostum_ukuran ku
         WHERE ku.kostum_id = :id
         ORDER BY FIELD(ku.ukuran, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL')"   // urut dari ukuran kecil ke besar
    );
    $stmt->execute([':selesai' => $selesai, ':mulai' => $mulai, ':id' => $kostum_id]);
    $hasil = $stmt->fetchAll();
    foreach ($hasil as &$baris) {          // ubah teks dari database menjadi angka
        $baris['stok']     = (int) $baris['stok'];
        $baris['tersedia'] = (int) $baris['tersedia'];
    }
    unset($baris);
    return $hasil;
}

// ---- Jumlah unit tersedia dari SEMUA ukuran (dipakai label "Tersedia" di halaman depan) ----
function hitung_stok_total_tersedia($pdo, $kostum_id, $mulai, $selesai) {
    $total = 0;
    foreach (get_stok_ukuran($pdo, $kostum_id, $mulai, $selesai) as $u) {
        $total += $u['tersedia'];
    }
    return $total;
}

// ---- Validasi input stok per ukuran ----
// Input: array ukuran => stok, contoh ['S' => 1, 'M' => 2, 'L' => 3, 'XL' => 2]
//        (dari form: stok_ukuran[S]=1 ..., dari API boleh berupa objek JSON)
// Ukuran yang tidak dijual cukup tidak ikut dikirim (atau dikosongkan).
// Hasil: array yang sudah rapi, atau ValidasiException kalau ada yang salah.
function siapkan_stok_ukuran($input) {
    if (is_string($input)) {                    // kalau dikirim sebagai teks JSON
        $input = json_decode($input, true);
    }
    if (!is_array($input)) {
        throw new ValidasiException('Stok per ukuran wajib diisi, contoh: {"S":1,"M":2,"L":3}');
    }
    $hasil = [];
    foreach ($input as $ukuran => $stok) {
        if ($stok === '' || $stok === null) {   // kolom dikosongkan = ukuran ini tidak dijual
            continue;
        }
        $ukuran = strtoupper(trim((string) $ukuran));
        if (!in_array($ukuran, UKURAN_VALID, true)) {
            throw new ValidasiException("Ukuran '$ukuran' tidak valid. Pilihan: " . implode(', ', UKURAN_VALID));
        }
        if (!is_numeric($stok) || (int) $stok < 0 || (int) $stok != $stok) {
            throw new ValidasiException("Stok ukuran $ukuran harus berupa angka 0 atau lebih.");
        }
        $hasil[$ukuran] = (int) $stok;
    }
    if (!$hasil) {
        throw new ValidasiException('Isi stok minimal satu ukuran.');
    }
    return $hasil;
}

// ---- Simpan stok per ukuran sebuah kostum ----
// Ukuran yang ada di $stok_map ditambah / diperbarui. Ukuran yang tidak ada di $stok_map dihapus,
// kecuali kalau masih dipakai pesanan yang berjalan (supaya pesanan pelanggan tidak rusak).
function simpan_stok_ukuran($pdo, $kostum_id, $stok_map) {
    // Ukuran yang sudah ada sekarang
    $q = $pdo->prepare("SELECT ukuran FROM kostum_ukuran WHERE kostum_id = ?");
    $q->execute([$kostum_id]);
    $lama = $q->fetchAll(PDO::FETCH_COLUMN);

    // Ukuran yang mau dihapus: cek dulu apakah masih ada pesanan yang berjalan
    foreach (array_diff($lama, array_keys($stok_map)) as $ukuran) {
        $c = $pdo->prepare(
            "SELECT COUNT(*) FROM detail_penyewaan d JOIN penyewaan p ON p.id = d.penyewaan_id
             WHERE d.kostum_id = ? AND d.ukuran = ? AND p.status IN ('menunggu_pembayaran', 'dipesan', 'disewa')"
        );
        $c->execute([$kostum_id, $ukuran]);
        if ($c->fetchColumn() > 0) {
            throw new ValidasiException("Ukuran $ukuran masih dipakai pesanan yang berjalan. Isi stoknya 0 saja, jangan dikosongkan.");
        }
        $h = $pdo->prepare("DELETE FROM kostum_ukuran WHERE kostum_id = ? AND ukuran = ?");
        $h->execute([$kostum_id, $ukuran]);
    }

    // Tambah ukuran baru atau perbarui stoknya (UNIQUE kostum_id + ukuran membuat ON DUPLICATE KEY bekerja)
    $u = $pdo->prepare(
        "INSERT INTO kostum_ukuran (kostum_id, ukuran, stok) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE stok = VALUES(stok)"
    );
    foreach ($stok_map as $ukuran => $stok) {
        $u->execute([$kostum_id, $ukuran, $stok]);
    }
}

// ---- Daftar kostum ----
// Filter yang didukung:
//   kategori_id, cari (nama/kode/asal), status ('aktif' | 'nonaktif' | 'semua'),
//   tgl_mulai & tgl_selesai (untuk menghitung stok_tersedia di rentang itu)
function get_daftar_kostum($pdo, $f = []) {
    // Syarat-syarat pencarian dikumpulkan di $where, nilainya di $params
    $where  = [];
    $params = [];

    // Bawaan: hanya kostum aktif. Admin bisa minta 'semua'
    $status = $f['status'] ?? 'aktif';
    if ($status !== 'semua') {
        // Tanda ? akan diisi nilai dari $params (aman dari SQL injection)
        $where[]  = "k.status = ?";
        $params[] = $status;
    }
    if (!empty($f['kategori_id'])) {
        $where[]  = "k.kategori_id = ?";
        $params[] = (int) $f['kategori_id'];
    }
    if (!empty($f['cari'])) {
        $where[]  = "(k.nama_kostum LIKE ? OR k.kode_kostum LIKE ? OR k.asal_karakter LIKE ?)";
        // Tanda % artinya 'mengandung kata ini' pada pencarian LIKE
        $kata     = '%' . trim($f['cari']) . '%';
        array_push($params, $kata, $kata, $kata);
    }

    // JOIN menggabungkan tabel kostum dengan kategori; subquery menghitung rating rata-rata dan jumlah ulasan
    // ukuran_tersedia, stok, dan stok_per_ukuran dihitung dari tabel kostum_ukuran (stok dipisah per ukuran)
    $sql = "SELECT k.*, kt.nama_kategori, kt.warna,
                   COALESCE((SELECT ROUND(AVG(u.rating), 1) FROM ulasan u WHERE u.kostum_id = k.id), 0) AS rating_rata,
                   (SELECT COUNT(*) FROM ulasan u WHERE u.kostum_id = k.id) AS jumlah_ulasan,
                   (SELECT GROUP_CONCAT(ku.ukuran ORDER BY FIELD(ku.ukuran, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL'))
                      FROM kostum_ukuran ku WHERE ku.kostum_id = k.id) AS ukuran_tersedia,
                   (SELECT COALESCE(SUM(ku.stok), 0) FROM kostum_ukuran ku WHERE ku.kostum_id = k.id) AS stok,
                   (SELECT GROUP_CONCAT(CONCAT(ku.ukuran, ':', ku.stok) ORDER BY FIELD(ku.ukuran, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL') SEPARATOR ' ')
                      FROM kostum_ukuran ku WHERE ku.kostum_id = k.id) AS stok_per_ukuran
            FROM kostum k
            JOIN kategori kt ON kt.id = k.kategori_id";
    if ($where) {
        // Gabungkan semua syarat dengan kata AND
        $sql .= " WHERE " . implode(" AND ", $where);
    }
    // Urutkan sesuai nomor kostum
    $sql .= " ORDER BY k.id";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    // Hasil: array berisi semua kostum yang cocok
    $hasil = $stmt->fetchAll();

    // Tanpa tanggal -> hitung stok untuk hari ini
    $mulai   = $f['tgl_mulai']   ?? date('Y-m-d');
    $selesai = $f['tgl_selesai'] ?? $mulai;
    if (!valid_tanggal($mulai) || !valid_tanggal($selesai) || $selesai < $mulai) {
        throw new ValidasiException('Rentang tanggal tidak valid (format YYYY-MM-DD).');
    }
    // Tambahkan kolom stok_tersedia (jumlah semua ukuran yang masih bisa disewa) ke tiap kostum (tanda & = mengubah data aslinya)
    foreach ($hasil as &$baris) {
        $baris['stok_tersedia'] = hitung_stok_total_tersedia($pdo, $baris['id'], $mulai, $selesai);
    }
    // Lepas referensi agar tidak terjadi bug aneh di loop berikutnya
    unset($baris);

    return $hasil;
}

// ---- Detail satu kostum + ulasannya ----
function get_detail_kostum($pdo, $id) {
    $stmt = $pdo->prepare(
        "SELECT k.*, kt.nama_kategori, kt.warna,
                COALESCE((SELECT ROUND(AVG(u.rating), 1) FROM ulasan u WHERE u.kostum_id = k.id), 0) AS rating_rata,
                (SELECT COUNT(*) FROM ulasan u WHERE u.kostum_id = k.id) AS jumlah_ulasan,
                (SELECT GROUP_CONCAT(ku.ukuran ORDER BY FIELD(ku.ukuran, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'ALL'))
                   FROM kostum_ukuran ku WHERE ku.kostum_id = k.id) AS ukuran_tersedia,
                (SELECT COALESCE(SUM(ku.stok), 0) FROM kostum_ukuran ku WHERE ku.kostum_id = k.id) AS stok
         FROM kostum k
         JOIN kategori kt ON kt.id = k.kategori_id
         WHERE k.id = ?"
    );
    $stmt->execute([$id]);
    // fetch() = satu baris saja
    $kostum = $stmt->fetch();
    // Kostum tidak ada: kembalikan null
    if (!$kostum) {
        return null;
    }
    // Stok tiap ukuran (jumlah dimiliki + sisa yang bisa disewa hari ini)
    $hari_ini = date('Y-m-d');
    $kostum['stok_ukuran']   = get_stok_ukuran($pdo, $id, $hari_ini, $hari_ini);
    // Total sisa semua ukuran hari ini
    $kostum['stok_tersedia'] = array_sum(array_column($kostum['stok_ukuran'], 'tersedia'));

    // Foto-foto detail kostum (untuk galeri di halaman detail.php)
    $f = $pdo->prepare("SELECT id, file, keterangan FROM kostum_foto WHERE kostum_id = ? ORDER BY urutan, id");
    $f->execute([$id]);
    $kostum['foto'] = $f->fetchAll();

    $u = $pdo->prepare(
        "SELECT us.nama_lengkap, ul.rating, ul.komentar, ul.created_at
         FROM ulasan ul JOIN users us ON us.id = ul.user_id
         WHERE ul.kostum_id = ? ORDER BY ul.created_at DESC"
    );
    $u->execute([$id]);
    $kostum['ulasan'] = $u->fetchAll();
    return $kostum;
}

// ---- Validasi + rapikan input kostum. $baru = true untuk tambah, false untuk ubah ----
function siapkan_data_kostum($pdo, $d, $baru) {
    // Kolom yang valid dikumpulkan di sini untuk disimpan ke database
    $data = [];

    if ($baru || isset($d['nama_kostum'])) {
        // $baru = true (tambah): semua kolom wajib dicek. $baru = false (ubah): hanya kolom yang dikirim
        $nama = trim($d['nama_kostum'] ?? '');
        if ($nama === '') throw new ValidasiException('Nama kostum wajib diisi.');
        $data['nama_kostum'] = $nama;
    }
    if ($baru || isset($d['kategori_id'])) {
        // Kategori yang dipilih harus ada
        $cek = $pdo->prepare("SELECT id FROM kategori WHERE id = ?");
        $cek->execute([(int) ($d['kategori_id'] ?? 0)]);
        if (!$cek->fetch()) throw new ValidasiException('Kategori tidak ditemukan.');
        $data['kategori_id'] = (int) $d['kategori_id'];
    }
    if ($baru || isset($d['harga_per_hari'])) {
        // Harga harus lebih dari 0
        $harga = (int) ($d['harga_per_hari'] ?? 0);
        if ($harga <= 0) throw new ValidasiException('Harga per hari harus lebih dari 0.');
        $data['harga_per_hari'] = $harga;
    }
    // Deposit dihitung PER HARI. Deposit total pesanan = deposit_per_hari x jumlah x lama sewa
    if (isset($d['deposit_per_hari'])) {
        if ((int) $d['deposit_per_hari'] < 0) throw new ValidasiException('Deposit per hari tidak boleh negatif.');
        $data['deposit_per_hari'] = (int) $d['deposit_per_hari'];
    }
    if (isset($d['asal_karakter'])) $data['asal_karakter'] = trim($d['asal_karakter']) ?: null;
    if (isset($d['bahan']))         $data['bahan']         = trim($d['bahan']) ?: null;
    if (isset($d['kelengkapan']))   $data['kelengkapan']   = trim($d['kelengkapan']) ?: null;
    if (isset($d['deskripsi']))     $data['deskripsi']     = trim($d['deskripsi']) ?: null;
    if (isset($d['status'])) {
        if (!in_array($d['status'], ['aktif', 'nonaktif'], true)) {
            throw new ValidasiException("Status harus 'aktif' atau 'nonaktif'.");
        }
        $data['status'] = $d['status'];
    }
    return $data;
}

// ---- Tambah kostum (admin). $file = $_FILES['gambar'] (boleh kosong) ----
function tambah_kostum($pdo, $d, $file = null) {
    $data = siapkan_data_kostum($pdo, $d, true);
    // Stok per ukuran wajib diisi (minimal satu ukuran)
    $stok_map = siapkan_stok_ukuran($d['stok_ukuran'] ?? null);

    // Kode kostum: pakai input admin, atau dibuat otomatis
    $kode = strtoupper(trim($d['kode_kostum'] ?? ''));
    if ($kode === '') {
        // Contoh hasil: KST-3F9A1
        $kode = 'KST-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }
    $cek = $pdo->prepare("SELECT id FROM kostum WHERE kode_kostum = ?");
    $cek->execute([$kode]);
    if ($cek->fetch()) throw new ValidasiException("Kode kostum '$kode' sudah dipakai.");

    $data['kode_kostum'] = $kode;
    // Simpan foto utama (null kalau admin tidak memilih foto)
    $data['gambar']      = simpan_upload($file, FOLDER_GAMBAR_KOSTUM, 'kostum');
    // Nilai bawaan kalau admin tidak mengisi deposit
    $data += ['deposit_per_hari' => 0];

    // Data kostum dan stok per ukuran disimpan dalam satu transaksi: berhasil semua atau batal semua
    $pdo->beginTransaction();
    try {
        // Susun query INSERT secara otomatis dari kolom yang ada: INSERT INTO kostum (kolom...) VALUES (?, ?, ...)
        $kolom = implode(', ', array_keys($data));
        $tanda = implode(', ', array_fill(0, count($data), '?'));
        $stmt  = $pdo->prepare("INSERT INTO kostum ($kolom) VALUES ($tanda)");
        $stmt->execute(array_values($data));
        $baru = (int) $pdo->lastInsertId();

        simpan_stok_ukuran($pdo, $baru, $stok_map);   // simpan stok tiap ukuran
        $pdo->commit();
        return $baru;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ---- Ubah kostum (admin): hanya kolom yang dikirim yang diubah ----
function ubah_kostum($pdo, $id, $d, $file = null) {
    // Ambil data lama (terutama nama file foto utama yang sekarang)
    $cek = $pdo->prepare("SELECT id, gambar FROM kostum WHERE id = ?");
    $cek->execute([$id]);
    $lama = $cek->fetch();
    if (!$lama) throw new ValidasiException('Kostum tidak ditemukan.');

    $data = siapkan_data_kostum($pdo, $d, false);
    // Stok per ukuran hanya diproses kalau dikirim (tombol Aktif/Nonaktif di daftar kostum tidak mengirimnya)
    $stok_map = array_key_exists('stok_ukuran', $d) ? siapkan_stok_ukuran($d['stok_ukuran']) : null;
    // Kalau admin memilih foto utama baru, simpan filenya
    $gambar_baru = simpan_upload($file, FOLDER_GAMBAR_KOSTUM, 'kostum');
    if ($gambar_baru) $data['gambar'] = $gambar_baru;
    // Tidak ada yang berubah
    if (!$data && $stok_map === null) throw new ValidasiException('Tidak ada data yang diubah.');

    $pdo->beginTransaction();   // data kostum dan stok ukuran diperbarui bersamaan
    try {
        if ($data) {
            // Susun bagian SET otomatis: 'nama_kostum = ?, harga_per_hari = ?, ...'
            $set  = implode(', ', array_map(function ($k) { return "$k = ?"; }, array_keys($data)));
            $stmt = $pdo->prepare("UPDATE kostum SET $set WHERE id = ?");
            $stmt->execute(array_merge(array_values($data), [$id]));
        }
        if ($stok_map !== null) {
            simpan_stok_ukuran($pdo, $id, $stok_map);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    // Kalau foto utama diganti, file foto lama yang hasil upload ikut dibersihkan
    if ($gambar_baru) {
        hapus_file_upload($lama['gambar']);
    }
}

// ---- Hapus kostum (admin) ----
// Kalau kostum sudah pernah disewa, tidak dihapus supaya riwayat aman,
// cukup dinonaktifkan. Mengembalikan 'dihapus' atau 'dinonaktifkan'.
function hapus_kostum($pdo, $id) {
    // Apakah kostum ini pernah disewa?
    $cek = $pdo->prepare("SELECT COUNT(*) FROM detail_penyewaan WHERE kostum_id = ?");
    $cek->execute([$id]);
    if ($cek->fetchColumn() > 0) {
        // Pernah disewa: jangan dihapus (riwayat bisa rusak), cukup disembunyikan
        $stmt = $pdo->prepare("UPDATE kostum SET status = 'nonaktif' WHERE id = ?");
        $stmt->execute([$id]);
        return 'dinonaktifkan';
    }
    // Catat dulu nama file fotonya, supaya bisa dibersihkan setelah datanya dihapus
    $f = $pdo->prepare("SELECT gambar AS file FROM kostum WHERE id = ?
                        UNION SELECT file FROM kostum_foto WHERE kostum_id = ?");
    $f->execute([$id, $id]);
    $berkas = $f->fetchAll(PDO::FETCH_COLUMN);

    $stmt = $pdo->prepare("DELETE FROM kostum WHERE id = ?");   // foto detail ikut terhapus otomatis (ON DELETE CASCADE)
    $stmt->execute([$id]);
    foreach ($berkas as $nama) {
        hapus_file_upload($nama);
    }
    return 'dihapus';
}

// ============================================================
// FUNGSI TAMBAHAN UNTUK FRONTEND
// ============================================================

// ---- Kostum yang dikelompokkan per kategori (untuk halaman utama) ----
// Hasilnya: daftar kategori, dan di tiap kategori ada kunci 'kostum'
// yang berisi maksimal $batas kostum (bawaan 7).
// Butuh backend/kategori.php sudah dimuat.
function get_kostum_per_kategori($pdo, $batas = 7) {
    $hasil = [];
    foreach (get_semua_kategori($pdo) as $kt) {
        // Ambil kostum milik kategori ini saja
        $daftar = get_daftar_kostum($pdo, ['kategori_id' => $kt['id']]);
        $kt['kostum'] = array_slice($daftar, 0, $batas);   // ambil $batas data pertama
        $hasil[] = $kt;
    }
    return $hasil;
}

// ---- Kostum lain di kategori yang sama (bagian "Kostum serupa" di halaman detail) ----
function get_kostum_serupa($pdo, $kostum_id, $kategori_id, $batas = 4) {
    // Semua kostum di kategori yang sama
    $semua = get_daftar_kostum($pdo, ['kategori_id' => $kategori_id]);
    // buang kostum yang sedang dilihat
    $lain = array_filter($semua, function ($k) use ($kostum_id) {
        return (int) $k['id'] !== (int) $kostum_id;
    });
    return array_slice(array_values($lain), 0, $batas);
}

// ---- Admin: tambah foto detail ke sebuah kostum ----
// $file = $_FILES['foto']. Foto disimpan di assets/img/kostum/
function tambah_foto_kostum($pdo, $kostum_id, $file, $keterangan = null) {
    $cek = $pdo->prepare("SELECT id FROM kostum WHERE id = ?");
    $cek->execute([$kostum_id]);
    if (!$cek->fetch()) {
        throw new ValidasiException('Kostum tidak ditemukan.');
    }
    $nama_file = simpan_upload($file, FOLDER_GAMBAR_KOSTUM, 'foto');
    if (!$nama_file) {
        throw new ValidasiException('File foto wajib diupload.');
    }

    // urutan baru = urutan terakhir + 1 (foto baru tampil paling akhir)
    // Foto baru diletakkan setelah foto terakhir
    $q = $pdo->prepare("SELECT COALESCE(MAX(urutan), 0) + 1 FROM kostum_foto WHERE kostum_id = ?");
    $q->execute([$kostum_id]);
    $urutan = (int) $q->fetchColumn();

    // Simpan data foto detail ke database
    $ins = $pdo->prepare("INSERT INTO kostum_foto (kostum_id, file, keterangan, urutan) VALUES (?, ?, ?, ?)");
    $ins->execute([$kostum_id, $nama_file, trim($keterangan ?? '') ?: null, $urutan]);
    return (int) $pdo->lastInsertId();
}

// ---- Admin: hapus satu foto detail ----
function hapus_foto_kostum($pdo, $foto_id) {
    $q = $pdo->prepare("SELECT file FROM kostum_foto WHERE id = ?");
    $q->execute([$foto_id]);
    $file = $q->fetchColumn();
    if ($file === false) {
        throw new ValidasiException('Foto tidak ditemukan.');
    }
    $stmt = $pdo->prepare("DELETE FROM kostum_foto WHERE id = ?");
    $stmt->execute([$foto_id]);
    hapus_file_upload($file);   // hapus file-nya juga (hanya kalau hasil upload)
}

// ---- Admin: ubah tulisan keterangan di bawah foto detail ----
function ubah_keterangan_foto($pdo, $foto_id, $keterangan) {
    $stmt = $pdo->prepare("UPDATE kostum_foto SET keterangan = ? WHERE id = ?");
    $stmt->execute([trim($keterangan) ?: null, $foto_id]);
}

// ---- Hapus file foto dari folder, TAPI hanya kalau itu hasil upload lewat panel admin ----
// Foto hasil upload bernama acak seperti "kostum-1a2b3c4d5e6f.jpg" di folder utama.
// Foto yang kamu taruh sendiri (misalnya ani-01/cover.svg) tidak akan pernah ikut terhapus.
function hapus_file_upload($nama) {
    if ($nama && preg_match('/^(kostum|foto)-[0-9a-f]{12}\.(jpg|png|webp)$/', $nama)) {
        $path = FOLDER_GAMBAR_KOSTUM . $nama;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
