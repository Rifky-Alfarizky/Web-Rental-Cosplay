// ============================================================
// SCRIPT.JS - JavaScript sederhana untuk interaksi halaman
// Daftar isi:
//   1) Tombol hamburger (menu di HP)
//   2) Tombol "Lihat" untuk menampilkan password
//   3) Galeri foto di halaman detail (klik foto kecil -> foto besar berganti)
//   4) Lightbox (klik foto -> tampil layar penuh)
//   5) Estimasi biaya di form sewa
//   6) Pertanyaan konfirmasi ("Yakin?") sebelum menghapus/membatalkan
//   7) Pratinjau foto sebelum diupload (panel admin)
// Setiap bagian dicek dulu apakah elemennya ada, karena satu file ini
// dipakai di semua halaman (tidak semua halaman punya semua elemen).
// ============================================================

// ---------- 1) Tombol hamburger (menu di HP) ----------
const tombolMenu = document.getElementById('tombolMenu');
const menu = document.getElementById('menu');
if (tombolMenu) {
    tombolMenu.addEventListener('click', function () {
        menu.classList.toggle('buka');   // tambah/hapus class "buka" -> CSS menampilkan/menyembunyikan menu
    });
}

// ---------- 2) Tombol "Lihat" untuk menampilkan / menyembunyikan password ----------
document.querySelectorAll('.lihat-password').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
        // data-target di HTML berisi id kolom password yang dimaksud
        const input = document.getElementById(tombol.dataset.target);
        if (input.type === 'password') {
            input.type = 'text';              // tampilkan isi password
            tombol.textContent = 'Sembunyi';
        } else {
            input.type = 'password';          // sembunyikan lagi
            tombol.textContent = 'Lihat';
        }
    });
});

// ---------- 3) Galeri foto di halaman detail ----------
const fotoUtama = document.getElementById('fotoUtama');    // foto besar
const ketFoto = document.getElementById('ketFoto');        // tulisan di bawah foto besar
const daftarThumb = document.querySelectorAll('.thumb');   // semua foto kecil

daftarThumb.forEach(function (thumb) {
    thumb.addEventListener('click', function () {
        // Ganti foto besar dengan foto yang diklik (alamat foto disimpan di atribut data-foto)
        fotoUtama.src = thumb.dataset.foto;
        ketFoto.textContent = thumb.dataset.ket;

        // Pindahkan tanda "aktif" (bingkai berwarna) ke foto kecil yang diklik
        daftarThumb.forEach(function (t) { t.classList.remove('aktif'); });
        thumb.classList.add('aktif');
    });
});

// ---------- 4) Lightbox (foto layar penuh) ----------
const lightbox = document.getElementById('lightbox');
const lightboxFoto = document.getElementById('lightboxFoto');
const lightboxKet = document.getElementById('lightboxKet');

if (lightbox) {
    // Semua gambar yang punya atribut data-lightbox bisa diklik untuk diperbesar
    document.querySelectorAll('[data-lightbox]').forEach(function (gambar) {
        gambar.addEventListener('click', function () {
            lightboxFoto.src = gambar.src;               // pakai foto yang sama
            lightboxKet.textContent = gambar.alt;        // keterangan diambil dari teks alt
            lightbox.hidden = false;                     // tampilkan lapisan hitam
        });
    });

    // Fungsi untuk menutup lightbox
    function tutupLightbox() {
        lightbox.hidden = true;
        lightboxFoto.src = '';
    }

    // Tutup kalau tombol ✕ ditekan, atau area hitam di luar foto diklik
    document.getElementById('lightboxTutup').addEventListener('click', tutupLightbox);
    lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) tutupLightbox();
    });

    // Tutup juga dengan tombol Esc di keyboard
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') tutupLightbox();
    });
}

