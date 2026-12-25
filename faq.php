<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'FAQ';
$active_page = 'faq';
require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head center">
            <h2>Pertanyaan yang Sering Ditanyakan</h2>
        </div>

        <div class="faq-list" style="max-width:680px;margin:0 auto;">
            <details class="faq-item" open>
                <summary>Apakah harus membuat akun untuk memesan?</summary>
                <p>Pelanggan baru cukup mengisi nama, nomor WhatsApp, dan membuat PIN sekali. Pilih Ingat Saya agar perangkat diingat hingga 90 hari sejak kunjungan terakhir.</p>
            </details>
            <details class="faq-item">
                <summary>Bagaimana jika sudah pernah memesan tetapi belum punya PIN atau lupa PIN?</summary>
                <p>Pilih Aktivasi / Lupa PIN pada halaman Masuk. Minta kode melalui nomor WhatsApp terdaftar untuk membuat PIN baru. Riwayat pesanan tetap tersimpan.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah pengantaran tersedia untuk semua alamat?</summary>
                <p><?= h(delivery_area_text()) ?> Jika alamat di luar jangkauan, Sweet Lissa akan menghubungi pelanggan untuk konfirmasi.</p>
            </details>
            <details class="faq-item">
                <summary>Apakah bisa membatalkan pesanan?</summary>
                <p>Pesanan bisa dibatalkan sendiri selama status masih Menunggu Konfirmasi dan belum dibayar. Jika sudah dibayar, hubungi Sweet Lissa lewat WhatsApp.</p>
            </details>
            <details class="faq-item">
                <summary>Sudah bayar QRIS, apa yang harus dilakukan?</summary>
                <p>Untuk QRIS Bayar Sekarang, pilih "Saya sudah bayar" setelah menyelesaikan pembayaran. Sweet Lissa akan memverifikasi pembayaran.</p>
            </details>
            <details class="faq-item">
                <summary>Kenapa pesananku dibatalkan otomatis?</summary>
                <p>Pesanan QRIS Bayar Sekarang dibatalkan otomatis jika pembayaran belum dilaporkan dalam <?= (int) QRIS_PAY_WINDOW_MINUTES ?> menit. Batas waktu ini tidak berlaku untuk pembayaran QRIS atau tunai saat serah terima.</p>
            </details>
        </div>

        <div class="card" style="max-width:680px;margin:32px auto 0;text-align:center;">
            <a href="<?= h(whatsapp_link()) ?>" target="_blank" class="btn btn-primary btn-sm">Chat WhatsApp Sweet Lissa</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
