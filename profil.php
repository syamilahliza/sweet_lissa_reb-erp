<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title = 'Profil Saya';
$active_page = 'akun';
customer_require_login('profil');
$customer = $_SESSION['sl_customer'];
$back_checkout = (($_GET['kembali'] ?? $_POST['kembali'] ?? '') === 'checkout' && !empty($_SESSION['sl_cart']));
$error = '';
$success = '';
$name = $customer['nama'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!customer_check_csrf()) {
        $error = 'Halaman sudah tidak berlaku. Silakan coba kembali.';
    } elseif (($_POST['action'] ?? '') === 'keluar') {
        customer_logout($pdo);
        header('Location: index.php');
        exit;
    } elseif (($_POST['action'] ?? '') === 'simpan') {
        $name = trim((string) ($_POST['nama'] ?? ''));
        if ($name === '') {
            $error = 'Nama wajib diisi.';
        } elseif (strlen($name) > 100) {
            $error = 'Nama maksimal 100 karakter.';
        } else {
            $stmt = $pdo->prepare('UPDATE customers SET nama_customer = ? WHERE id_customer = ?');
            $stmt->execute([$name, $customer['id_customer']]);
            $_SESSION['sl_customer']['nama'] = $name;
            if ($back_checkout) {
                header('Location: checkout.php');
                exit;
            }
            $success = 'Nama berhasil diperbarui.';
        }
    }
}
$stmt = $pdo->prepare("SELECT alamat_pengantaran FROM orders WHERE id_customer = ? AND metode_pengambilan = 'Diantar'
    AND alamat_pengantaran IS NOT NULL AND alamat_pengantaran <> '' AND status_order <> 'Dibatalkan'
    ORDER BY tgl_order DESC, id_order DESC LIMIT 1");
$stmt->execute([$customer['id_customer']]);
$last_address = $stmt->fetchColumn();
require __DIR__ . '/customer/includes/header.php';
?>
<section class="tight">
    <div class="wrap">
        <div class="section-head"><h2>Profil Saya</h2></div>
        <div class="card account-card">
            <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
            <form method="POST" action="profil.php">
                <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
                <input type="hidden" name="action" value="simpan">
                <input type="hidden" name="kembali" value="<?= $back_checkout ? 'checkout' : '' ?>">
                <div class="form-field"><label for="nama">Nama</label><input id="nama" name="nama" maxlength="100" value="<?= h($name) ?>" required></div>
                <div class="form-field"><label>Nomor WhatsApp</label><p class="account-address"><?= h($customer['no_telp']) ?></p></div>
                <div class="form-field"><label>Alamat Pengantaran Terakhir</label><p class="account-address"><?= h($last_address ?: 'Belum ada alamat pengantaran.') ?></p></div>
                <p class="account-help" style="font-size:12.5px;">Alamat dapat diubah saat checkout.</p>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;"><?= $back_checkout ? 'Simpan & Kembali ke Checkout' : 'Simpan Perubahan' ?></button>
            </form>
            <?php if ($back_checkout): ?><a class="btn btn-outline btn-sm" style="margin-top:12px;" href="checkout.php">Kembali ke Checkout</a><?php endif; ?>
            <hr style="border:0;border-top:1px solid var(--line);margin:24px 0;">
            <a href="cek-pesanan.php" class="btn btn-outline" style="width:100%;justify-content:center;">Pesanan Saya</a>
            <form method="POST" style="margin-top:12px;">
                <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>"><input type="hidden" name="action" value="keluar">
                <button type="submit" class="btn btn-text-danger" style="width:100%;justify-content:center;">Keluar dari Akun</button>
            </form>
        </div>
    </div>
</section>
<?php require __DIR__ . '/customer/includes/footer.php'; ?>
