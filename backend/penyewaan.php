<?php
// ============================================================
// BACKEND PENYEWAAN (inti sistem rental)
//
// Alur status:
//   menunggu_pembayaran -> dipesan -> disewa -> dikembalikan
//   (bisa dibatalkan selama belum disewa)
// ============================================================

// ---- Pelanggan membuat pesanan ----
// $d = [
//   'tgl_sewa'    => '2026-12-10',
//   'tgl_kembali' => '2026-12-12',
//   'catatan'     => '...',
//   'items'       => [ ['kostum_id'=>1, 'ukuran'=>'M', 'jumlah'=>1], ... ]
// ]
function buat_penyewaan($pdo, $user_id, $d) {
    // Ambil data pesanan dari form / API
    $tgl_sewa    = $d['tgl_sewa'] ?? '';
    $tgl_kembali = $d['tgl_kembali'] ?? '';
    $items       = $d['items'] ?? [];

    // ---- Validasi tanggal ----
    // Aturan 1: format tanggal harus benar
    if (!valid_tanggal($tgl_sewa) || !valid_tanggal($tgl_kembali)) {
        throw new ValidasiException('Tanggal harus berformat YYYY-MM-DD.');
    }
    // Aturan 2: tidak boleh memesan untuk tanggal yang sudah lewat
    if ($tgl_sewa < date('Y-m-d')) {
        throw new ValidasiException('Tanggal sewa tidak boleh sebelum hari ini.');
    }
    // Aturan 3: tanggal kembali tidak boleh sebelum tanggal sewa
    if ($tgl_kembali < $tgl_sewa) {
        throw new ValidasiException('Tanggal kembali tidak boleh sebelum tanggal sewa.');
    }
    // Lama sewa dalam hari (hari pertama dan terakhir dihitung)
    $durasi = hitung_durasi($tgl_sewa, $tgl_kembali);
    // Aturan 4: lama sewa dibatasi (diatur di includes/app.php)
    if ($durasi > MAKS_HARI_SEWA) {
        throw new ValidasiException('Lama sewa maksimal ' . MAKS_HARI_SEWA . ' hari.');
    }
    // Aturan 5: minimal satu kostum
    if (!is_array($items) || count($items) === 0) {
        throw new ValidasiException('Pilih minimal satu kostum.');
    }

    // Semua langkah di bawah dibungkus TRANSAKSI:
    // kalau satu langkah gagal, semua perubahan dibatalkan.
    // Mulai transaksi. Kalau ada satu langkah gagal, semuanya dibatalkan (rollBack) sehingga data tidak setengah-setengah
    $pdo->beginTransaction();
    try {
        // Penghitung total biaya, diisi di dalam loop kostum di bawah
        $total_sewa = 0;
        $total_deposit = 0;
        $baris = [];
        $sudah_dipesan = [];   // jumlah per kostum + ukuran dalam pesanan ini (kalau kostum dan ukuran yang sama ditulis 2x)

        // Periksa kostum satu per satu
        foreach ($items as $item) {
            $kid    = (int) ($item['kostum_id'] ?? 0);
            $jumlah = (int) ($item['jumlah'] ?? 1);
            $ukuran = strtoupper(trim($item['ukuran'] ?? ''));
            if ($jumlah < 1) {
                throw new ValidasiException('Jumlah kostum minimal 1.');
            }

            // Kunci baris kostum agar dua pesanan bersamaan tidak berebut stok
            $stmt = $pdo->prepare("SELECT * FROM kostum WHERE id = ? FOR UPDATE");
            $stmt->execute([$kid]);
            $k = $stmt->fetch();
            // Kostum harus ada dan aktif
            if (!$k || $k['status'] !== 'aktif') {
                throw new ValidasiException('Kostum tidak ditemukan atau sedang tidak disewakan.');
            }

            // Kunci juga baris stok ukuran yang dipilih. Kalau barisnya tidak ada, berarti ukuran itu tidak dijual
            $su = $pdo->prepare("SELECT stok FROM kostum_ukuran WHERE kostum_id = ? AND ukuran = ? FOR UPDATE");
            $su->execute([$kid, $ukuran]);
            if ($su->fetchColumn() === false) {
                $daftar = array_column(get_stok_ukuran($pdo, $kid), 'ukuran');   // ukuran yang memang ada
                throw new ValidasiException("Ukuran '$ukuran' tidak tersedia untuk {$k['nama_kostum']} (tersedia: " . implode(', ', $daftar) . ").");
            }

            // Stok tersisa UNTUK UKURAN INI pada tanggal tersebut
            // (setelah dikurangi pesanan lain yang bentrok dan pesanan ini sendiri)
            $kunci = $kid . '|' . $ukuran;
            $sisa = hitung_stok_tersedia($pdo, $kid, $ukuran, $tgl_sewa, $tgl_kembali) - ($sudah_dipesan[$kunci] ?? 0);
            // Jumlah yang diminta tidak boleh melebihi stok tersisa
            if ($jumlah > $sisa) {
                throw new ValidasiException("Stok {$k['nama_kostum']} ukuran $ukuran tidak cukup pada tanggal tersebut (sisa: " . max(0, $sisa) . ").");
            }
            $sudah_dipesan[$kunci] = ($sudah_dipesan[$kunci] ?? 0) + $jumlah;

            // Subtotal sewa = harga per hari x jumlah x lama sewa
            $subtotal = $k['harga_per_hari'] * $jumlah * $durasi;
            // DEPOSIT mengikuti lama sewa: deposit per hari x jumlah x lama sewa
            $dep_subtotal = $k['deposit_per_hari'] * $jumlah * $durasi;

            $total_sewa    += $subtotal;
            $total_deposit += $dep_subtotal;
            $baris[] = [$kid, $ukuran, $jumlah, $k['harga_per_hari'], $k['deposit_per_hari'], $dep_subtotal, $subtotal];
        }

        // ---- Simpan data pesanan ----
        // Kode pesanan unik, contoh INV-20261201-7F3A9
        $kode = buat_kode('INV');
        $stmt = $pdo->prepare(
            "INSERT INTO penyewaan (kode_sewa, user_id, tgl_sewa, tgl_kembali, durasi_hari, total_sewa, total_deposit, catatan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$kode, $user_id, $tgl_sewa, $tgl_kembali, $durasi,
                        $total_sewa, $total_deposit, trim($d['catatan'] ?? '') ?: null]);
        // Nomor pesanan yang baru dibuat, dipakai untuk menyimpan rincian kostum
        $penyewaan_id = (int) $pdo->lastInsertId();

        // ---- Simpan rincian kostum ----
        // Simpan rincian tiap kostum. Harga dan deposit disalin agar riwayat tidak berubah kalau data kostum diubah nanti
        $det = $pdo->prepare(
            "INSERT INTO detail_penyewaan (penyewaan_id, kostum_id, ukuran, jumlah, harga_satuan, deposit_per_hari, deposit_subtotal, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($baris as $b) {
            $det->execute(array_merge([$penyewaan_id], $b));
        }

        // Semua langkah berhasil: simpan permanen
        $pdo->commit();
        return [
            'id'            => $penyewaan_id,
            'kode_sewa'     => $kode,
            'durasi_hari'   => $durasi,
            'total_sewa'    => $total_sewa,
            'total_deposit' => $total_deposit,
            'total_bayar'   => $total_sewa + $total_deposit,
            'status'        => 'menunggu_pembayaran',
        ];
    } catch (Throwable $e) {
        // Ada yang gagal: batalkan semua perubahan, lalu lempar ulang error-nya
        $pdo->rollBack();
        throw $e;
    }
}

