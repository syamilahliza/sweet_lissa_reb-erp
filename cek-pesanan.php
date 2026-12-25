<?php
// Old URL retained to keep existing website links functional.
require_once __DIR__ . '/customer/includes/init.php';
$page_title = 'Pesanan Saya';
$active_page = 'cek-pesanan';
customer_require_login();

expire_stale_orders($pdo);
$stmt = $pdo->prepare('SELECT * FROM orders WHERE id_customer = ? ORDER BY tgl_order DESC, id_order DESC');
$stmt->execute([$_SESSION['sl_customer']['id_customer']]);
$orders = $stmt->fetchAll();
$stmt = $pdo->prepare('SELECT od.id_order, od.qty, p.nama_product FROM order_details od
    JOIN orders o ON o.id_order = od.id_order JOIN products p ON p.id_product = od.id_product
    WHERE o.id_customer = ? ORDER BY od.id_order, od.id_detail');
$stmt->execute([$_SESSION['sl_customer']['id_customer']]);
$items_by_order = [];
foreach ($stmt->fetchAll() as $item) { $items_by_order[$item['id_order']][] = $item; }

$active = $history = [];
foreach ($orders as $order) {
    if (in_array($order['status_order'], ['Selesai', 'Dibatalkan'], true)) { $history[] = $order; }
    else { $active[] = $order; }
}
$tab = $_GET['tab'] ?? '';
$filter = $tab === 'riwayat' || ($tab !== 'aktif' && !$active && $history) ? 'riwayat' : 'aktif';
$list = $filter === 'riwayat' ? $history : $active;
require __DIR__ . '/customer/includes/header.php';
?>
<section class="tight">
    <div class="wrap" style="max-width:790px;">
        <div class="section-head">
            <h2>Pesanan Saya</h2>
        </div>
        <div class="account-tabs order-tabs">
            <a class="<?= $filter === 'aktif' ? 'active' : '' ?>" href="cek-pesanan.php?tab=aktif">Pesanan Aktif (<?= count($active) ?>)</a>
            <a class="<?= $filter === 'riwayat' ? 'active' : '' ?>" href="cek-pesanan.php?tab=riwayat">Riwayat (<?= count($history) ?>)</a>
        </div>
        <?php if (!$list): ?>
            <div class="empty-state card">
                <h2 style="font-size:20px;margin-bottom:10px;"><?= $filter === 'aktif' ? 'Belum ada pesanan aktif' : 'Belum ada riwayat pesanan' ?></h2>
                <a class="btn btn-outline btn-sm" style="margin-top:16px;" href="menu.php">Lihat Menu</a>
            </div>
        <?php endif; ?>
        <?php foreach ($list as $order): $info = order_status_info($order); ?>
            <article class="card history-card">
                <div class="history-top">
                    <div><h3 style="font-size:18px;"><?= h($order['id_order']) ?></h3><p class="account-help" style="margin:4px 0;"><?= h(date('d/m/Y H:i', strtotime($order['tgl_order']))) ?></p></div>
                    <span class="status-pill <?= h($info['status_class']) ?>"><?= h($info['status_order']) ?></span>
                </div>
                <div class="history-items">
                    <?php foreach ($items_by_order[$order['id_order']] ?? [] as $item): ?>
                        <div><?= h($item['nama_product']) ?> &times; <?= (int) $item['qty'] ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="history-top" style="align-items:center;">
                    <div><strong><?= format_rupiah($order['total_bayar']) ?></strong>
                        <?php if ($info['pay_label'] !== ''): ?><p class="account-help" style="font-size:12px;margin:4px 0 0;"><?= h($info['pay_label']) ?></p><?php endif; ?>
                    </div>
                    <a href="pesanan-berhasil.php?id=<?= urlencode($order['id_order']) ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
                </div>
            </article>
        <?php endforeach; ?>
        <a href="pesan.php" class="btn btn-primary" style="margin-top:16px;width:100%;justify-content:center;" data-po-open <?= get_status_po($pdo) === 'Buka' ? '' : 'hidden' ?>>Pesan Lagi</a>
    </div>
</section>
<script src="assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/assets/js/poll.js') ?: 1 ?>"></script>
<script>
(function () {
    var current = <?= json_encode(customer_orders_signature($orders)) ?>;
    slPoll(function () {
        return fetch('pesanan-status.php', {cache: 'no-store'})
            .then(function (response) {
                if (response.status === 401) {
                    location.replace('masuk.php?tujuan=pesanan&mode=masuk');
                    return null;
                }
                return response.ok ? response.json() : null;
            })
            .then(function (data) {
                if (data && data.signature && data.signature !== current) location.reload();
            });
    }, 8000);
})();
</script>
<?php require __DIR__ . '/customer/includes/footer.php'; ?>
