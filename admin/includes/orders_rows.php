<?php
// Baris <tbody> daftar pesanan. Butuh variabel $orders. Dipakai orders.php dan api.php.
?>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= h($o['id_order']) ?><br><a href="order_detail.php?id=<?= urlencode($o['id_order']) ?>">Lihat Detail</a></td>
                <td><?= h($o['nama_customer']) ?></td>
                <td><?= h($o['no_telp']) ?></td>
                <td><?= h(format_tanggal($o['tgl_order'])) ?></td>
                <td><?= format_rupiah($o['total_bayar']) ?></td>
                <td><?= h($o['metode_pengambilan']) ?></td>
                <td>
                    <?= h($o['metode_pembayaran']) ?><?= $o['waktu_bayar'] ? ' <small class="text-muted">(' . h($o['waktu_bayar']) . ')</small>' : '' ?><br>
                    <?= pay_badge($o['status_pembayaran']) ?>
                    <?php $bisa_lunas = admin_can_mark_paid($o); ?>
                    <?php if ($bisa_lunas): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('Pastikan pembayaran benar-benar sudah masuk (mutasi rekening atau uang tunai diterima). Tandai Lunas?');">
                            <input type="hidden" name="action" value="tandai_lunas">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <button type="submit" class="btn-small btn-confirm">Tandai Lunas</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge badge-status-<?= h(strtolower(str_replace(' ', '-', $o['status_order']))) ?>">
                        <?= h($o['status_order']) ?>
                    </span>
                </td>
                <td class="actions">
                    <?php $order_actions_url = 'orders.php' . (!empty($filter_status) ? '?status=' . urlencode($filter_status) : ''); require __DIR__ . '/order_actions.php'; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
            <tr><td colspan="9" class="empty-row">Belum ada pesanan.</td></tr>
        <?php endif; ?>
