<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Checkout';
$active_page = '';

if (!isset($_SESSION['sl_customer'])) {
    header('Location: pesan.php');
    exit;
}
if (empty($_SESSION['sl_cart'])) {
    $_SESSION['sl_flash_error'] = 'Pilih produk terlebih dahulu.';
    header('Location: katalog.php');
    exit;
}

$customer = $_SESSION['sl_customer'];
$cart     = $_SESSION['sl_cart'];

// Ambil data produk terbaru dari DB (jangan percaya harga dari client)
$placeholders = implode(',', array_fill(0, count($cart), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 AND id_product IN ($placeholders)");
$stmt->execute(array_keys($cart));
$produk_map = [];
foreach ($stmt->fetchAll() as $row) {
    $produk_map[$row['id_product']] = $row;
}

$items = [];
$total = 0;
$total_qty = 0;
foreach ($cart as $id_product => $qty) {
    if (!isset($produk_map[$id_product])) continue;
    $p = $produk_map[$id_product];
    $subtotal = $p['harga'] * $qty;
    $items[] = ['product' => $p, 'qty' => $qty, 'subtotal' => $subtotal];
    $total += $subtotal;
    $total_qty += $qty;
}

// Semua produk di keranjang sudah tidak tersedia
if (empty($items)) {
    unset($_SESSION['sl_cart']);
    $_SESSION['sl_flash_error'] = 'Produk sudah tidak tersedia. Pilih produk lain.';
    header('Location: katalog.php');
    exit;
}

if (count($items) !== count($cart)) {
    $_SESSION['sl_cart'] = array_intersect_key($cart, $produk_map);
    $_SESSION['sl_flash_error'] = 'Sebagian produk sudah tidak tersedia. Periksa kembali pilihan produk.';
    header('Location: katalog.php');
    exit;
}

$error = $_SESSION['sl_checkout_error'] ?? '';
unset($_SESSION['sl_checkout_error']);
// Gunakan alamat pengantaran terakhir dari transaksi milik akun ini, tidak dari
// nomor WA yang dimasukkan sembarang orang. Alamat tetap boleh diedit per order.
$stmt = $pdo->prepare("SELECT alamat_pengantaran FROM orders WHERE id_customer = ?
    AND metode_pengambilan = 'Diantar' AND alamat_pengantaran IS NOT NULL
    AND alamat_pengantaran <> '' AND status_order <> 'Dibatalkan'
    ORDER BY tgl_order DESC, id_order DESC LIMIT 1");
$stmt->execute([$customer['id_customer']]);
$alamat_prefill = (string) ($stmt->fetchColumn() ?: '');
$selected_pickup = 'Self Pickup';
$selected_payment = 'Qris';
$selected_timing = 'Sekarang';
// Preserve the choices after validation error, without trusting unsupported values.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (in_array($_POST['metode_pengambilan'] ?? null, ['Self Pickup', 'Diantar'], true)) { $selected_pickup = $_POST['metode_pengambilan']; }
    if (in_array($_POST['metode_pembayaran'] ?? null, ['Qris', 'Tunai'], true)) { $selected_payment = $_POST['metode_pembayaran']; }
    if (in_array($_POST['waktu_bayar'] ?? null, ['Sekarang', 'Saat Pengambilan'], true)) { $selected_timing = $_POST['waktu_bayar']; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!customer_check_csrf()) {
        $_SESSION['sl_checkout_error'] = 'Formulir kedaluwarsa. Periksa pesanan, lalu buat kembali.';
        header('Location: checkout.php');
        exit;
    }
    $alamat_prefill = trim((string) ($_POST['alamat_pengantaran'] ?? $alamat_prefill));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'batal_checkout') {
    // Batalkan checkout: keranjang dibuang, tidak ada pesanan yang dibuat
    unset($_SESSION['sl_cart']);
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode_pengambilan = $_POST['metode_pengambilan'] ?? '';
    $alamat             = trim($_POST['alamat_pengantaran'] ?? '');
    $metode_pembayaran  = $_POST['metode_pembayaran'] ?? '';
    $waktu_bayar        = $_POST['waktu_bayar'] ?? null;

    if (!in_array($metode_pengambilan, ['Self Pickup', 'Diantar'], true)) {
        $error = 'Pilih metode pengambilan.';
    } elseif ($metode_pengambilan === 'Diantar' && $alamat === '') {
        $error = 'Alamat pengantaran wajib diisi.';
    } elseif ($metode_pengambilan === 'Diantar' && strlen($alamat) > 255) {
        $error = 'Alamat pengantaran maksimal 255 karakter.';
    } elseif (!in_array($metode_pembayaran, ['Qris', 'Tunai'], true)) {
        $error = 'Pilih metode pembayaran.';
    } elseif ($metode_pembayaran === 'Qris' && !in_array($waktu_bayar, ['Sekarang', 'Saat Pengambilan'], true)) {
        $error = 'Pilih waktu pembayaran QRIS.';
    }

    // E: batasi pesanan yang masih menunggu konfirmasi per nomor WhatsApp
    if ($error === '') {
        expire_stale_orders($pdo); // pesanan kedaluwarsa tidak ikut dihitung
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE id_customer = ? AND status_order = 'Menunggu Konfirmasi'");
        $stmt->execute([$customer['id_customer']]);
        $pending = (int) $stmt->fetchColumn();
        if ($pending >= MAX_PENDING_ORDERS_PER_PHONE) {
            $error = "Anda memiliki {$pending} pesanan yang menunggu konfirmasi. Tunggu konfirmasi atau batalkan pesanan yang masih dapat dibatalkan.";
        }
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // Kunci baris pengaturan_po. Semua checkout antri di sini, jadi pengecekan kuota
            // dan pembuatan order berlangsung satu per satu (tidak bisa melewati batas
            // walau banyak customer submit bersamaan). Ini harus query pertama di transaksi.
            $status_po = $pdo->query('SELECT status_po FROM pengaturan_po WHERE id = 1 FOR UPDATE')->fetchColumn();

            if ($status_po !== 'Buka') {
                $pdo->rollBack();
                $error = 'Pre-order telah ditutup. Pesanan belum dibuat.';
            } else {
                // Cek lagi batas per pelanggan setelah mengambil lock checkout.
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE id_customer = ? AND status_order = 'Menunggu Konfirmasi'");
                $stmt->execute([$customer['id_customer']]);
                if ((int) $stmt->fetchColumn() >= MAX_PENDING_ORDERS_PER_PHONE) {
                    $pdo->rollBack();
                    $_SESSION['sl_flash_error'] = 'Tunggu konfirmasi pesanan sebelumnya atau batalkan pesanan yang belum dibayar.';
                    header('Location: katalog.php');
                    exit;
                }
                // Cek ulang kuota di database, bukan dari angka yang tampil di layar
                $kuota = get_kuota_info($pdo);

                if ($total_qty > $kuota['sisa']) {
                    $pdo->rollBack();
                    $_SESSION['sl_flash_error'] = $kuota['sisa'] > 0
                        ? "Kuota tidak cukup. Sisa kuota sekarang {$kuota['sisa']} pcs, sedangkan pesananmu {$total_qty} pcs. Kurangi pesananmu menjadi maksimal {$kuota['sisa']} pcs."
                        : 'Kuota PO sudah penuh, pesananmu belum dibuat.';
                    header('Location: katalog.php');
                    exit;
                }

                $id_order = generate_next_id($pdo, 'orders', 'id_order', 'ORD');

                $stmt = $pdo->prepare(
                    'INSERT INTO orders
                     (id_order, id_customer, metode_pembayaran, waktu_bayar, metode_pengambilan, alamat_pengantaran, total_bayar)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $id_order,
                    $customer['id_customer'],
                    $metode_pembayaran,
                    $metode_pembayaran === 'Qris' ? $waktu_bayar : null,
                    $metode_pengambilan,
                    $metode_pengambilan === 'Diantar' ? $alamat : null,
                    $total,
                ]);

                $detail_stmt = $pdo->prepare(
                    'INSERT INTO order_details (id_detail, id_order, id_product, qty, harga, subtotal)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                foreach ($items as $it) {
                    $id_detail = generate_next_id($pdo, 'order_details', 'id_detail', 'DTL');
                    $detail_stmt->execute([
                        $id_detail, $id_order, $it['product']['id_product'],
                        $it['qty'], $it['product']['harga'], $it['subtotal'],
                    ]);
                }

                // Kuota terpenuhi: PO otomatis ditutup (pesanan baru tidak diterima lagi)
                if ($total_qty >= $kuota['sisa']) {
                    $pdo->exec("UPDATE pengaturan_po SET status_po = 'Tutup' WHERE id = 1");
                }

                $pdo->commit();

                // Pesanan selesai dibuat: kosongkan keranjang saja. Akun tetap dikenali.
                unset($_SESSION['sl_cart']);
                $_SESSION['sl_checkout_completed'] = $id_order;

                header('Location: pesanan-berhasil.php?id=' . urlencode($id_order));
                exit;
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Sweet Lissa checkout: ' . $e->getMessage());
            $error = 'Pesanan belum dibuat karena gangguan sistem. Coba lagi nanti.';
        }
    }
}

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap" style="max-width:720px;">
        <div class="section-head">
            <span class="badge badge-toffee" style="margin-bottom:14px;">Langkah 3 dari 4</span>
            <h2>Checkout</h2>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

        <div class="card" style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
            <div>
                <h3 style="font-size:16px;margin-bottom:4px;">Data Pemesan</h3>
                <p style="margin:0;color:var(--cocoa-soft);font-size:14px;"><?= h($customer['nama']) ?> · <?= h($customer['no_telp']) ?></p>
            </div>
            <a href="profil.php?kembali=checkout" class="btn btn-outline btn-sm">Ubah Nama</a>
        </div>

        <div class="card" style="margin-bottom:20px;">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;">
                <h3 style="font-size:16px;margin:0;">Detail Pesanan</h3>
                <a href="katalog.php" class="btn btn-outline btn-sm">Ubah Pesanan</a>
            </div>
            <table class="data-table" style="width:100%;font-size:14px;">
                <?php foreach ($items as $it): ?>
                    <tr>
                        <td style="padding:8px 0;border-bottom:1px solid var(--line);">
                            <?= h($it['product']['nama_product']) ?> &times; <?= (int) $it['qty'] ?>
                        </td>
                        <td style="padding:8px 0;border-bottom:1px solid var(--line);text-align:right;">
                            <?= format_rupiah($it['subtotal']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <td style="padding:12px 0 0;font-weight:700;">Total (<?= (int) $total_qty ?> pcs)</td>
                    <td style="padding:12px 0 0;font-weight:700;text-align:right;color:var(--toffee-dark);">
                        <?= format_rupiah($total) ?>
                    </td>
                </tr>
            </table>
        </div>

        <form method="POST" id="checkout-form" novalidate>
            <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
            <div class="card" style="margin-bottom:20px;">
                <h3 style="font-size:16px;margin-bottom:14px;">Pilih Cara Pengambilan</h3>
                <div class="option-list">
                    <label class="option">
                        <input type="radio" name="metode_pengambilan" value="Self Pickup" <?= $selected_pickup === 'Self Pickup' ? 'checked' : '' ?>>
                        <span class="option-body">
                            <strong>Ambil Sendiri (Self Pickup)</strong>
                        </span>
                    </label>
                    <label class="option">
                        <input type="radio" name="metode_pengambilan" value="Diantar" <?= $selected_pickup === 'Diantar' ? 'checked' : '' ?>>
                        <span class="option-body">
                            <strong>Diantar</strong>
                        </span>
                    </label>
                </div>
                <div id="alamat-box" class="option-extra" <?= $selected_pickup === 'Diantar' ? '' : 'hidden' ?>>
                    <div class="form-field" style="margin-bottom:8px;">
                        <label for="alamat">Alamat Pengantaran</label>
                        <textarea id="alamat" name="alamat_pengantaran" rows="3" maxlength="255"><?= h($alamat_prefill) ?></textarea>
                    </div>
                    <p class="option-hint"><?= h(delivery_area_text()) ?> Alamat dikonfirmasi oleh Sweet Lissa.</p>
                </div>
            </div>

            <div class="card" style="margin-bottom:24px;">
                <h3 style="font-size:16px;margin-bottom:14px;">Pilih Pembayaran</h3>
                <div class="option-list">
                    <label class="option">
                        <input type="radio" name="metode_pembayaran" value="Qris" <?= $selected_payment === 'Qris' ? 'checked' : '' ?>>
                        <span class="option-body">
                            <strong>QRIS</strong>
                        </span>
                    </label>
                    <div id="qris-box" class="option-sub" <?= $selected_payment === 'Qris' ? '' : 'hidden' ?>>
                        <label class="option option-compact">
                            <input type="radio" name="waktu_bayar" value="Sekarang" <?= $selected_timing === 'Sekarang' ? 'checked' : '' ?>>
                            <span class="option-body"><strong>Bayar Sekarang</strong><small>Bayar dan laporkan dalam <?= (int) QRIS_PAY_WINDOW_MINUTES ?> menit setelah pesanan dibuat.</small></span>
                        </label>
                        <label class="option option-compact">
                            <input type="radio" name="waktu_bayar" value="Saat Pengambilan" <?= $selected_timing === 'Saat Pengambilan' ? 'checked' : '' ?>>
                            <span class="option-body"><strong>Bayar Saat Serah Terima</strong></span>
                        </label>
                    </div>
                    <label class="option">
                        <input type="radio" name="metode_pembayaran" value="Tunai" <?= $selected_payment === 'Tunai' ? 'checked' : '' ?>>
                        <span class="option-body">
                            <strong>Tunai</strong>
                            <small>Bayar saat pesanan diterima.</small>
                        </span>
                    </label>
                </div>
            </div>

            <button type="submit" id="create-order-btn" class="btn btn-primary" style="width:100%;justify-content:center;">Buat Pesanan</button>
        </form>

        <form method="POST" class="cancel-form" style="margin-top:12px;" onsubmit="return confirm('Batalkan checkout? Pilihan pesananmu akan dihapus.');">
            <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
            <input type="hidden" name="action" value="batal_checkout">
            <button type="submit" class="btn btn-text-danger">Batalkan Checkout</button>
        </form>

        <script>
        (function () {
            var form = document.getElementById('checkout-form');
            var alamatBox = document.getElementById('alamat-box');
            var alamat = document.getElementById('alamat');
            var qrisBox = document.getElementById('qris-box');

            function sync() {
                var diantar = form.metode_pengambilan.value === 'Diantar';
                alamatBox.hidden = !diantar;
                alamat.required = diantar;

                var qris = form.metode_pembayaran.value === 'Qris';
                qrisBox.hidden = !qris;
                document.getElementById('create-order-btn').textContent =
                    qris && form.waktu_bayar.value === 'Sekarang' ? 'Buat Pesanan & Lanjut Bayar' : 'Buat Pesanan';
            }
            form.addEventListener('change', sync);
            sync();
        })();
        </script>
    </div>
</section>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