// ---------- 5) Estimasi biaya di form sewa (halaman detail) ----------
// Menghitung perkiraan total langsung di browser. Hitungan RESMI tetap dilakukan
// server (backend/penyewaan.php) saat pesanan dikirim, jadi ini hanya gambaran.
const formSewa = document.getElementById('formSewa');
if (formSewa) {
    const tglSewa = document.getElementById('tglSewa');
    const tglKembali = document.getElementById('tglKembali');
    const jumlah = document.getElementById('jumlahSewa');
    const kotakEstimasi = document.getElementById('estimasi');
    const harga = parseInt(formSewa.dataset.harga, 10);       // harga per hari (dari atribut data-harga)
    const depositPerHari = parseInt(formSewa.dataset.deposit, 10);   // deposit PER HARI untuk satu kostum
    const pilihUkuran = document.getElementById('ukuran');   // dropdown ukuran

    // Mengubah angka menjadi tulisan rupiah, contoh: 75000 -> "Rp 75.000"
    function rupiah(angka) {
        return 'Rp ' + angka.toLocaleString('id-ID');
    }

    function hitungEstimasi() {
        // Tanggal kembali tidak boleh sebelum tanggal sewa
        if (tglSewa.value) {
            tglKembali.min = tglSewa.value;
        }
        if (!tglSewa.value || !tglKembali.value) {
            kotakEstimasi.textContent = 'Pilih tanggal sewa dan kembali untuk melihat estimasi biaya.';
            return;
        }
        const mulai = new Date(tglSewa.value);
        const selesai = new Date(tglKembali.value);
        // Selisih hari + 1 (hari pertama dan terakhir sama-sama dihitung)
        const hari = Math.round((selesai - mulai) / 86400000) + 1;
        if (hari < 1) {
            kotakEstimasi.textContent = 'Tanggal kembali tidak boleh sebelum tanggal sewa.';
            return;
        }
        const qty = Math.max(1, parseInt(jumlah.value, 10) || 1);
        const sewa = harga * qty * hari;
        // Deposit mengikuti lama sewa: deposit per hari x jumlah x lama sewa (sama dengan hitungan server)
        const dep = depositPerHari * qty * hari;
        kotakEstimasi.innerHTML =
            '<strong>' + hari + ' hari</strong> x ' + qty + ' kostum = ' + rupiah(sewa) +
            '<br>Deposit: ' + rupiah(dep) + ' (' + rupiah(depositPerHari) + ' x ' + qty + ' x ' + hari + ' hari)' +
            '<br><strong>Total bayar: ' + rupiah(sewa + dep) + '</strong>';
    }

    // Batasi jumlah sesuai stok ukuran yang dipilih (atribut data-stok pada pilihan ukuran).
    // Hitungan stok yang sesungguhnya (termasuk bentrok tanggal) tetap dilakukan server.
    function batasiJumlah() {
        const pilihan = pilihUkuran.options[pilihUkuran.selectedIndex];
        const stok = pilihan ? parseInt(pilihan.dataset.stok, 10) : 0;
        if (stok > 0) {
            jumlah.max = stok;
            if (parseInt(jumlah.value, 10) > stok) {
                jumlah.value = stok;        // kalau melebihi stok, diturunkan otomatis
            }
        }
    }
    pilihUkuran.addEventListener('change', function () {
        batasiJumlah();
        hitungEstimasi();
    });
    batasiJumlah();

    // Hitung ulang setiap kali isian berubah
    [tglSewa, tglKembali, jumlah].forEach(function (el) {
        el.addEventListener('input', hitungEstimasi);
    });
    hitungEstimasi();
}

// ---------- 6) Konfirmasi sebelum menghapus / membatalkan ----------
// Form atau tombol yang punya atribut data-konfirmasi="pertanyaan" akan
// menanyakan "OK / Batal" dulu. Kalau dipilih Batal, aksinya dibatalkan.
document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm(form.dataset.konfirmasi)) {
            e.preventDefault();      // batalkan pengiriman form
        }
    });
});
document.querySelectorAll('button[data-konfirmasi]').forEach(function (tombol) {
    tombol.addEventListener('click', function (e) {
        if (!confirm(tombol.dataset.konfirmasi)) {
            e.preventDefault();
        }
    });
});

// ---------- 7) Pratinjau foto sebelum diupload (panel admin) ----------
// <input type="file" data-preview="idGambar">: begitu file dipilih,
// gambar dengan id tersebut langsung berganti menjadi foto yang dipilih.
document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
        const gambar = document.getElementById(input.dataset.preview);
        if (gambar && input.files && input.files[0]) {
            gambar.src = URL.createObjectURL(input.files[0]);   // alamat sementara untuk file di komputer
        }
    });
});
