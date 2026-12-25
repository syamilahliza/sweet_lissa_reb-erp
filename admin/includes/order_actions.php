<?php // Alur tindakan pesanan; $o adalah data pesanan. ?>
                    <?php if ($o['status_order'] === 'Menunggu Konfirmasi'): ?>
                        <?php $perlu_lunas = $o['metode_pembayaran'] === 'Qris' && ($o['waktu_bayar'] ?? '') === 'Sekarang' && $o['status_pembayaran'] !== 'Lunas'; ?>
                        <?php if ($perlu_lunas): ?>
                        <span class="text-muted"><?= $o['status_pembayaran'] === 'Menunggu Verifikasi' ? 'Verifikasi pembayaran dahulu' : 'Menunggu pelanggan melaporkan pembayaran' ?></span>
                        <?php else: ?>
                        <form method="POST" action="<?= h($order_actions_url ?? 'orders.php') ?>" class="inline" <?= $o['metode_pengambilan'] === 'Diantar' ? 'onsubmit="return confirm(\'Pastikan alamat pengantaran terjangkau. Konfirmasi pesanan ini?\');"' : '' ?>>
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Diproses">
                            <button type="submit" class="btn-small btn-confirm">Konfirmasi Pesanan</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" action="<?= h($order_actions_url ?? 'orders.php') ?>" class="inline" onsubmit="return confirm('Batalkan pesanan ini?');">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Dibatalkan">
                            <button type="submit" class="btn-small btn-danger">Batalkan</button>
                        </form>
                    <?php elseif ($o['status_order'] === 'Diproses'): ?>
                        <form method="POST" action="<?= h($order_actions_url ?? 'orders.php') ?>" class="inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Siap">
                            <button type="submit" class="btn-small btn-confirm">Tandai Siap</button>
                        </form>
                    <?php elseif ($o['status_order'] === 'Siap'): ?>
                        <form method="POST" action="<?= h($order_actions_url ?? 'orders.php') ?>" class="inline">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="id_order" value="<?= h($o['id_order']) ?>">
                            <input type="hidden" name="status_baru" value="Selesai">
                            <button type="submit" class="btn-small btn-confirm">Tandai Selesai</button>
                        </form>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