// ---- Rincian kostum dalam satu pesanan ----
function get_item_penyewaan($pdo, $penyewaan_id) {
    $stmt = $pdo->prepare(
        "SELECT d.kostum_id, k.nama_kostum, k.kode_kostum, k.gambar,
                d.ukuran, d.jumlah, d.harga_satuan, d.deposit_per_hari, d.deposit_subtotal, d.subtotal
         FROM detail_penyewaan d JOIN kostum k ON k.id = d.kostum_id
         WHERE d.penyewaan_id = ?"
    );
    $stmt->execute([$penyewaan_id]);
    return $stmt->fetchAll();
}

// ---- Satu pesanan lengkap (item + pembayaran). Null kalau tidak ada. ----
function get_detail_penyewaan($pdo, $id) {
    $stmt = $pdo->prepare(
        "SELECT p.*, u.nama_lengkap, u.no_hp
         FROM penyewaan p JOIN users u ON u.id = p.user_id WHERE p.id = ?"
    );
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if (!$p) return null;

    // Total bayar = biaya sewa + deposit
    $p['total_bayar'] = $p['total_sewa'] + $p['total_deposit'];
    // Sertakan daftar kostum dalam pesanan
    $p['items'] = get_item_penyewaan($pdo, $id);

    // Sertakan juga riwayat pembayaran pesanan ini
    $b = $pdo->prepare("SELECT id, metode, jumlah, bukti_bayar, status, catatan_admin, created_at, dikonfirmasi_at
                        FROM pembayaran WHERE penyewaan_id = ? ORDER BY id");
    $b->execute([$id]);
    $p['pembayaran'] = $b->fetchAll();
    return $p;
}

// ---- Riwayat pesanan milik satu pelanggan ----
function get_penyewaan_user($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT id FROM penyewaan WHERE user_id = ? ORDER BY id DESC");
    $stmt->execute([$user_id]);
    $hasil = [];
    // Ambil nomor semua pesanan milik user, lalu muat detail masing-masing
    foreach ($stmt->fetchAll() as $baris) {
        $hasil[] = get_detail_penyewaan($pdo, $baris['id']);
    }
    return $hasil;
}

// ---- Semua pesanan (admin), boleh difilter status ----
function get_semua_penyewaan($pdo, $status = null) {
    $sql = "SELECT p.id, p.kode_sewa, u.nama_lengkap, p.tgl_sewa, p.tgl_kembali, p.tgl_kembali_aktual,
                   p.durasi_hari, p.total_sewa, p.total_deposit, p.denda, p.status, p.created_at
            FROM penyewaan p JOIN users u ON u.id = p.user_id";
    $params = [];
    // Filter status hanya dipasang kalau admin memilih status tertentu
    if ($status) {
        $sql .= " WHERE p.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY p.id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ---- Batalkan pesanan ----
// Pelanggan: hanya pesanan miliknya yang masih "menunggu_pembayaran".
// Admin    : pesanan "menunggu_pembayaran" atau "dipesan".
function batalkan_penyewaan($pdo, $id, $user_id, $admin = false) {
    $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    // Pesanan harus ada. Pelanggan hanya boleh membatalkan pesanan miliknya sendiri
    if (!$p || (!$admin && (int) $p['user_id'] !== (int) $user_id)) {
        throw new ValidasiException('Pesanan tidak ditemukan.');
    }
    // Pelanggan hanya boleh membatalkan sebelum bayar; admin juga boleh setelah dipesan
    $boleh = $admin ? ['menunggu_pembayaran', 'dipesan'] : ['menunggu_pembayaran'];
    if (!in_array($p['status'], $boleh, true)) {
        throw new ValidasiException('Pesanan dengan status "' . $p['status'] . '" tidak bisa dibatalkan.');
    }
    $upd = $pdo->prepare("UPDATE penyewaan SET status = 'dibatalkan' WHERE id = ?");
    $upd->execute([$id]);
}

// ---- Admin: kostum diserahkan ke pelanggan (dipesan -> disewa) ----
function serahkan_kostum($pdo, $id) {
    $stmt = $pdo->prepare("SELECT status FROM penyewaan WHERE id = ?");
    $stmt->execute([$id]);
    $status = $stmt->fetchColumn();
    // Penyerahan hanya boleh untuk pesanan yang sudah dibayar (status 'dipesan')
    if ($status !== 'dipesan') {
        throw new ValidasiException('Hanya pesanan berstatus "dipesan" (sudah dibayar) yang bisa diserahkan.');
    }
    $upd = $pdo->prepare("UPDATE penyewaan SET status = 'disewa' WHERE id = ?");
    $upd->execute([$id]);
}

// ---- Admin: kostum dikembalikan (disewa -> dikembalikan) + hitung denda ----
// Denda = hari telat x DENDA_PER_HARI x jumlah semua kostum dalam pesanan
function kembalikan_kostum($pdo, $id, $tgl_aktual = null) {
    // Kalau tanggal tidak diisi, dipakai hari ini
    $tgl_aktual = $tgl_aktual ?: date('Y-m-d');
    if (!valid_tanggal($tgl_aktual)) {
        throw new ValidasiException('Tanggal kembali harus berformat YYYY-MM-DD.');
    }

    $stmt = $pdo->prepare("SELECT * FROM penyewaan WHERE id = ?");
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    // Hanya pesanan yang sedang disewa yang bisa dikembalikan
    if (!$p || $p['status'] !== 'disewa') {
        throw new ValidasiException('Hanya pesanan berstatus "disewa" yang bisa dikembalikan.');
    }

    // Hitung keterlambatan: selisih hari antara tanggal kembali seharusnya dan kenyataannya
    $hari_telat = 0;
    if ($tgl_aktual > $p['tgl_kembali']) {
        $hari_telat = (new DateTime($p['tgl_kembali']))->diff(new DateTime($tgl_aktual))->days;
    }
    // Total unit kostum dalam pesanan (denda dihitung per unit)
    $q = $pdo->prepare("SELECT SUM(jumlah) FROM detail_penyewaan WHERE penyewaan_id = ?");
    $q->execute([$id]);
    $total_unit = (int) $q->fetchColumn();
    // Denda = hari telat x tarif denda per hari x jumlah kostum
    $denda = $hari_telat * DENDA_PER_HARI * $total_unit;

    $upd = $pdo->prepare(
        "UPDATE penyewaan SET status = 'dikembalikan', tgl_kembali_aktual = ?, denda = ? WHERE id = ?"
    );
    $upd->execute([$tgl_aktual, $denda, $id]);

    // Deposit dipakai untuk menutup denda dulu; sisanya dikembalikan ke pelanggan
    return [
        'hari_telat'          => $hari_telat,
        'denda'               => $denda,
        'deposit_dikembalikan' => max(0, $p['total_deposit'] - $denda),
        'kekurangan_denda'    => max(0, $denda - $p['total_deposit']),
    ];
}
