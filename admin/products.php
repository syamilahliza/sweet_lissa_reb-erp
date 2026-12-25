<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();

$page_title  = 'Kelola Produk';
$active_menu = 'products';

$success = '';
$error   = '';

$upload_dir = __DIR__ . '/../assets/uploads/products/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Tambah / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan') {
    $id          = trim($_POST['id_product'] ?? '');
    $nama        = trim($_POST['nama_product'] ?? '');
    $harga       = trim($_POST['harga'] ?? '');
    $deskripsi   = trim($_POST['deskripsi'] ?? '');
    $id_category = trim($_POST['id_category'] ?? '');
    $is_active   = isset($_POST['is_active']) ? 1 : 0;

    if ($nama === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif ($harga === '') {
        $error = 'Harga produk wajib diisi.';
    } elseif ($id_category === '') {
        $error = 'Pilih kategori produk.';
    } elseif (!is_numeric($harga) || (float) $harga < 0) {
        $error = 'Harga harus berupa angka yang valid.';
    } else {
        // Upload foto (opsional)
        $foto_name = null;
        if (!empty($_FILES['foto']['name'])) {
            $ext     = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($ext, $allowed, true)) {
                $error = 'Format foto harus jpg, jpeg, png, atau webp.';
            } else {
                $foto_name = uniqid('prod_', true) . '.' . $ext;
                move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $foto_name);
            }
        }

        if ($error === '') {
            if ($id === '') {
                $new_id = generate_next_id($pdo, 'products', 'id_product', 'PRD');
                $stmt = $pdo->prepare(
                    'INSERT INTO products (id_product, nama_product, harga, stok, deskripsi, id_category, foto, is_active)
                     VALUES (?, ?, ?, 0, ?, ?, ?, ?)'
                );
                $stmt->execute([$new_id, $nama, $harga, $deskripsi !== '' ? $deskripsi : null, $id_category, $foto_name, $is_active]);
                $success = 'Produk berhasil ditambahkan.';
            } else {
                if ($foto_name) {
                    $stmt = $pdo->prepare(
                        'UPDATE products SET nama_product=?, harga=?, deskripsi=?, id_category=?, foto=?, is_active=? WHERE id_product=?'
                    );
                    $stmt->execute([$nama, $harga, $deskripsi !== '' ? $deskripsi : null, $id_category, $foto_name, $is_active, $id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE products SET nama_product=?, harga=?, deskripsi=?, id_category=?, is_active=? WHERE id_product=?'
                    );
                    $stmt->execute([$nama, $harga, $deskripsi !== '' ? $deskripsi : null, $id_category, $is_active, $id]);
                }
                $success = 'Produk berhasil diperbarui.';
            }
        }
    }
}

// Hapus
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'hapus') {
    $id = $_POST['id_product'] ?? '';

    $check = $pdo->prepare('SELECT COUNT(*) FROM order_details WHERE id_product = ?');
    $check->execute([$id]);

    if ($check->fetchColumn() > 0) {
        $error = 'Produk memiliki riwayat transaksi. Nonaktifkan untuk menyembunyikannya dari menu.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id_product = ?');
        $stmt->execute([$id]);
        $success = 'Produk berhasil dihapus.';
    }
}

$editing = null;
if (!empty($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id_product = ?');
    $stmt->execute([$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY nama_category')->fetchAll();

$products = $pdo->query(
    'SELECT p.*, c.nama_category
     FROM products p
     LEFT JOIN categories c ON p.id_category = c.id_category
     ORDER BY p.id_product'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="card">
    <h2><?= $editing ? 'Edit Produk' : 'Tambah Produk' ?></h2>
    <form method="POST" enctype="multipart/form-data" class="stacked-form">
        <input type="hidden" name="action" value="simpan">
        <input type="hidden" name="id_product" value="<?= h($editing['id_product'] ?? '') ?>">

        <label>Nama Produk</label>
        <input type="text" name="nama_product" value="<?= h($editing['nama_product'] ?? '') ?>" required>

        <label>Kategori</label>
        <select name="id_category" required>
            <option value="">-- Pilih Kategori --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= h($cat['id_category']) ?>" <?= (($editing['id_category'] ?? '') === $cat['id_category']) ? 'selected' : '' ?>>
                    <?= h($cat['nama_category']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Harga (Rp)</label>
        <input type="number" name="harga" min="0" step="1" value="<?= h($editing['harga'] ?? '') ?>" required>

        <label>Deskripsi (opsional)</label>
        <textarea name="deskripsi" rows="3"><?= h($editing['deskripsi'] ?? '') ?></textarea>

        <label>Foto Produk <?= $editing ? '(opsional, unggah untuk mengganti)' : '' ?></label>
        <input type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
        <?php if (!empty($editing['foto'])): ?>
            <img src="../assets/uploads/products/<?= h($editing['foto']) ?>" class="preview-thumb" alt="Foto saat ini">
        <?php endif; ?>

        <label class="checkbox-label">
            <input type="checkbox" name="is_active" value="1" <?= (($editing['is_active'] ?? 1) == 1) ? 'checked' : '' ?>>
            Tampilkan di halaman Menu (aktif)
        </label>

        <div class="form-actions">
            <button type="submit"><?= $editing ? 'Simpan Perubahan' : 'Tambah' ?></button>
            <?php if ($editing): ?><a href="products.php" class="btn-secondary">Batal</a><?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h2>Daftar Produk</h2>
    <table class="data-table">
        <thead>
            <tr><th>ID</th><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td><?= h($p['id_product']) ?></td>
                <td>
                    <?php if ($p['foto']): ?>
                        <img src="../assets/uploads/products/<?= h($p['foto']) ?>" class="table-thumb" alt="">
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td><?= h($p['nama_product']) ?></td>
                <td><?= h($p['nama_category'] ?? '-') ?></td>
                <td><?= format_rupiah($p['harga']) ?></td>
                <td>
                    <?= $p['is_active']
                        ? '<span class="badge badge-active">Aktif</span>'
                        : '<span class="badge badge-inactive">Nonaktif</span>' ?>
                </td>
                <td class="actions">
                    <a href="products.php?edit=<?= urlencode($p['id_product']) ?>" class="btn-small">Edit</a>
                    <form method="POST" class="inline" onsubmit="return confirm('Hapus produk ini?');">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id_product" value="<?= h($p['id_product']) ?>">
                        <button type="submit" class="btn-small btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?>
            <tr><td colspan="8" class="empty-row">Belum ada produk.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
