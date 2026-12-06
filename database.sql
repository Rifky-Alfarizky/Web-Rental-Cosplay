-- DATABASE CosRent (Rental Cosplay) - Milestone Frontend
-- Cara pakai: Laragon -> Terminal -> mysql -u root < database.sql
--             atau HeidiSQL -> File -> Run SQL file
-- PERHATIAN: file ini menghapus tabel lama lalu membuatnya ulang
--            (semua data lama akan hilang, aman dipakai untuk reset).
-- ============================================================
CREATE DATABASE IF NOT EXISTS rental_cosplay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rental_cosplay;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ulasan, pembayaran, detail_penyewaan, penyewaan, kostum_foto, kostum_ukuran, kostum, kategori, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. USERS : data akun (admin & pelanggan)
-- ============================================================
CREATE TABLE users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap   VARCHAR(100) NOT NULL,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    email          VARCHAR(100) NOT NULL UNIQUE,
    no_hp          VARCHAR(20)  NULL,
    alamat         TEXT         NULL,
    password       VARCHAR(255) NOT NULL,                       -- disimpan sebagai hash
    role           ENUM('admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
    remember_token VARCHAR(64)  NULL,                           -- fitur "Ingat saya"
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 2. KATEGORI : pengelompokan kostum (Anime, Game, Tokusatsu, Vtuber, Vocaloid)
--    kolom "warna" dipakai frontend sebagai warna tema tiap kategori
-- ============================================================
CREATE TABLE kategori (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(50) NOT NULL UNIQUE,
    deskripsi     VARCHAR(255) NULL,
    warna         VARCHAR(7)  NOT NULL DEFAULT '#7c3aed'
);

-- ============================================================
-- 3. KOSTUM : data kostum yang disewakan
-- ============================================================
CREATE TABLE kostum (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode_kostum     VARCHAR(20)  NOT NULL UNIQUE,
    kategori_id     INT          NOT NULL,
    nama_kostum     VARCHAR(100) NOT NULL,
    asal_karakter   VARCHAR(100) NULL,
    deskripsi       TEXT         NULL,
    bahan           VARCHAR(1500) NULL,                          -- bahan kostum (ditampilkan di halaman detail)
    kelengkapan     VARCHAR(1500) NULL,                          -- isi paket sewa (ditampilkan di halaman detail)
    harga_per_hari  INT          NOT NULL,
    deposit_per_hari INT         NOT NULL DEFAULT 0,            -- uang jaminan PER HARI sewa. Deposit total = deposit_per_hari x jumlah x lama sewa
    gambar          VARCHAR(255) NULL,                          -- FOTO UTAMA (cover), path di dalam assets/img/kostum/
    status          ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id)
);

-- ============================================================
-- 3a. KOSTUM_UKURAN : STOK PER UKURAN
--     Satu baris = satu ukuran milik satu kostum, lengkap dengan jumlah stoknya.
--     Contoh: kostum 1 ukuran S stok 1, M stok 2, L stok 3, XL stok 2.
--     Daftar ukuran dan total stok sebuah kostum dihitung dari tabel ini.
-- ============================================================
CREATE TABLE kostum_ukuran (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    kostum_id INT         NOT NULL,
    ukuran    VARCHAR(10) NOT NULL,                              -- XS, S, M, L, XL, XXL, atau ALL
    stok      INT         NOT NULL DEFAULT 0,                    -- jumlah unit untuk ukuran ini
    UNIQUE KEY satu_ukuran (kostum_id, ukuran),                  -- satu kostum tidak boleh punya ukuran yang sama dua kali
    FOREIGN KEY (kostum_id) REFERENCES kostum(id) ON DELETE CASCADE
);

-- ============================================================
-- 3b. KOSTUM_FOTO : foto-foto detail tiap kostum (tampil di halaman detail.php)
--     Satu kostum bisa punya banyak foto: depan, belakang, aksesori, bahan, dst.
-- ============================================================
CREATE TABLE kostum_foto (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    kostum_id  INT          NOT NULL,
    file       VARCHAR(255) NOT NULL,                           -- path di dalam assets/img/kostum/
    keterangan VARCHAR(100) NULL,                               -- teks di bawah foto
    urutan     INT          NOT NULL DEFAULT 0,                 -- angka kecil tampil lebih dulu
    FOREIGN KEY (kostum_id) REFERENCES kostum(id) ON DELETE CASCADE
);

