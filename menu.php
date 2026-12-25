<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Menu';
$active_page = 'menu';

$categories = $pdo->query('SELECT * FROM categories ORDER BY nama_category')->fetchAll();

$filter_cat = $_GET['kategori'] ?? '';

$sql = "SELECT p.*, c.nama_category FROM products p
        LEFT JOIN categories c ON p.id_category = c.id_category
        WHERE p.is_active = 1";
$params = [];
if ($filter_cat !== '') {
    $sql .= ' AND p.id_category = ?';
    $params[] = $filter_cat;
}
$sql .= ' ORDER BY c.nama_category, p.nama_product';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head">
            <h2>Menu Sweet Lissa</h2>
            <a href="pesan.php" class="btn btn-primary btn-sm" data-po-open <?= $po_active ? '' : 'hidden' ?>>Pesan Sekarang</a>
            <p class="hero-note" data-po-closed <?= $po_active ? 'hidden' : '' ?>>Pre-order sedang ditutup.</p>
        </div>

        <div class="filter-pills">
            <a href="menu.php" class="<?= $filter_cat === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a href="menu.php?kategori=<?= urlencode($cat['id_category']) ?>"
                   class="<?= $filter_cat === $cat['id_category'] ? 'active' : '' ?>">
                    <?= h($cat['nama_category']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="product-grid">
            <?php foreach ($products as $p): ?>
                <div class="product-card">
                    <?php if (!empty($p['foto']) && is_file(__DIR__ . '/assets/uploads/products/' . $p['foto'])): ?>
                        <div class="product-photo">
                            <img src="assets/uploads/products/<?= h($p['foto']) ?>" alt="<?= h($p['nama_product']) ?>" style="width:100%;height:100%;object-fit:cover;">
                        </div>
                    <?php endif; ?>
                    <div class="product-body">
                        <span class="product-cat"><?= h($p['nama_category'] ?? '') ?></span>
                        <span class="product-name"><?= h($p['nama_product']) ?></span>
                        <?php if (trim((string) ($p['deskripsi'] ?? '')) !== ''): ?>
                            <span class="product-desc"><?= h($p['deskripsi']) ?></span>
                        <?php endif; ?>
                        <span class="product-price"><?= format_rupiah($p['harga']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$products): ?>
                <div class="empty-state" style="grid-column:1/-1;">Produk belum tersedia pada kategori ini.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
