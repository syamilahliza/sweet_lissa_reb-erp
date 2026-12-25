<?php
// Variabel yang diharapkan sudah di-set oleh pemanggil:
// $order         : hasil get_order_with_items() (termasuk 'items')
// $show_cancel   : bool - tampilkan area tombol Batalkan
// $cancel_action : URL action form batalkan
// $cancel_hidden : (opsional) array name => value, field hidden tambahan untuk form batalkan
// $poll_query    : query string untuk order-status.php, mis. "id=ORD-001"

$info          = order_status_info($order);
$cancel_hidden = $cancel_hidden ?? [];
?>

<div class="card" style="margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
        <div>
            <p style="margin:0 0 4px;color:var(--cocoa-soft);font-size:13px;">Nomor Pesanan</p>
            <h2 style="font-size:22px;"><?= h($order['id_order']) ?></h2>
        </div>
        <span id="status-pill" class="status-pill <?= h($info['status_class']) ?>"><?= h($info['status_order']) ?></span>
    </div>
    <p id="status-message" aria-live="polite" style="color:var(--cocoa-soft);font-size:14px;margin:0;" <?= $info['message'] === '' ? 'hidden' : '' ?>><?= h($info['message']) ?></p>

    <div class="pay-block" id="pay-block" <?= $info['pay_label'] === '' ? 'hidden' : '' ?>>
        <span id="pay-pill" class="status-pill <?= h($info['pay_class']) ?>"><?= h($info['pay_label']) ?></span>
        <p id="pay-hint" <?= $info['pay_hint'] === '' ? 'hidden' : '' ?>><?= h($info['pay_hint']) ?></p>
    </div>
</div>

<div id="qris-card" class="card" style="margin-bottom:20px;text-align:center;<?= $info['show_qris'] ? '' : 'display:none;' ?>">
    <h3 style="font-size:16px;margin-bottom:12px;">Pembayaran QRIS</h3>
    <?php if (is_file(__DIR__ . '/../../' . QRIS_IMAGE)): ?>
        <img src="<?= h(QRIS_IMAGE) ?>?v=<?= (int) @filemtime(__DIR__ . '/../../' . QRIS_IMAGE) ?>" alt="QRIS Sweet Lissa"
             style="display:block;width:100%;max-width:280px;margin:0 auto 14px;border-radius:16px;border:1px solid var(--line);background:#fff;">
    <?php else: ?>
        <p style="font-size:14px;color:var(--cocoa-soft);margin:0 0 12px;">Kode QRIS belum tersedia. Hubungi Sweet Lissa untuk informasi pembayaran.</p>
        <a href="<?= h(whatsapp_link('Halo Sweet Lissa, saya ingin meminta informasi pembayaran untuk pesanan ' . $order['id_order'] . '.')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm" style="margin-bottom:14px;">Hubungi Sweet Lissa</a>
    <?php endif; ?>
    <p class="pay-deadline">Batas pembayaran: pukul <b id="pay-deadline"><?= h($info['pay_deadline'] ?? '') ?></b></p>
    <p class="pay-countdown" id="pay-countdown" <?= $info['pay_seconds_left'] === null ? 'hidden' : '' ?>>Sisa waktu: <b id="pay-countdown-time">--:--</b></p>
    <p style="font-weight:700;font-size:18px;color:var(--toffee-dark);">Total: <?= format_rupiah($order['total_bayar']) ?></p>
    <?php if (is_file(__DIR__ . '/../../' . QRIS_IMAGE)): ?><p style="font-size:13px;color:var(--cocoa-soft);">Pindai QRIS dan bayar sesuai total pesanan.</p><?php endif; ?>
    <form method="POST" action="<?= h($cancel_action) ?>" style="margin-top:16px;">
        <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
        <input type="hidden" name="id_order" value="<?= h($order['id_order']) ?>">
        <input type="hidden" name="action" value="lapor_bayar">
        <?php foreach ($cancel_hidden as $name => $value): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>">
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Saya Sudah Bayar</button>
    </form>
</div>

