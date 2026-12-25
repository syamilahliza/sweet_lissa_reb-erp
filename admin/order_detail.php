<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();
expire_stale_orders($pdo);

$page_title  = 'Detail Pesanan';
$active_menu = 'orders';

$id_order = $_GET['id'] ?? '';

// Status Lunas HANYA diset admin, setelah memastikan dana benar-benar masuk.
// Klaim yang tidak valid ditangani manual: hubungi customer lewat WhatsApp, atau batalkan pesanan.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tandai_lunas') {
    $payment_success = admin_mark_paid($pdo, $id_order);
    $payment_feedback = $payment_success
        ? 'Pembayaran ditandai lunas.'
        : 'Pembayaran tidak dapat ditandai lunas. Periksa status terbaru.';
}

$stmt = $pdo->prepare(
    'SELECT o.*, c.nama_customer, c.no_telp
     FROM orders o
     JOIN customers c ON o.id_customer = c.id_customer
     WHERE o.id_order = ?'
);
$stmt->execute([$id_order]);
$order = $stmt->fetch();

if (!$order) {
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">Pesanan tidak ditemukan.</div>';
    echo '<a href="orders.php" class="back-link">&larr; Kembali ke Daftar Pesanan</a>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$items_stmt = $pdo->prepare(
    'SELECT od.*, p.nama_product
     FROM order_details od
     JOIN products p ON od.id_product = p.id_product
     WHERE od.id_order = ?'
);
$items_stmt->execute([$id_order]);
$items = $items_stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<a href="orders.php" class="back-link">&larr; Kembali ke Daftar Pesanan</a>

<?php if (isset($payment_feedback)): ?><div class="alert <?= $payment_success ? 'alert-success' : 'alert-error' ?>"><?= h($payment_feedback) ?></div><?php endif; ?>
<div class="card">
    <h2>Pesanan <?= h($order['id_order']) ?></h2>
    <table class="detail-table">
        <tr><th>Pelanggan</th><td><?= h($order['nama_customer']) ?></td></tr>
        <tr><th>WhatsApp</th><td>
            <?= h($order['no_telp']) ?>
            <a class="btn-small" style="margin-left:10px;" target="_blank" rel="noopener"
               href="https://wa.me/<?= h(normalize_phone($order['no_telp'])) ?>?text=<?= h(rawurlencode('Halo ' . $order['nama_customer'] . ', ini Sweet Lissa. Terkait pesanan ' . $order['id_order'] . ': ')) ?>">Hubungi via WhatsApp</a>
        </td></tr>
        <tr><th>Tanggal Pesanan</th><td><?= h(format_tanggal($order['tgl_order'])) ?></td></tr>
        <tr><th>Metode Pengambilan</th><td><?= h($order['metode_pengambilan']) ?></td></tr>
        <?php if ($order['metode_pengambilan'] === 'Diantar'): ?>
            <tr><th>Alamat</th><td><?= h($order['alamat_pengantaran']) ?></td></tr>
        <?php endif; ?>
        <tr>
            <th>Metode Pembayaran</th>
            <td>
                <?= h($order['metode_pembayaran']) ?>
                <?php if ($order['metode_pembayaran'] === 'Qris' && $order['waktu_bayar']): ?>
                    (<?= h($order['waktu_bayar']) ?>)
                <?php endif; ?>
            </td>
        </tr>
        <tr><th>Status Pembayaran</th><td>
            <?= h($order['status_pembayaran']) ?>
            <?php if (admin_can_mark_paid($order)): ?>
            <form method="POST" class="inline" style="margin-left:10px;" onsubmit="return confirm('Pastikan pembayaran benar-benar sudah masuk (mutasi rekening atau uang tunai diterima). Tandai Lunas?');">
                <input type="hidden" name="action" value="tandai_lunas">
                <button type="submit" class="btn-small btn-confirm">Tandai Lunas</button>
            </form>
            <?php endif; ?>
        </td></tr>
        <?php if (!empty($order['alasan_batal'])): ?>
        <tr><th>Alasan Batal</th><td><?= h($order['alasan_batal']) ?></td></tr>
        <?php endif; ?>
        <tr>
            <th>Status Pesanan</th>
            <td>
                <span class="badge badge-status-<?= h(strtolower(str_replace(' ', '-', $order['status_order']))) ?>">
                    <?= h($order['status_order']) ?>
                </span>
            </td>
        </tr>
        <?php if (!in_array($order['status_order'], ['Selesai','Dibatalkan'], true)): ?>
        <tr><th>Tindakan</th><td><?php $o = $order; require __DIR__ . '/includes/order_actions.php'; ?></td></tr>
        <?php endif; ?>
    </table>
</div>

<div class="card">
    <h2>Detail Produk</h2>
    <table class="data-table">
        <thead><tr><th>Produk</th><th>Qty</th><th>Harga Satuan</th><th>Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
            <tr>
                <td><?= h($it['nama_product']) ?></td>
                <td><?= h($it['qty']) ?></td>
                <td><?= format_rupiah($it['harga']) ?></td>
                <td><?= format_rupiah($it['subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="3">Total</th><th><?= format_rupiah($order['total_bayar']) ?></th></tr>
        </tfoot>
    </table>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