-- ============================================================
-- 4. PENYEWAAN : data transaksi (satu baris = satu pesanan)
--    status: menunggu_pembayaran -> dipesan -> disewa -> dikembalikan
--            (atau dibatalkan)
-- ============================================================
CREATE TABLE penyewaan (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    kode_sewa          VARCHAR(30) NOT NULL UNIQUE,
    user_id            INT  NOT NULL,
    tgl_sewa           DATE NOT NULL,
    tgl_kembali        DATE NOT NULL,                           -- rencana tanggal kembali
    tgl_kembali_aktual DATE NULL,                               -- tanggal kostum benar-benar dikembalikan
    durasi_hari        INT  NOT NULL,
    total_sewa         INT  NOT NULL,
    total_deposit      INT  NOT NULL DEFAULT 0,
    denda              INT  NOT NULL DEFAULT 0,
    status             ENUM('menunggu_pembayaran','dipesan','disewa','dikembalikan','dibatalkan')
                       NOT NULL DEFAULT 'menunggu_pembayaran',
    catatan            TEXT NULL,
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- 5. DETAIL_PENYEWAAN : kostum apa saja dalam satu pesanan
--    harga disalin (snapshot) agar laporan lama tidak berubah
--    walaupun harga kostum nanti diubah.
-- ============================================================
CREATE TABLE detail_penyewaan (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    penyewaan_id   INT NOT NULL,
    kostum_id      INT NOT NULL,
    ukuran         VARCHAR(10) NOT NULL,
    jumlah         INT NOT NULL DEFAULT 1,
    harga_satuan   INT NOT NULL,                                -- harga per hari saat dipesan
    deposit_per_hari INT NOT NULL DEFAULT 0,                   -- deposit per hari saat dipesan (disalin dari kostum)
    deposit_subtotal INT NOT NULL DEFAULT 0,                   -- deposit_per_hari x jumlah x lama sewa
    subtotal       INT NOT NULL,                                -- harga_satuan x jumlah x durasi
    FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(id) ON DELETE CASCADE,
    FOREIGN KEY (kostum_id)    REFERENCES kostum(id)
);

-- ============================================================
-- 6. PEMBAYARAN : bukti bayar yang dikirim pelanggan
-- ============================================================
CREATE TABLE pembayaran (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    penyewaan_id    INT NOT NULL,
    metode          ENUM('transfer_bank','qris','tunai') NOT NULL,
    jumlah          INT NOT NULL,
    bukti_bayar     VARCHAR(255) NULL,                          -- nama file di uploads/bukti/
    status          ENUM('menunggu_konfirmasi','dikonfirmasi','ditolak') NOT NULL DEFAULT 'menunggu_konfirmasi',
    catatan_admin   VARCHAR(255) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dikonfirmasi_at DATETIME NULL,
    FOREIGN KEY (penyewaan_id) REFERENCES penyewaan(id) ON DELETE CASCADE
);

-- ============================================================
-- 7. ULASAN : rating dan komentar pelanggan (satu user satu ulasan per kostum)
-- ============================================================
CREATE TABLE ulasan (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    kostum_id  INT NOT NULL,
    rating     TINYINT NOT NULL,                                -- 1 sampai 5
    komentar   VARCHAR(500) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY satu_ulasan (user_id, kostum_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)  ON DELETE CASCADE,
    FOREIGN KEY (kostum_id) REFERENCES kostum(id) ON DELETE CASCADE
);

-- ============================================================
-- DATA AWAL (contoh) - untuk demo dan pengujian
-- Akun demo:  admin / admin123   |  budi / user123  |  sari / user123
-- ============================================================
INSERT INTO users (id, nama_lengkap, username, email, no_hp, alamat, password, role) VALUES
(1, 'Administrator CosRent', 'admin', 'admin@cosrent.test', '081200000001', 'Pontianak, Kalimantan Barat',
    '$6$abcdefgh12345678$oe78W5PoJ4WK7kX/A.71hTE/fuhxWqz5lPnydIl5o/rKZhLtI1/mtrKC56hMkcFSZZ4.hrK.UuDBLfbP5oph3.', 'admin'),
(2, 'Budi Santoso', 'budi', 'budi@contoh.test', '081200000002', 'Jl. Ahmad Yani, Pontianak',
    '$6$zyxwvuts87654321$s07U.B7naun3e607Vdyady2RIlPCnn9flgyj7vZxQdEzn8KyUDXIXooo05ZYDBsfFTTFTyJ.0L03aBLyy7TML1', 'pelanggan'),
(3, 'Sari Wulandari', 'sari', 'sari@contoh.test', '081200000003', 'Jl. Tanjungpura, Pontianak',
    '$6$zyxwvuts87654321$s07U.B7naun3e607Vdyady2RIlPCnn9flgyj7vZxQdEzn8KyUDXIXooo05ZYDBsfFTTFTyJ.0L03aBLyy7TML1', 'pelanggan');

INSERT INTO kategori (id, nama_kategori, deskripsi, warna) VALUES
(1, 'Anime', 'Kostum karakter bergaya anime dan manga', '#ec4899'),
(2, 'Game', 'Kostum bertema karakter video game', '#10b981'),
(3, 'Tokusatsu', 'Kostum pahlawan bertopeng dan armor bergaya tokusatsu', '#ef4444'),
(4, 'Vtuber', 'Kostum idol virtual dan streamer bergaya vtuber', '#8b5cf6'),
(5, 'Vocaloid', 'Kostum penyanyi virtual bergaya vocaloid', '#06b6d4');

-- 35 kostum: 7 per kategori. Foto utama = <kode>/cover.svg
INSERT INTO kostum (id, kode_kostum, kategori_id, nama_kostum, asal_karakter, deskripsi, bahan, kelengkapan, harga_per_hari, deposit_per_hari, gambar) VALUES
(1, 'ANI-01', 1, 'Fern Fullset (Kostum + Wig + Jepit Kupu)', 'Frieren: Beyond Journeys End', 'Kostum karakter Fern dari anime Frieren: Beyond Journeys End dengan jubah hitam panjang berhoodie, gaun putih berlipit, wig ungu lurus berponi dengan helai depan panjang, serta jepit rambut kupu-kupu perak.', 'Kain Twill / Uniform Cloth, Katun Polyester, Lapisan Furing, Resin / Logam (Jepit), Serat Sintetis Tahan Panas (Wig)', 'Jubah luar hitam berhoodie, Gaun dalaman putih panjang, Kain penutup/syal hitam, Wig ungu panjang lurus dengan dua helai poni depan, Jepit rambut kupu-kupu warna perak', 90000, 25000, 'ani-01/Fern.webp'),
(2, 'ANI-02', 1, 'Alisa Mikhailovna Kujou (Kostum + Wig)', 'Alya Sometimes Hides Her Feelings in Russian', 'Kostum seragam sekolah bergaya anime bernuansa abu-abu muda, navy gelap, dan putih dengan pita merah besar serta rok lipit berlis putih, dilengkapi wig panjang lurus lavender-putih dengan ahoge.', 'Kain Uniform Cloth / Twill, Katun Polyester, Pita Satin, Serat Sintetis Tahan Panas (Wig)', 'Blazer abu-abu lengan panjang, Atasan kemeja putih & vest navy menyatu, Rok lipit navy berlis putih, Pita merah besar, Wig panjang lurus lavender-putih dengan ahoge', 85000, 25000, 'ani-02/sg-11134201-825a3-mrabu509am820e@resize_w900_nl.webp'),
(3, 'ANI-03', 1, 'Violet Evergarden Fullset (Kostum + Wig)', 'Violet Evergarden', 'Kostum Violet Evergarden dengan jaket pendek biru tua beraksen renda putih, gaun putih berpola garis gelap, bros permata hijau berbingkai emas, dan wig pirang cepol dua kepang.', 'Kain Satin & Uniform Cloth, Renda Katun, Aksen Kulit Sintetis & Logam, Serat Sintetis Tahan Panas (Wig)', 'Jaket pendek biru tua, Gaun terusan putih bermotif garis, Bros permata hijau di dada, Sabuk/aksen pinggang, Wig pirang dengan dua kepang sanggul di belakang', 110000, 30000, 'ani-03/Violet Evargarden.jpg'),
(4, 'ANI-04', 1, 'Ai Hoshino Idol Fullset (Kostum + Wig)', 'Oshi no Ko', 'Kostum idol Ai Hoshino dari Oshi no Ko bernuansa pink cerah, kuning, dan hitam dengan obi lebar, rok bertumpuk transparan, sarung tangan pink beraksen mengilap, serta wig ungu tua twintail dengan highlight ungu muda.', 'Kain Satin, Organza / Tulle Transparan, Kain Spandex & Kulit Mengilap, Serat Sintetis Tahan Panas (Wig)', 'Dress idol pink-kuning beraksen hati, Obi/ban pinggang hitam, Rok rumbai bertumpuk pink & kuning, Sarung tangan pink dengan manset mengilap, Wig twintail ungu tua dengan highlight ungu muda', 105000, 30000, 'ani-04/Ai cosplay.webp'),
(5, 'ANI-05', 1, 'Krul Tepes Fullset (Kostum + Wig)', 'Seraph of the End (Owari no Seraph)', 'Kostum karakter Krul Tepes dari anime Seraph of the End bernuansa hitam, merah, dan putih dengan kancing emas, pita merah di leher, serta lengan panjang mengembang beraksen renda putih. Paket sudah termasuk set kostum dan wig panjang pink dengan tanduk/sayap hitam.', 'Kain Satin & Uniform Cloth, Kain Furing Merah, Pita Satin & Renda Katun, Resin / Foam (Tanduk/Sayap), Serat Sintetis Tahan Panas (Wig)', 'Dress/atasan hitam berkancing emas & pita merah, Rok lipit putih-hitam dengan celana bloomer, Jubah/ekor belakang hitam berlapis merah, Manset lengan panjang berenda, Wig pink panjang dengan aksesori tanduk/sayap hitam', 110000, 30000, 'ani-05/cre _ Phiry.webp'),
(6, 'ANI-06', 1, 'Yuki Suou (Kostum + Wig)', 'Alya Sometimes Hides Her Feelings in Russian', 'Kostum seragam sekolah bergaya anime bernuansa abu-abu muda, navy gelap, dan putih dengan pita merah besar serta rok lipit berlis putih, dilengkapi wig panjang cokelat lurus berponi.', 'Kain Uniform Cloth / Twill, Katun Polyester, Pita Satin, Serat Sintetis Tahan Panas (Wig)', 'Blazer abu-abu lengan panjang, Atasan kemeja putih & vest navy menyatu, Rok lipit navy berlis putih, Pita merah besar, Wig panjang lurus cokelat berponi', 85000, 25000, 'ani-06/Save=Follow.webp'),
(7, 'ANI-07', 1, 'Vladilena Milize (Lena) Fullset (Kostum + Wig)', '86: Eighty-Six', 'Kostum seragam perwira hitam-putih Vladilena Milize dari anime 86: Eighty-Six dengan aksen bordir emas, ban lengan bergaris, ikat pinggang putih, serta wig panjang perak-biru muda dengan ahoge.', 'Kain Uniform Cloth / Twill, Katun Polyester, Bordir & Aksen Emas, Kulit Sintetis (Ikat Pinggang & Tas), Serat Sintetis Tahan Panas (Wig)', 'Jaket/blazer pendek hitam beraksen emas, Kemeja & rok putih berpadu mantel hitam, Ban lengan & ikat pinggang dengan pouch, Wig panjang perak-biru pucat dengan ahoge', 115000, 30000, 'ani-07/download.webp'),
(8, 'GAM-01', 2, 'Sparkle Fullset (Kostum + Wig + Topeng)', 'Honkai: Star Rail', 'Kostum karakter Sparkle dari Honkai: Star Rail bernuansa merah, hitam, dan merah muda dengan motif bunga serta aksen emas. Paket sudah termasuk set kostum, wig twintail hitam bergradasi merah tua, dan topeng rubah merah-putih.', 'Kain Satin & Jacquard Bermotif, Kain Tulle / Organza Transparan, Pita & Aksen Bordir Emas, Resin / Plastik Keras (Topeng), Serat Sintetis Tahan Panas (Wig)', 'Atasan kimono/kemben merah bermotif (Top), Obi & pita pinggang (Obi & Waist sash), Rok asimetris dengan lapisan tulle merah muda (Skirt), Manset lengan panjang bermotif & rumbai (Arm sleeves), Choker & tali silang leher (Collar & Neck strap), Sarung tangan & aksesori tangan (Gloves & Hand accessories), Wig twintail hitam-merah tua, Topeng rubah merah-putih', 130000, 35000, 'gam-01/10.webp'),
(9, 'GAM-02', 2, 'Robin Fullset (Kostum + Wig)', 'Honkai: Star Rail', 'Kostum karakter Robin dari Honkai: Star Rail bernuansa putih dan ungu-biru dengan aksen bordir, detail not balok bintang, serta aksesori lengkap. Paket sudah termasuk kostum set dan wig panjang bergelombang warna lavender-perak.', 'Kain Satin & Jacquard Bermotif, Organza & Pita Satin, Ornamen Logam & Mutiara Imitasi, Serat Sintetis Tahan Panas (Wig)', 'Gaun kemben/rok (Strapless skirt), Kerah leher (Collar), Rantai mutiara (Chain), Manset lengan (Arm sleeve), Pita belakang (Bow), Sarung tangan (Glove), Hiasan kepala (Headwear), Bros/hiasan pinggang not balok (Waist decorations), Aksesori telinga sayap (Ear loop), Gelang mutiara (Bracelet), Anting gantung (Ear pendants), Tali bahu/transparan (Shoulder strap), Wig bergelombang lavender-perak', 125000, 35000, 'gam-02/abcd.jpg'),
(10, 'GAM-03', 2, 'Citlali Fullset (Kostum + Wig)', 'Genshin Impact', 'Kostum karakter Citlali dari Genshin Impact dengan detail bordir dan motif khas Natlan bernuansa ungu, hitam, serta aksen merah-biru. Paket sudah termasuk kostum set lengkap dan wig kepang gradasi pink-ungu.', 'Kain Satin & Jacquard Bermotif, Spandex Elastis, Pita & Aksen Bordir, Serat Sintetis Tahan Panas (Wig)', 'Atasan (Tops), Rok (Skirt), Sarung tangan & manset (Gloves), Hiasan kepala (Headwear), Aksesori lengan (Arm ornament), Aksesori pinggang (Waist ornament), Aksesori kaki (Leg ornament), Wig kepang gradasi pink-ungu', 115000, 35000, 'gam-03/download.jpg'),
(11, 'GAM-04', 2, 'Phoebe Fullset (Kostum + Topi + Wig)', 'Wuthering Waves', 'Kostum Phoebe dari Wuthering Waves dengan nuansa putih elegan, selendang biru beraksen bordir emas, dan topi lebar khas Order of the Deep. Paket lengkap sudah termasuk kostum set detail, topi, serta wig panjang bergelombang warna pirang.', 'Kain Satin & Katun Polyester Premium, Renda & Bordir Emas, Rantai & Ornamen Logam, Serat Sintetis Tahan Panas (Wig)', 'Atasan crop (Tops), Rok lipit (Skirt), Kemben dalaman (Tube top), Hiasan leher (Neck ornament), Selendang bahu biru (Shoulder ornament), Rantai pinggang (Waist ornament), Sarung tangan hitam (Gloves), Manset pergelangan tangan (Wrist ornament), Topi lebar (Hat), Hiasan kepala & pita (Headwear), Transfer tattoos, Kaus kaki (Socks), Wig panjang pirang bergelombang', 120000, 35000, 'gam-04/images.webp'),
(12, 'GAM-05', 2, 'Firefly Fullset (Kostum + Wig + Sepatu)', 'Honkai: Star Rail', 'Kostum premium Firefly dari Honkai: Star Rail dengan detail akurat 3D printed accessories dan bordir berkualitas tinggi. Paket lengkap sudah termasuk kostum, wig ombre silver-biru, dan sepatu boots khas Firefly.', 'Kain Satin Kulit Pohon (Tree Bark Satin), Katun Polyester Premium, Kulit Sintetis, Ornamen Cetak 3D, Serat Sintetis Tahan Panas (Wig)', 'Mantel luar (Coat), Pakaian dalaman (Lining), Rok bergradasi (Skirt), Hiasan leher (Neck ornament), Sarung tangan (Gloves), Hiasan kepala (Headwear), Manset lengan (Hand sleeve), Kaus kaki panjang (Socks), Ornamen kaki & hiasan pakaian (Leg & Clothes ornament), Wig ombre silver-biru, Sepatu boots Firefly (Heels)', 125000, 35000, 'gam-05/Cover-Firefly.webp'),
(13, 'GAM-06', 2, 'Vergil Fullset (Kostum + Wig)', 'Devil May Cry 5', 'Kostum karakter Vergil dari game Devil May Cry 5 dengan mantel panjang biru tua-hitam bermotif sulur putih dan kancing logam, rompi bergaris biru tua, celana panjang hitam, sarung tangan kulit tanpa jari, serta wig pendek spiky warna perak.', 'Kain Wool / Twill Tebal, Kulit Sintetis (Sarung Tangan & Aksen), Kancing Logam, Serat Sintetis Tahan Panas (Wig)', 'Mantel panjang bermotif (Coat), Rompi/atasan resleting (Tops), Celana panjang hitam (Pants), Sarung tangan fingerless hitam (Gloves), Wig pendek spiky warna perak', 135000, 35000, 'gam-06/the flame that is approaching.webp'),
(14, 'TOK-01', 3, 'Kamen Rider Black Fullset (Armor + Helm)', 'Kamen Rider Black', 'Kostum armor karakter Kamen Rider Black dari serial tokusatsu legendaris Kamen Rider Black dengan detail pelindung dada, bahu, pinggang, dan kaki berwarna hijau gelap-hitam serta aksen perak, kuning, dan merah. Paket sudah termasuk helm berantena, sabuk Kingstone, sarung tangan, dan pelindung kaki.', 'EVA Foam / Busa Ati, Kulit Sintetis / Vinyl, Aksen Cat Metalik & Logam', 'Helm Kamen Rider Black dengan antena, Pelindung dada & punggung (Chest & Back armor), Pelindung bahu (Shoulder armor), Sabuk transformasi Kingstone (Belt), Sarung tangan & manset lengan (Gloves & Cuffs), Pelindung kaki (Shin guards)', 160000, 50000, 'tok-01/id-11134207-81ztm-mf1dfcspcglrd1@resize_w900_nl.webp'),
(15, 'TOK-02', 3, 'Kamen Rider Kabuto Rider Form Fullset (Armor + Helm)', 'Kamen Rider Kabuto', 'Kostum armor Kamen Rider Kabuto Rider Form dari serial Kamen Rider Kabuto dengan dominasi warna merah metalik, hitam, dan perak serta tanduk kumbang khas. Paket sudah termasuk helm, set armor badan, bahu, lengan, sabuk Kabuto Zecter, dan sarung tangan.', 'EVA Foam / Busa Ati, Kulit Sintetis / Spandex Hitam, Cat Metalik & Aksen Akrilik/Logam', 'Helm Kamen Rider Kabuto dengan tanduk, Armor dada, perut & bahu (Chest, Abdomen & Shoulder armor), Pelindung lengan (Forearm guards), Sabuk Kabuto Zecter (Belt), Bodysuit & sarung tangan hitam-merah', 165000, 50000, 'tok-02/il_600x600.8082779173_4gbd.jpg'),
(16, 'VTB-01', 4, 'Zeta Fullset (Kostum + Wig)', 'Hololive Indonesia', 'Kostum VTuber Zeta dari Hololive Indonesia dengan atasan putih beraksen kerah krem, pita hitam panjang, dan rok asimetris putih-hitam-ungu bermotif bintang/garis. Paket sudah termasuk set kostum dan wig panjang abu-abu bergelombang dengan telinga kucing.', 'Kain Satin & Uniform Cloth, Kain Motif Ungu, Pita Satin & Aksen Logam, Serat Sintetis Tahan Panas (Wig)', 'Atasan putih dengan kerah krem & pita hitam panjang, Rok lipit asimetris putih-hitam dengan panel ungu bermotif, Sabuk & aksesori lengan/kaki, Wig abu-abu panjang bergelombang dengan telinga', 115000, 35000, 'vtb-01/zeta cosplay.webp'),
(17, 'VTB-02', 4, 'Houshou Marine Fullset (Kostum + Topi + Wig)', 'Hololive Japan', 'Kostum bajak laut VTuber Houshou Marine dari Hololive Japan bernuansa merah, hitam, dan putih beraksen emas dengan mantel panjang berlapis merah-oranye bergaris dan topi bajak laut. Paket sudah termasuk kostum set, topi, dan wig merah twintail berponi dengan pita.', 'Kain Satin & Velvet/Twill, Renda & Aksen Bordir Emas, Kulit Sintetis (Ikat Pinggang & Penutup Mata), Serat Sintetis Tahan Panas (Wig)', 'Mantel panjang hitam-merah (Coat), Rompi/atasan merah (Vest), Rok lipit merah-putih (Skirt), Dalaman/bodysuit hitam (Inner wear), Ikat pinggang (Belt), Topi bajak laut (Hat), Penutup mata (Eye mask), Pita leher & hiasan kepala (Bow tie & Headwear), Sarung tangan putih & kaus kaki hitam (Gloves & Socks), Wig merah twintail', 130000, 35000, 'vtb-02/優華🐹🍙冬コミ2日目 東３ “カ”35a (@yukaaaaa0) on X.webp'),
(18, 'VTB-03', 4, 'Kobo kanaeru (Kostum + Wig)', 'Hololive Indonesia', 'Kostum jaket hoodie transparan beraksen biru gradasi bermotif sisik/gelombang dengan saku hitam dan tali serut merah, dipadukan dengan wig panjang biru muda bergelombang dengan ponytail atas.', 'PVC / Vinyl Transparan, Kain Spandex & Scuba/Twill Biru, Tali & Aksen Logam, Serat Sintetis Tahan Panas (Wig)', 'Jaket hoodie transparan bermotif lengan biru gradasi dengan saku hitam & tali merah, Dalaman/atasan crop & celana panjang senada, Wig biru muda panjang bergelombang dengan ikatan atas', 115000, 35000, 'vtb-03/download.webp'),
(19, 'VTB-04', 4, 'Gawr Gura Hoodie Fullset (Kostum + Wig + Ekor)', 'Hololive English', 'Kostum hoodie hiu ikonik VTuber Gawr Gura dari Hololive English bernuansa biru gradasi putih dengan detail gigi hiu di tudung dan resleting depan, lengkap dengan ekor hiu dan wig putih panjang beraksen biru dengan twintail kecil.', 'Kain Fleece / Scuba / Twill, Kain Isian (Ekor), Serat Sintetis Tahan Panas (Wig)', 'Hoodie hiu biru-putih dengan detail gigi & resleting, Topi/penutup kepala hiu, Ekor hiu biru, Wig putih panjang beraksen biru dengan twintail kecil', 110000, 30000, 'vtb-04/Gura.webp'),
(20, 'VTB-05', 4, 'Mori Calliope Fullset (Kostum + Wig + Veil)', 'Hololive English', 'Kostum VTuber Mori Calliope dari Hololive English bernuansa hitam dengan aksen bordir emas, kerah berdetail taring/paku putih, sabuk putih berhiasan emas, serta wig panjang pink salmon lengkap dengan mahkota kecil dan veil putih.', 'Kain Satin & Uniform Cloth, Kain Furing Merah, Bordir & Aksen Emas, Kain Tulle / Chiffon (Veil), Serat Sintetis Tahan Panas (Wig)', 'Dress/atasan hitam beraksen emas dengan kerah taring putih & jubah belakang, Sabuk putih berhiasan emas, Wig panjang pink salmon dengan mahkota & veil putih', 125000, 35000, 'vtb-05/mori.webp'),
(21, 'VTB-06', 4, 'Hoshimachi Suisei Fullset (Kostum + Topi + Wig)', 'Hololive Japan', 'Kostum idol VTuber Hoshimachi Suisei dari Hololive Japan dengan atasan motif kotak abu-abu-hitam, pita besar biru bermotif bintang di bagian belakang, serta topi baret kotak beraksen mahkota kecil, dilengkapi wig biru muda dengan kepang samping.', 'Kain Twill / Plaid Motif Kotak, Kain Satin & Organza/Tulle, Pita & Aksen Logam, Serat Sintetis Tahan Panas (Wig)', 'Atasan motif kotak abu-abu-hitam dengan kerah putih, Rok & pita besar biru bermotif bintang di belakang, Topi baret kotak dengan aksen mahkota & pita hitam, Wig biru muda dengan kepang samping', 125000, 35000, 'vtb-06/suisei.webp'),
(22, 'VOC-01', 5, 'Hatsune Miku Fullset (Kostum + Wig)', 'Vocaloid', 'Kostum karakter Hatsune Miku dari Vocaloid bernuansa abu-abu perak, hitam, dan biru toska dengan dasi toska, manset lengan hitam bermotif equalizer, serta rok lipit hitam berlis toska. Paket sudah termasuk set kostum dan wig panjang twintail warna biru toska.', 'Kain Satin & Kulit Sintetis Mengilap, Pita & Aksen Toska, Serat Sintetis Tahan Panas (Wig)', 'Atasan tanpa lengan abu-abu perak berkerah toska, Rok lipit hitam berlis toska, Dasi panjang biru toska, Manset lengan panjang hitam bermotif, Aksesori tali/pita & kaus kaki hitam, Wig panjang twintail warna biru toska', 110000, 30000, 'voc-01/Hatsune miku cosplay.webp'),
(23, 'VOC-02', 5, 'Kasane Teto Fullset (Kostum + Wig)', 'UTAU / Synthesizer V', 'Kostum karakter Kasane Teto dengan atasan jaket pendek abu-abu beraksen lis merah, kancing emas, dan tali silang hitam, dipadukan rok berlipit senada beraksen resleting serta lis merah-hitam, lengkap dengan wig merah muda kemerahan twintail drill dan ahoge.', 'Kain Twill / Uniform Cloth, Kulit Sintetis / Tali Harness Hitam, Kancing & Resleting Logam, Serat Sintetis Tahan Panas (Wig)', 'Jaket/atasan pendek abu-abu beraksen merah & kancing emas, Rok berlipit abu-abu dengan resleting & lis merah-hitam, Tali harness silang hitam, Wig twintail drill merah kemerahan dengan ahoge', 115000, 30000, 'voc-02/❤️🖤🩶.webp');

-- STOK PER UKURAN: satu baris = satu ukuran milik satu kostum.
-- Ukuran yang tidak dijual cukup tidak dibuatkan barisnya. stok 0 = ukuran itu habis.
INSERT INTO kostum_ukuran (kostum_id, ukuran, stok) VALUES
(1, 'S', 1),
(1, 'M', 2),
(1, 'L', 3),
(1, 'XL', 2),
(2, 'S', 1),
(2, 'M', 2),
(2, 'L', 2),
(2, 'XL', 1),
(3, 'S', 2),
(3, 'M', 2),
(3, 'L', 3),
(3, 'XL', 1),
(4, 'S', 1),
(4, 'M', 3),
(4, 'L', 3),
(4, 'XL', 2),
(5, 'S', 1),
(5, 'M', 2),
(5, 'L', 1),
(5, 'XL', 1),
(6, 'S', 2),
(6, 'M', 3),
(6, 'L', 2),
(6, 'XL', 1),
(7, 'S', 1),
(7, 'M', 2),
(7, 'L', 3),
(7, 'XL', 2),
(8, 'S', 1),
(8, 'M', 2),
(8, 'L', 2),
(8, 'XL', 1),
(9, 'S', 2),
(9, 'M', 2),
(9, 'L', 3),
(9, 'XL', 1),
(10, 'S', 1),
(10, 'M', 3),
(10, 'L', 3),
(10, 'XL', 2),
(11, 'S', 1),
(11, 'M', 2),
(11, 'L', 1),
(11, 'XL', 1),
(12, 'S', 2),
(12, 'M', 3),
(12, 'L', 2),
(12, 'XL', 1),
(13, 'S', 1),
(13, 'M', 2),
(13, 'L', 3),
(13, 'XL', 2),
(14, 'S', 1),
(14, 'M', 0),
(14, 'L', 1),
(14, 'XL', 1),
(15, 'S', 1),
(15, 'M', 1),
(15, 'L', 0),
(15, 'XL', 1),
(16, 'S', 1),
(16, 'M', 3),
(16, 'L', 3),
(16, 'XL', 2),
(17, 'S', 1),
(17, 'M', 2),
(17, 'L', 1),
(17, 'XL', 1),
(18, 'S', 2),
(18, 'M', 3),
(18, 'L', 2),
(18, 'XL', 1),
(19, 'S', 1),
(19, 'M', 2),
(19, 'L', 3),
(19, 'XL', 2),
(20, 'S', 1),
(20, 'M', 2),
(20, 'L', 2),
(20, 'XL', 1),
(21, 'S', 2),
(21, 'M', 2),
(21, 'L', 3),
(21, 'XL', 1),
(22, 'S', 1),
(22, 'M', 3),
(22, 'L', 3),
(22, 'XL', 2),
(23, 'S', 1),
(23, 'M', 2),
(23, 'L', 1),
(23, 'XL', 1);



-- Foto detail: 4 foto per kostum (depan, belakang, aksesori, bahan)
INSERT INTO kostum_foto (kostum_id, file, keterangan, urutan) VALUES
(1, 'ani-01/id-11134207-8224s-mglp7mppo2kt12@resize_w900_nl.webp', 'Wig', 1),
(1, 'ani-01/id-11134207-7r992-lo5r2bmox6v0a3@resize_w900_nl.webp', 'Kostum', 2),
(1, 'ani-01/id-11134207-7r98r-lo6mpwdxrn6b90@resize_w900_nl.webp', 'Penjepit rambut', 3),
(2, 'ani-02/id-11134207-822wj-mo7xn0gyj4lh71@resize_w900_nl.webp', 'Wig', 1),
(2, 'ani-02/id-11134207-7rbkc-m671pvl3n5li16@resize_w900_nl.webp', 'Kostum', 2),
(3, 'ani-03/sg-11134201-824i2-mpectxls0x7211@resize_w900_nl.webp', 'Wig', 1),
(3, 'ani-03/id-11134211-7r98o-ltauswit34yha7@resize_w900_nl.webp', 'Kostum', 2),
(4, 'ani-04/id-11134207-7rasi-m1s93d5te1r306@resize_w900_nl.webp', 'Wig', 1),
(4, 'ani-04/sg-11134201-7qvf4-lfju7qvd522te4@resize_w900_nl.webp', 'Kostum', 2),
(5, 'ani-05/id-11134207-7r98u-lnmpd1zh7ukmd2@resize_w900_nl.webp', 'Kostum', 1),
(5, 'ani-05/id-11134211-822wi-mo6u80glsute99@resize_w900_nl.webp', 'Wig', 2),
(6, 'ani-06/id-11134207-7r98q-ly25iqi1rp0b27@resize_w900_nl.webp', 'Kostum', 1),
(6, 'ani-06/id-11134207-822wo-mo85fu0u25tv10@resize_w900_nl.webp', 'Wig', 2),
(7, 'ani-07/1f9cb0b5575881b5a1574427bdfd87ff@resize_w900_nl.webp', 'Wig', 1),
(7, 'ani-07/86--EIGHTY-SIX_Vladilena_Miliz_Lena_Black_Suit_Include_Hat_Cosplay_Costume.jpg', 'Kostum', 2),
(8, 'gam-01/id-11134207-822wi-mmak1sx0gpagb5@resize_w900_nl.webp', 'Wig dan karakter', 1),
(8, 'gam-01/sg-11134201-7rccl-lrwrm2dclsb67e@resize_w900_nl.webp', 'Topeng', 2),
(8, 'gam-01/sg-11134201-7rccv-lrwrm2egk60l76@resize_w900_nl.webp', 'Kostum', 3),
(9, 'gam-02/id-11134207-7r98x-luq61jjvtdah04@resize_w900_nl.webp', 'Wig', 1),
(9, 'gam-02/id-11134207-7r98z-luq61jjvqk5l9d@resize_w900_nl.webp', 'Kostum', 2),
(9, 'gam-02/id-11134207-7r98z-luq61jjvxkztbf@resize_w900_nl.webp', 'Kelengkapan kostum', 3),
(10, 'gam-03/id-11134201-7rbk8-m65cryqiihhi25@resize_w900_nl.webp', 'Wig', 1),
(10, 'gam-03/id-11134207-7ras9-m31qc5hbtbw2d2@resize_w900_nl.webp', 'Kostum', 2),
(10, 'gam-03/id-11134207-7rasa-m31qc5hbqir605@resize_w900_nl.webp', 'Kelengkapan kostum', 3),
(11, 'gam-04/id-11134207-7rbk7-m6j5zndru96xac@resize_w900_nl.webp', 'Kelengkapan kostum', 1),
(11, 'gam-04/id-11134207-7rbkb-m6j5zndrsumhf1@resize_w900_nl.webp', 'Kostum', 2),
(11, 'gam-04/id-11134207-822wh-mo8ive3c42ys90@resize_w900_nl.webp', 'Wig', 3),
(12, 'gam-05/id-11134207-7r98p-luzpywdxranl3d@resize_w900_nl.webp', 'Kostum', 1),
(12, 'gam-05/id-11134207-7r98x-m0c2kzyd5f6495@resize_w900_nl.webp', 'Sepatu', 2),
(12, 'gam-05/id-11134207-7r991-m0c2kzyd2m186e@resize_w900_nl.webp', 'Kelengkapan kostum', 3),
(12, 'gam-05/id-11134211-7rasd-m1t8ocsgv9va74@resize_w900_nl.webp', 'Wig', 4),
(13, 'gam-06/id-11134201-822wl-mmz2atf5uupsa7@resize_w900_nl.webp', 'Wig', 1),
(13, 'gam-06/sg-11134201-8258j-mr7au0f7ke8cfa@resize_w900_nl.webp', 'Kostum', 2),
(14, 'tok-01/id-11134207-81ztm-mf1dfcspcglrd1@resize_w900_nl.webp', 'Kostum dan helm', 1),
(15, 'tok-02/il_600x600.8082779173_4gbd.jpg', 'Kostum dan helm', 1),
(16, 'vtb-01/id-11134201-7r98r-lsjwj2gzgoei1a@resize_w900_nl.webp', 'Kostum', 1),
(16, 'vtb-01/id-11134207-7quky-lhlm19qitt7i96@resize_w900_nl.webp', 'Wig', 2),
(17, 'vtb-02/id-11134207-7r990-ll5r2y61gqj0fc@resize_w900_nl.webp', 'Wig', 1),
(17, 'vtb-02/id-11134207-822wg-mm2wrc1jjkzs2e@resize_w900_nl.webp', 'Kelengkapan kostum', 2),
(17, 'vtb-02/id-11134207-822wl-mm2wrc1bclq8bd@resize_w900_nl.webp', 'Kostum', 3),
(18, 'vtb-03/id-11134207-7r992-lu3ok9i41z0rd3@resize_w900_nl.webp', 'Wig', 1),
(18, 'vtb-03/id-11134207-23020-klrw34nymonv6a@resize_w900_nl.webp', 'Kostum', 2),
(19, 'vtb-04/id-11134201-23030-71lp36o68eovc3@resize_w900_nl.webp', 'Kelengkapan kostum', 1),
(19, 'vtb-04/id-11134201-23030-q5mro5o68eoveb@resize_w900_nl.webp', 'Kostum', 2),
(19, 'vtb-04/id-11134207-7rask-m1tb1izvdn4v56@resize_w900_nl.webp', 'Wig', 3),
(20, 'vtb-05/qzmNXXKWGmoql6WINQT5.webp', 'Kostum dan wig', 1),
(21, 'vtb-06/id-11134207-7qukx-lgf1eseircdz00@resize_w900_nl.webp', 'Kostum', 1),
(21, 'vtb-06/id-11134207-7qula-lh3a5ydvjejy76@resize_w900_nl.webp', 'Wig', 2),
(22, 'voc-01/id-11134207-7r98s-ltf497dtkqaif0@resize_w900_nl.webp', 'Wig', 1),
(22, 'voc-01/id-11134207-7r98u-lre5okiw2y6127@resize_w900_nl.webp', 'Kostum', 2),
(23, 'voc-02/90e3d66700e74b50b4fa1c017803ac52~tplv-aphluv4xwc-resize-jpeg7000.jpeg', 'Wig', 1),
(23, 'voc-02/id-11134207-7rbk5-m7rb0mqxqzrk82@resize_w900_nl.webp', 'Kostum', 2);

-- Contoh transaksi. Deposit = deposit_per_hari x jumlah x lama sewa. Denda telat = 25.000 x jumlah x hari telat (includes/app.php)
INSERT INTO penyewaan (id, kode_sewa, user_id, tgl_sewa, tgl_kembali, tgl_kembali_aktual, durasi_hari, total_sewa, total_deposit, denda, status) VALUES
(1, 'INV-20261110-A0001', 2, '2026-11-10', '2026-11-12', '2026-11-12', 3, 270000, 75000, 0, 'dikembalikan'),
(2, 'INV-20261115-A0002', 3, '2026-11-15', '2026-11-16', '2026-11-18', 2, 220000, 60000, 50000, 'dikembalikan'),
(3, 'INV-20261128-A0003', 2, '2026-12-12', '2026-12-14', NULL, 3, 315000, 90000, 0, 'dipesan'),
(4, 'INV-20261129-A0004', 3, '2026-12-20', '2026-12-21', NULL, 2, 250000, 70000, 0, 'menunggu_pembayaran');

INSERT INTO detail_penyewaan (penyewaan_id, kostum_id, ukuran, jumlah, harga_satuan, deposit_per_hari, deposit_subtotal, subtotal) VALUES
(1, 1, 'M', 1, 90000, 25000, 75000, 270000),
(2, 5, 'S', 1, 110000, 30000, 60000, 220000),
(3, 4, 'L', 1, 105000, 30000, 90000, 315000),
(4, 12, 'L', 1, 125000, 35000, 70000, 250000);

INSERT INTO pembayaran (penyewaan_id, metode, jumlah, bukti_bayar, status, dikonfirmasi_at) VALUES
(1, 'transfer_bank', 345000, NULL, 'dikonfirmasi', '2026-11-09 10:00:00'),
(2, 'qris', 280000, NULL, 'dikonfirmasi', '2026-11-14 15:30:00'),
(3, 'transfer_bank', 405000, NULL, 'dikonfirmasi', '2026-11-28 09:15:00');

INSERT INTO ulasan (user_id, kostum_id, rating, komentar) VALUES
(2, 1, 5, 'Kostum rapi dan bersih, ukuran pas. Pelayanan ramah.'),
(3, 5, 4, 'Bagus dan lengkap, hanya hiasan rambut sedikit kendur.');
