<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Beranda';
$active_page = 'beranda';

$status_po = get_status_po($pdo);
$po_active = $status_po === 'Buka';
$kuota     = get_kuota_info($pdo);

$preview_products = $pdo->query(
    "SELECT p.*, c.nama_category FROM products p
     LEFT JOIN categories c ON p.id_category = c.id_category
     WHERE p.is_active = 1
     ORDER BY p.id_product LIMIT 4"
)->fetchAll();

require __DIR__ . '/customer/includes/header.php';
?>

<header class="hero">
    <div class="wrap hero-grid">
    <div>
        <div class="hero-eyebrow">
            <span class="badge badge-toffee">Homemade Soft Baked Cookies</span>
        </div>
        <h1>Cookies lembut,<br>dipanggang penuh cinta.</h1>
        <p class="lede">
            Soft baked cookies dengan resep rumahan, dipanggang segar untuk setiap pesanan.
        </p>
        <div class="hero-actions">
            <a href="pesan.php" class="btn btn-primary" data-po-open <?= $po_active ? '' : 'hidden' ?>>Pesan Sekarang</a>
            <span class="btn btn-disabled" title="PO sedang ditutup" data-po-closed <?= $po_active ? 'hidden' : '' ?>>PO Ditutup</span>
            <a href="menu.php" class="btn btn-outline">Lihat Menu</a>
        </div>
        <p class="hero-kuota" data-po-open <?= $po_active ? '' : 'hidden' ?>>Kuota tersisa: <b id="hero-kuota-sisa"><?= (int) $kuota['sisa'] ?></b> pcs</p>
    </div>
    <div class="hero-visual">
        <img src="assets/img/hero.jpg" alt="Cookies Sweet Lissa" class="hero-photo">
        
        
    </div>
    </div>
</header>

<section class="tight">
    <div class="wrap">
        <div class="section-head">
            <h2>Varian favorit</h2>
            
        </div>
        <div class="product-grid">
            <?php foreach ($preview_products as $p): ?>
                <div class="product-card">
                    <?php if (!empty($p['foto']) && is_file(__DIR__ . '/assets/uploads/products/' . $p['foto'])): ?>
                        <div class="product-photo">
                            <img src="assets/uploads/products/<?= h($p['foto']) ?>" alt="<?= h($p['nama_product']) ?>" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                    <?php endif; ?>
                    <div class="product-body">
                        <span class="product-cat"><?= h($p['nama_category'] ?? '') ?></span>
                        <span class="product-name"><?= h($p['nama_product']) ?></span>
                        <span class="product-price"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="tight">
    <div class="wrap two-col">
        <div class="card">
            <h2 style="font-size:24px;margin-bottom:10px;">Kenapa Sweet Lissa?</h2>
            <p style="color:var(--cocoa-soft);margin-bottom:18px;">
                Bermula dari dapur rumahan, Sweet Lissa lahir dari kecintaan pada cookies
                yang lembut dan hangat. Setiap batch dipanggang dengan bahan pilihan,
                tanpa terburu-buru.
            </p>
            <a href="tentang-kami.php" class="btn btn-outline btn-sm">Baca Selengkapnya</a>
        </div>
        <div class="card">
            <h2 style="font-size:24px;margin-bottom:10px;">Pesan dengan Mudah</h2>
            <p style="color:var(--cocoa-soft);margin-bottom:18px;">
                Pilih varian favoritmu, tentukan pengambilan dan pembayaran, lalu tunggu konfirmasi.
            </p>
            <a href="cara-pesan.php" class="btn btn-outline btn-sm">Lihat Cara Pesan</a>
        </div>
    </div>
</section>

<section class="tight">
    <div class="wrap">
        <div class="card" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
            <div>
                <h2 style="font-size:22px;margin-bottom:6px;">Masih ada pertanyaan?</h2>
                <p style="color:var(--cocoa-soft);margin:0;">Hubungi kami melalui WhatsApp.</p>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <a href="faq.php" class="btn btn-outline btn-sm">Lihat FAQ</a>
                <a href="<?= h(whatsapp_link()) ?>" target="_blank" class="btn btn-primary btn-sm">Chat WhatsApp</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
