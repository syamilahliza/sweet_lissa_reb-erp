<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Cara Pesan';
$active_page = 'cara-pesan';
require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head center">
            <h2>Cara Pesan di Sweet Lissa</h2>
        </div>

        <div class="steps" style="max-width:680px;margin:0 auto;">
            <div class="step">
                <span class="step-num">01</span>
                <div><h3>Masuk atau Daftar</h3><p>Pelanggan baru mengisi nama, nomor WhatsApp, dan PIN.</p></div>
            </div>
            <div class="step">
                <span class="step-num">02</span>
                <div><h3>Pilih Cookies</h3><p>Tentukan varian dan jumlah pesanan.</p></div>
            </div>
            <div class="step">
                <span class="step-num">03</span>
                <div><h3>Checkout</h3><p>Pilih pengambilan dan pembayaran, lalu buat pesanan.</p></div>
            </div>
            <div class="step">
                <span class="step-num">04</span>
                <div><h3>Pembayaran & Konfirmasi</h3><p>Jika memilih QRIS sekarang, bayar dan pilih Saya Sudah Bayar dalam <?= (int) QRIS_PAY_WINDOW_MINUTES ?> menit. Jika bayar nanti, tunggu konfirmasi langsung.</p></div>
            </div>
            <div class="step">
                <span class="step-num">05</span>
                <div><h3>Pesanan Siap</h3><p>Ambil atau terima pesanan sesuai pilihan.</p></div>
            </div>
        </div>

        <div class="info-strip">
            <div class="info-col">
                <div class="card ic-1">
                    <h4>Ambil Sendiri</h4>
                    <p>Ambil pesanan di lokasi Sweet Lissa.</p>
                </div>
                <div class="card ic-3">
                    <h4>Pembayaran</h4>
                    <p>QRIS (bayar sekarang atau saat pengambilan) atau tunai saat pengambilan.</p>
                </div>
                <div class="card ic-4">
                    <h4>Status Pesanan</h4>
                    <p>Lihat status dan riwayat di menu Pesanan Saya.</p>
                </div>
            </div>
            <div class="card info-tall ic-2">
                <h4>Pengantaran</h4>
                <p><?= h(delivery_area_text()) ?> Jika alamat di luar jangkauan, Sweet Lissa akan menghubungi pelanggan untuk konfirmasi.</p>
            </div>
        </div>

        <div class="card" style="max-width:680px;margin:36px auto 0;text-align:center;">
            <a href="pesan.php" class="btn btn-primary" data-po-open <?= $po_active ? '' : 'hidden' ?>>Pesan Sekarang</a>
            <p style="margin:14px 0;">Masih punya pertanyaan?</p>
            <a href="<?= h(whatsapp_link()) ?>" target="_blank" class="btn btn-primary btn-sm">Hubungi Sweet Lissa via WhatsApp</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
