<?php
// ============================================================
// FOOTER (bagian bawah semua halaman) + pemanggilan JavaScript
// Isi nama toko, alamat, dan WhatsApp diatur di includes/app.php
// ============================================================
$base = $base ?? '';
?>
<footer class="footer">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= e(NAMA_TOKO) ?> - Pengelola Rental Cosplay</p>
        <p><?= e(ALAMAT_TOKO) ?> &middot; WhatsApp: <?= e(NO_WHATSAPP) ?></p>
    </div>
</footer>
<!-- JavaScript dimuat paling bawah supaya semua elemen halaman sudah ada -->
<script src="<?= $base ?>assets/js/script.js"></script>
</body>
</html>
