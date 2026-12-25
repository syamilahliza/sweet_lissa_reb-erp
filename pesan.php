<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Pesan Sekarang';
$active_page = '';

$status_po = get_status_po($pdo);

// PO harus terbuka untuk mulai memesan
if ($status_po !== 'Buka') {
    require __DIR__ . '/customer/includes/header.php';
    ?>
    <section>
        <div class="wrap">
            <div class="empty-state card" data-reload-on-open>
                <h2 style="font-size:22px;margin-bottom:10px;">Pre-order Sedang Ditutup</h2>
                <p>Silakan kembali saat periode pemesanan dibuka.</p>
                <a href="index.php" class="btn btn-outline btn-sm" style="margin-top:16px;">Kembali ke Beranda</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/customer/includes/footer.php';
    exit;
}

// Pelanggan yang sudah dikenali langsung ke katalog; form data hanya sekali.
customer_require_login('pesan');
if (isset($_GET['edit']) && !empty($_SESSION['sl_cart'])) {
    header('Location: profil.php?kembali=checkout');
    exit;
}
unset($_SESSION['sl_cart']);
header('Location: katalog.php');
exit;
