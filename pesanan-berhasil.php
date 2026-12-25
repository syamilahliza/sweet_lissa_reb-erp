<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Detail Pesanan';
$active_page = 'cek-pesanan';
customer_require_login();

$id_order = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['batalkan', 'lapor_bayar'], true)) {
    $target = is_string($_POST['id_order'] ?? null) ? $_POST['id_order'] : '';
    $check = $target !== '' ? get_order_with_items($pdo, $target) : null;
    if (!$check || !customer_owns_order($check)) {
        header('Location: cek-pesanan.php');
        exit;
    }
    $feedback = ['id' => $target, 'action' => $_POST['action'], 'success' => false, 'text' => ''];
    if (!customer_check_csrf()) {
        $feedback['text'] = 'Formulir kedaluwarsa. Silakan ulangi tindakan.';
    } else {
        try {
            if ($_POST['action'] === 'batalkan') {
                $feedback['success'] = cancel_order($pdo, $target);
                $feedback['text'] = $feedback['success'] ? 'Pesanan dibatalkan.' : 'Pesanan tidak dapat dibatalkan karena statusnya telah berubah.';
            } else {
                $feedback['success'] = report_payment($pdo, $target);
                if ($feedback['success']) {
                    $feedback['text'] = 'Pembayaran berhasil dilaporkan.';
                } else {
                    $latest = get_order_with_items($pdo, $target);
                    if ($latest && $latest['status_order'] === 'Dibatalkan') {
                        $feedback['text'] = 'Pesanan sudah dibatalkan. Hubungi Sweet Lissa jika telah membayar.';
                    } elseif ($latest && in_array($latest['status_pembayaran'], ['Menunggu Verifikasi', 'Lunas'], true)) {
                        $feedback['text'] = 'Pembayaran sudah dilaporkan.';
                    } else {
                        $feedback['text'] = 'Pembayaran tidak dapat dilaporkan. Periksa status dan batas pembayaran.';
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('Sweet Lissa order action: ' . $e->getMessage());
            $feedback['text'] = 'Tindakan gagal karena gangguan sistem. Coba lagi nanti.';
        }
    }
    $_SESSION['sl_order_feedback'] = $feedback;
    header('Location: pesanan-berhasil.php?id=' . urlencode($target));
    exit;
}

$order = $id_order !== '' ? get_order_with_items($pdo, $id_order) : null;
if (!$order || !customer_owns_order($order)) {
    $order = null;
    http_response_code(404);
}

$feedback = $_SESSION['sl_order_feedback'] ?? null;
unset($_SESSION['sl_order_feedback']);
$payment_report_feedback = $feedback && ($feedback['action'] ?? '') === 'lapor_bayar' && $feedback['success'];
// A report notification must not contradict a status advanced before this page loads.
if ($payment_report_feedback && (!$order || $order['status_pembayaran'] !== 'Menunggu Verifikasi'
    || $order['status_order'] !== 'Menunggu Konfirmasi')) {
    $feedback = null;
}
$just_created = $order && ($_SESSION['sl_checkout_completed'] ?? null) === $order['id_order'];
if ($just_created) { unset($_SESSION['sl_checkout_completed']); }
require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap" style="max-width:640px;">
        <?php if (!$order): ?>
            <div class="empty-state card">
                <h2 style="font-size:20px;margin-bottom:10px;">Pesanan tidak ditemukan</h2>
                <p>Buka Pesanan Saya untuk melihat daftar pesanan.</p>
                <a href="cek-pesanan.php" class="btn btn-outline btn-sm" style="margin-top:16px;">Ke Pesanan Saya</a>
            </div>
        <?php else: ?>
            <div class="section-head">
                <?php if ($just_created): ?><span class="badge badge-sage" style="margin-bottom:14px;">Langkah 4 dari 4</span><?php endif; ?>
                <h2><?= $just_created ? 'Pesanan Tercatat' : 'Detail Pesanan' ?></h2>
            </div>

            <?php if ($feedback && $feedback['id'] === $order['id_order']): ?>
                <div <?= $payment_report_feedback ? 'id="payment-report-feedback"' : '' ?> role="status" class="alert <?= $feedback['success'] ? 'alert-success' : 'alert-error' ?>"><?= h($feedback['text']) ?></div>
            <?php endif; ?>

            <?php
            $show_cancel   = true;
            $cancel_action = 'pesanan-berhasil.php';
            $poll_query    = 'id=' . urlencode($order['id_order']);
            require __DIR__ . '/customer/includes/order-status-partial.php';
            ?>

            <a href="cek-pesanan.php?tab=<?= in_array($order['status_order'], ['Selesai', 'Dibatalkan'], true) ? 'riwayat' : 'aktif' ?>" class="btn btn-outline" style="width:100%;justify-content:center;">Kembali ke Pesanan Saya</a>
        <?php endif; ?>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
