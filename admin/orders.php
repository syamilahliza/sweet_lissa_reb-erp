<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();
expire_stale_orders($pdo); // pesanan kedaluwarsa dibatalkan otomatis & melepas kuota

$page_title  = 'Pesanan';
$active_menu = 'orders';

$success = '';
$error   = '';

// Update status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $id_order    = $_POST['id_order'] ?? '';
    $status_baru = $_POST['status_baru'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE id_order = ?');
    $stmt->execute([$id_order]);
    $order = $stmt->fetch();

    // Alur status yang diizinkan (sesuai brief bagian I & K)
    $alur_valid = [
        'Menunggu Konfirmasi' => ['Diproses', 'Dibatalkan'],
        'Diproses'            => ['Siap'],
        'Siap'                => ['Selesai'],
    ];

    if (!$order) {
        $error = 'Pesanan tidak ditemukan.';
    } elseif (!isset($alur_valid[$order['status_order']]) || !in_array($status_baru, $alur_valid[$order['status_order']], true)) {
        $error = 'Status pesanan sudah berubah. Periksa status terbaru sebelum melanjutkan.';
    } elseif ($status_baru === 'Diproses'
              && $order['metode_pembayaran'] === 'Qris' && ($order['waktu_bayar'] ?? '') === 'Sekarang'
              && $order['status_pembayaran'] !== 'Lunas') {
        $error = 'Verifikasi pembayaran QRIS sebelum mengonfirmasi pesanan.';
    } else {
        // Kuota TIDAK diubah di sini: kuota sudah ter-reserve saat customer membuat order,
        // dan otomatis dilepas jika order berstatus Dibatalkan.
        try {
            if ($status_baru === 'Dibatalkan') {
                // tetap tersimpan sebagai riwayat; alasan otomatis (jika ada) tidak ditimpa
                $stmt = $pdo->prepare("UPDATE orders SET status_order = ?, alasan_batal = COALESCE(alasan_batal, 'Dibatalkan oleh admin') WHERE id_order = ?");
            } else {
                $stmt = $pdo->prepare('UPDATE orders SET status_order = ? WHERE id_order = ?');
            }
            $stmt->execute([$status_baru, $id_order]);
            $success = "Status pesanan {$id_order} berhasil diubah menjadi \"{$status_baru}\".";
        } catch (Exception $e) {
            error_log('Sweet Lissa order update: ' . $e->getMessage());
            $error = 'Status pesanan belum berubah karena gangguan sistem.';
        }
    }
}

// Verifikasi pembayaran oleh admin: status Lunas HANYA diset di sini (dan di Detail Pesanan),
// setelah admin memastikan dana benar-benar masuk. Customer tidak bisa mengubahnya sendiri.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tandai_lunas') {
    $id_order = $_POST['id_order'] ?? '';
    if (admin_mark_paid($pdo, $id_order)) {
        $success = "Pembayaran pesanan {$id_order} ditandai Lunas.";
    } else {
        $error = 'Pembayaran tidak dapat ditandai lunas. Periksa status pembayaran dan pesanan terlebih dahulu.';
    }
}

$filter_status = $_GET['status'] ?? '';

$sql = 'SELECT o.*, c.nama_customer, c.no_telp
        FROM orders o
        JOIN customers c ON o.id_customer = c.id_customer';
$params = [];
if ($filter_status !== '') {
    $sql .= ' WHERE o.status_order = ?';
    $params[] = $filter_status;
}
$sql .= ' ORDER BY o.tgl_order DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$status_tabs = ['' => 'Semua', 'Menunggu Konfirmasi' => 'Menunggu Konfirmasi', 'Diproses' => 'Diproses', 'Siap' => 'Siap', 'Selesai' => 'Selesai', 'Dibatalkan' => 'Dibatalkan'];

require __DIR__ . '/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="card">
    <div class="filter-tabs">
        <?php foreach ($status_tabs as $value => $label): ?>
            <a href="orders.php<?= $value !== '' ? '?status=' . urlencode($value) : '' ?>"
               class="<?= $filter_status === $value ? 'active' : '' ?>"><?= h($label) ?></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
        <h2>Daftar Pesanan</h2>
        <span class="text-muted" id="last-updated">Diperbarui otomatis</span>
    </div>
    <div class="table-scroll">
    <table class="data-table">
        <thead>
            <tr>
                <th>No. Pesanan</th><th>Pelanggan</th><th>WhatsApp</th><th>Tanggal</th>
                <th>Total</th><th>Pengambilan</th><th>Pembayaran</th><th>Status</th><th>Aksi</th>
            </tr>
        </thead>
        <tbody id="orders-body">
        <?php require __DIR__ . '/includes/orders_rows.php'; ?>
        </tbody>
    </table>
    </div>
</div>

<script src="../assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/../assets/js/poll.js') ?: 1 ?>"></script>
<script>
(function () {
    var body = document.getElementById('orders-body');
    var stamp = document.getElementById('last-updated');
    var last = null; // HTML terakhir dari server, untuk mendeteksi perubahan
    var url = 'api.php?r=orders&status=<?= urlencode($filter_status) ?>';

    slPoll(function () {
        return fetch(url, { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.text() : null; })
            .then(function (html) {
                if (html === null) return;
                // Hanya ganti isi tabel jika data dari server berubah
                if (html !== last) { body.innerHTML = html; last = html; }
                stamp.textContent = 'Diperbarui otomatis, terakhir pukul ' + new Date().toLocaleTimeString('id-ID');
            });
    }, 5000);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
