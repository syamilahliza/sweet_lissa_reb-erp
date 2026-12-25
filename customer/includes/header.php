<?php
// Halaman pemanggil wajib sudah require customer/includes/init.php sebelum ini,
// dan menyediakan variabel $active_page (mis. 'beranda', 'menu', dst).
// Semua halaman customer berada di root project (sejajar dengan index.php),
// jadi semua link di sini bersifat root-relative.

$status_po  = get_status_po($pdo);
$po_active  = $status_po === 'Buka';
$active_page = $active_page ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($page_title) ? h($page_title) . ' - ' : '' ?><?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="assets/css/customer.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/customer.css') ?: time() ?>">
</head>
<body>

<nav class="navbar">
    <div class="wrap">
        <a href="index.php" class="brand">Sweet Lissa<span class="brand-dot">.</span></a>

        <button class="nav-toggle" onclick="document.querySelector('.nav-links').classList.toggle('open')">&#9776;</button>

        <div class="nav-links">
            <a href="index.php" class="<?= $active_page === 'beranda' ? 'active' : '' ?>">Beranda</a>
            <a href="tentang-kami.php" class="<?= $active_page === 'tentang' ? 'active' : '' ?>">Tentang Kami</a>
            <a href="menu.php" class="<?= $active_page === 'menu' ? 'active' : '' ?>">Menu</a>
            <a href="cara-pesan.php" class="<?= $active_page === 'cara-pesan' ? 'active' : '' ?>">Cara Pesan</a>
            <a href="faq.php" class="<?= $active_page === 'faq' ? 'active' : '' ?>">FAQ</a>
            <?php if (!empty($_SESSION['sl_customer'])): ?>
                <a href="cek-pesanan.php" class="<?= $active_page === 'cek-pesanan' ? 'active' : '' ?>">Pesanan Saya</a>
                <a href="profil.php" class="<?= $active_page === 'akun' ? 'active' : '' ?>">Profil</a>
            <?php endif; ?>
            <a href="pesan.php" class="btn btn-primary btn-sm" data-po-open <?= $po_active ? '' : 'hidden' ?>>Pesan Sekarang</a>
            <?php if (!empty($_SESSION['sl_customer'])): ?>
                <span class="btn btn-disabled btn-sm" title="PO sedang ditutup" data-po-closed <?= $po_active ? 'hidden' : '' ?>>PO Ditutup</span>
            <?php else: ?>
                <a href="masuk.php?tujuan=pesanan&amp;mode=masuk" class="btn btn-primary btn-sm" data-po-closed <?= $po_active ? 'hidden' : '' ?>>Akses Akun</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