<div class="card" style="margin-bottom:20px;">
    <h3 style="font-size:16px;margin-bottom:14px;">Detail Pesanan</h3>
    <table class="data-table" style="width:100%;font-size:14px;">
        <?php foreach ($order['items'] as $it): ?>
            <tr>
                <td style="padding:8px 0;border-bottom:1px solid var(--line);"><?= h($it['nama_product']) ?> &times; <?= (int) $it['qty'] ?></td>
                <td style="padding:8px 0;border-bottom:1px solid var(--line);text-align:right;"><?= format_rupiah($it['subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <td style="padding:12px 0 0;font-weight:700;">Total</td>
            <td style="padding:12px 0 0;font-weight:700;text-align:right;color:var(--toffee-dark);"><?= format_rupiah($order['total_bayar']) ?></td>
        </tr>
    </table>
</div>

<div class="card" style="margin-bottom:20px;">
    <table class="detail-table" style="width:100%;">
        <tr><th style="width:160px;color:var(--cocoa-soft);">Pengambilan</th><td><?= h($order['metode_pengambilan']) ?></td></tr>
        <?php if ($order['metode_pengambilan'] === 'Diantar'): ?>
            <tr><th style="color:var(--cocoa-soft);">Alamat</th><td><?= h($order['alamat_pengantaran']) ?></td></tr>
        <?php endif; ?>
        <tr>
            <th style="color:var(--cocoa-soft);">Pembayaran</th>
            <td><?= h($order['metode_pembayaran']) ?><?= $order['waktu_bayar'] ? ' (' . h($order['waktu_bayar']) . ')' : '' ?></td>
        </tr>
    </table>
</div>

<?php if ($show_cancel): ?>
    <form method="POST" action="<?= h($cancel_action) ?>" class="cancel-form" onsubmit="return confirm('Batalkan pesanan ini?');">
        <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
        <input type="hidden" name="id_order" value="<?= h($order['id_order']) ?>">
        <input type="hidden" name="action" value="batalkan">
        <?php foreach ($cancel_hidden as $name => $value): ?>
            <input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>">
        <?php endforeach; ?>
        <button type="submit" id="cancel-btn" class="btn btn-cancel is-<?= h($info['cancel_state']) ?>"
                <?= $info['cancel_state'] === 'active' ? '' : 'disabled' ?>
                <?= $info['cancel_state'] === 'hidden' ? 'hidden' : '' ?>><?= h($info['cancel_label']) ?></button>
        <a id="cancel-wa" class="btn btn-outline btn-sm cancel-wa" target="_blank" rel="noopener"
           href="<?= h($info['cancel_wa']) ?>" <?= $info['cancel_wa'] === '' ? 'hidden' : '' ?>>Hubungi Sweet Lissa via WhatsApp</a>
    </form>
<?php endif; ?>

<?php if (!empty($poll_query) && !$info['final']): ?>
<script src="assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/poll.js') ?: 1 ?>"></script>
<script>
(function () {
    var url = 'order-status.php?<?= $poll_query ?>';
    var el = {
        pill: document.getElementById('status-pill'),
        msg: document.getElementById('status-message'),
        payBlock: document.getElementById('pay-block'),
        payPill: document.getElementById('pay-pill'),
        payHint: document.getElementById('pay-hint'),
        qris: document.getElementById('qris-card'),
        cancelBtn: document.getElementById('cancel-btn'),
        cancelWa: document.getElementById('cancel-wa'),
        deadline: document.getElementById('pay-deadline')
    };

    var secsLeft = <?= $info['pay_seconds_left'] === null ? 'null' : (int) $info['pay_seconds_left'] ?>;
    var cdBox = document.getElementById('pay-countdown');
    var cdTime = document.getElementById('pay-countdown-time');

    function paintCountdown() {
        if (secsLeft === null) { cdBox.hidden = true; return; }
        cdBox.hidden = false;
        var s = Math.max(0, secsLeft);
        cdTime.textContent = ('0' + Math.floor(s / 60)).slice(-2) + ':' + ('0' + (s % 60)).slice(-2);
    }

    function refresh() {
        return fetch(url, { cache: 'no-store' })
            .then(function (r) {
                if (r.status === 401 || r.status === 404) {
                    location.replace('cek-pesanan.php');
                    return null;
                }
                return r.ok ? r.json() : null;
            })
            .then(function (d) {
                if (!d || d.error) return;
                el.pill.textContent = d.status_order;
                el.pill.className = 'status-pill ' + d.status_class;
                el.msg.textContent = d.message;
                el.msg.hidden = d.message === '';

                el.payBlock.hidden = d.pay_label === '';
                el.payPill.textContent = d.pay_label;
                el.payPill.className = 'status-pill ' + d.pay_class;
                el.payHint.textContent = d.pay_hint;
                el.payHint.hidden = d.pay_hint === '';

                var paymentFeedback = document.getElementById('payment-report-feedback');
                if (paymentFeedback && (d.status_pembayaran !== 'Menunggu Verifikasi' || d.status_order !== 'Menunggu Konfirmasi')) {
                    paymentFeedback.hidden = true;
                }

                el.qris.style.display = d.show_qris ? '' : 'none';
                if (d.pay_deadline) el.deadline.textContent = d.pay_deadline;
                secsLeft = d.pay_seconds_left;   // disinkronkan ulang dengan jam server
                paintCountdown();

                if (el.cancelBtn) {
                    el.cancelBtn.className = 'btn btn-cancel is-' + d.cancel_state;
                    el.cancelBtn.textContent = d.cancel_label;
                    el.cancelBtn.disabled = d.cancel_state !== 'active';
                    el.cancelBtn.hidden = d.cancel_state === 'hidden';
                    if (el.cancelWa) { el.cancelWa.href = d.cancel_wa; el.cancelWa.hidden = d.cancel_wa === ''; }
                }
                if (d.final) { clearInterval(timer); clearInterval(tick); }
            });
    }

    var timer = slPoll(refresh, 5000);

    // Hitung mundur hanya tampilan. Pembatalan dilakukan server; saat 00:00 kita minta status terbaru.
    paintCountdown();
    var tick = setInterval(function () {
        if (secsLeft === null || secsLeft <= 0) return;
        secsLeft--;
        paintCountdown();
        if (secsLeft === 0) refresh();
    }, 1000);
})();
</script>
<?php endif; ?>
