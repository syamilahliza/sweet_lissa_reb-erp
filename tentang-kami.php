<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Tentang Kami';
$active_page = 'tentang';
require __DIR__ . '/customer/includes/header.php';
?>

<section>
    <div class="wrap">
        <div class="section-head center">
            <h2>Tentang Sweet Lissa</h2>
            <p>Soft baked cookies rumahan, dipanggang dalam batch kecil.</p>
        </div>

        <div class="two-col" style="max-width:900px;margin:0 auto;">
            <div class="card" style="padding:14px;">
                <img src="assets/img/tentang.jpg" alt="Cookies Tiramisu Sweet Lissa" class="about-photo">
            </div>
            <div>
                <h3 style="font-size:20px;margin-bottom:10px;">Berawal dari dapur rumah</h3>
                <p style="color:var(--cocoa-soft);margin:0 0 14px;">
                    Sweet Lissa dimulai dari kebiasaan sederhana: mencoba resep cookies di dapur rumah,
                    lagi dan lagi, sampai ketemu tekstur yang pas. Renyah tipis di pinggir, lembut dan
                    sedikit gooey di tengah.
                </p>
                <p style="color:var(--cocoa-soft);margin:0;">
                    Teman dan keluarga yang pertama mencicipi, lalu mulai minta dibuatkan lagi. Dari situ
                    Sweet Lissa tumbuh menjadi usaha kecil yang kamu kenal sekarang.
                </p>
            </div>
        </div>

        <div class="two-col" style="max-width:900px;margin:40px auto 0;align-items:start;">
            <div class="card">
                <h3 style="font-size:17px;margin-bottom:8px;">Soft Baked Cookies</h3>
                <p style="color:var(--cocoa-soft);font-size:14.5px;margin:0;">
                    Kami suka cookies yang masih terasa hangat dan lembut saat digigit. Karena itu setiap
                    varian dibuat dengan isian yang melimpah, dari cokelat, keju, matcha, sampai marshmallow.
                </p>
            </div>
            <div class="card">
                <h3 style="font-size:17px;margin-bottom:8px;">Dibuat Sesuai Pesanan</h3>
                <p style="color:var(--cocoa-soft);font-size:14.5px;margin:0;">
                    Cookies dipanggang sesuai pesanan, dalam jumlah terbatas di setiap periode PO. Dengan
                    begitu kualitasnya terjaga dan tidak ada yang dibuat terburu-buru.
                </p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
