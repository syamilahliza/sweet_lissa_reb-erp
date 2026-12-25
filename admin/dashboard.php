<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();

$page_title  = 'Dashboard';
$active_menu = 'dashboard';

$success = '';
$error   = '';

// Kontrol PO. mode: tutup | lanjut (buka lagi periode yang sama) | baru (periode baru, kuota terpakai reset)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_po') {
    $mode = $_POST['mode'] ?? '';

    if ($mode === 'tutup') {
        $pdo->exec("UPDATE pengaturan_po SET status_po = 'Tutup' WHERE id = 1");
        $success = 'Pre-order ditutup.';
    } elseif ($mode === 'baru') {
        $pdo->exec("UPDATE pengaturan_po SET status_po = 'Buka', periode_mulai = NOW() WHERE id = 1");
        $success = 'Periode pre-order baru dibuka.';
    } elseif ($mode === 'lanjut') {
        $k = get_kuota_info($pdo);
        if ($k['sisa'] <= 0) {
            $error = 'Kuota periode ini telah terpenuhi. Tambah kuota atau mulai periode baru.';
        } else {
            $pdo->exec("UPDATE pengaturan_po SET status_po = 'Buka' WHERE id = 1");
            $success = "PO dilanjutkan. Sisa kuota {$k['sisa']} pcs.";
        }
    }
}

$status_po = $pdo->query('SELECT status_po FROM pengaturan_po WHERE id = 1')->fetchColumn();
$status_po = $status_po ?: 'Tutup';

$menunggu_konfirmasi = (int) $pdo->query(
    "SELECT COUNT(*) FROM orders WHERE status_order = 'Menunggu Konfirmasi'"
)->fetchColumn();

$sedang_diproses = (int) $pdo->query(
    "SELECT COUNT(*) FROM orders WHERE status_order = 'Diproses'"
)->fetchColumn();

$total_produk = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();

$pendapatan_bulan_ini = get_pendapatan_bulan_ini($pdo);
$kuota = get_kuota_info($pdo);
$perlu_verifikasi = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status_pembayaran = 'Menunggu Verifikasi' AND status_order != 'Dibatalkan'")->fetchColumn();

require __DIR__ . '/includes/header.php';
?>

<?php $masalah_db = migration_problems($pdo); $masalah_akun = customer_account_migration_problem($pdo); ?>
<?php if ($masalah_akun !== ''): ?>
    <div class="alert alert-error">
        Akses pelanggan belum siap. <?= $masalah_akun === 'unknown' ? 'Struktur database tidak dapat diperiksa.' : 'Jalankan database/' . h($masalah_akun) . ' untuk memperbarui akun pelanggan.' ?>
    </div>
<?php endif; ?>
<?php if ($masalah_db): ?>
    <?php error_log('Sweet Lissa: ' . implode(' | ', $masalah_db)); ?>
    <div class="alert alert-error">
        Sebagian fungsi belum siap digunakan. Hubungi pengelola sistem sebelum menerima pesanan.
    </div>
<?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="card">
    <h2>Status PO (Pre-Order)</h2>
    <p>
        Status saat ini:
        <span class="badge <?= $status_po === 'Buka' ? 'badge-active' : 'badge-inactive' ?>"><?= h($status_po) ?></span>
    </p>
    <p class="text-muted">Pre-order ditutup otomatis saat kuota terpenuhi.</p>
    <?php if ($status_po === 'Buka'): ?>
        <form method="POST">
            <input type="hidden" name="action" value="toggle_po">
            <input type="hidden" name="mode" value="tutup">
            <button type="submit" class="btn-danger">Tutup PO</button>
        </form>
    <?php else: ?>
        <?php if ($kuota['terpakai'] > 0 && $kuota['sisa'] <= 0): ?>
            <p class="text-muted"><b>Kuota <?= (int) $kuota['total'] ?> pcs telah terpenuhi.</b></p>
        <?php endif; ?>
        <div class="po-actions">
            <?php if ($kuota['terpakai'] > 0 && $kuota['sisa'] > 0): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="toggle_po">
                    <input type="hidden" name="mode" value="lanjut">
                    <button type="submit" class="btn-confirm">Lanjutkan PO (sisa <?= (int) $kuota['sisa'] ?> pcs)</button>
                </form>
            <?php endif; ?>
            <form method="POST" <?= $kuota['terpakai'] > 0 ? 'onsubmit="return confirm(\'Mulai PO baru akan mereset kuota terpakai (' . (int) $kuota['terpakai'] . ' pcs) ke 0. Pesanan lama tetap tersimpan. Lanjutkan?\');"' : '' ?>>
                <input type="hidden" name="action" value="toggle_po">
                <input type="hidden" name="mode" value="baru">
                <button type="submit" class="<?= $kuota['terpakai'] > 0 ? 'btn-secondary' : 'btn-confirm' ?>"><?= $kuota['terpakai'] > 0 ? 'Mulai PO Baru' : 'Buka PO' ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>

<div class="stats-grid">
    <div class="card stat-box">
        <span class="stat-icon stat-icon-toffee">⏳</span>
        <span class="stat-label">Menunggu Konfirmasi</span>
        <span class="stat-value" data-stat="menunggu"><?= h($menunggu_konfirmasi) ?></span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-sage">🔥</span>
        <span class="stat-label">Sedang Diproses</span>
        <span class="stat-value" data-stat="diproses"><?= h($sedang_diproses) ?></span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-rose">🍪</span>
        <span class="stat-label">Total Produk</span>
        <span class="stat-value" data-stat="produk"><?= h($total_produk) ?></span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-rose">🔔</span>
        <span class="stat-label">Verifikasi Pembayaran</span>
        <span class="stat-value" data-stat="verifikasi"><?= $perlu_verifikasi ?></span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-sage">📦</span>
        <span class="stat-label">Kuota Tersisa</span>
        <span class="stat-value" data-stat="kuota"><?= (int) $kuota['sisa'] ?> / <?= (int) $kuota['total'] ?> pcs</span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-cocoa">💰</span>
        <span class="stat-label">Pendapatan Bulan Ini (Lunas)</span>
        <span class="stat-value" data-stat="pendapatan" style="font-size:20px;"><?= format_rupiah($pendapatan_bulan_ini) ?></span>
    </div>
</div>

<script src="../assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/../assets/js/poll.js') ?: 1 ?>"></script>
<script>
slPoll(function () {
    return fetch('api.php?r=stats', { cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
            if (!d) return;
            document.querySelectorAll('[data-stat]').forEach(function (el) {
                var v = d[el.dataset.stat];
                if (v !== undefined && el.textContent !== String(v)) el.textContent = v;
            });
        });
}, 5000);
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
