<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/site.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/id_generator.php';
require_once __DIR__ . '/../../includes/kuota.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/auth.php';
customer_session_init($pdo);
if (!empty($_SESSION['sl_customer'])) {
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: same-origin');
}

/**
 * Ambil status PO saat ini ('Buka' / 'Tutup') langsung dari database.
 * Dipakai di navbar & hero — TIDAK di-hardcode di frontend.
 */
function get_status_po(PDO $pdo): string
{
    $status = $pdo->query("SELECT status_po FROM pengaturan_po WHERE id = 1")->fetchColumn();
    return $status ?: 'Tutup';
}

/**
 * Catatan: normalize_phone() didefinisikan di includes/functions.php
 * (sudah ter-load lewat require_once di atas), tidak diduplikasi di sini.
 */

/**
 * Ambil 1 order beserta item-itemnya dan data customer. null jika tidak ditemukan.
 */
function get_order_with_items(PDO $pdo, string $id_order): ?array
{
    expire_stale_orders($pdo);
    $stmt = $pdo->prepare(
        "SELECT o.*, c.nama_customer, c.no_telp,
                GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(o.tgl_order, INTERVAL " . (int) QRIS_PAY_WINDOW_MINUTES . " MINUTE))) AS detik_bayar_tersisa,
                DATE_FORMAT(DATE_ADD(o.tgl_order, INTERVAL " . (int) QRIS_PAY_WINDOW_MINUTES . " MINUTE), '%H.%i') AS batas_bayar_jam
         FROM orders o JOIN customers c ON o.id_customer = c.id_customer
         WHERE o.id_order = ?"
    );
    $stmt->execute([$id_order]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }

    $items_stmt = $pdo->prepare(
        'SELECT od.*, p.nama_product FROM order_details od
         JOIN products p ON od.id_product = p.id_product
         WHERE od.id_order = ?'
    );
    $items_stmt->execute([$id_order]);
    $order['items'] = $items_stmt->fetchAll();

    return $order;
}

/**
 * Signature of a customer's order list, excluding private fields. Changes when
 * an order is created or its order/payment state changes.
 */
function customer_orders_signature(array $orders): string
{
    $states = [];
    foreach ($orders as $order) {
        $states[] = [$order['id_order'], $order['status_order'], $order['status_pembayaran']];
    }
    return hash('sha256', json_encode($states));
}

/**
 * Batalkan pesanan — hanya diizinkan jika status masih "Menunggu Konfirmasi"
 * (sesuai brief bagian 6 & I). Mengembalikan true jika berhasil dibatalkan.
 */
function cancel_order(PDO $pdo, string $id_order): bool
{
    // Hanya boleh dibatalkan sendiri oleh customer jika masih Menunggu Konfirmasi DAN belum dibayar.
    // Jika sudah dibayar, pembatalan lewat WhatsApp supaya pengembalian dana dicek manual.
    $stmt = $pdo->prepare(
        "UPDATE orders SET status_order = 'Dibatalkan', alasan_batal = 'Dibatalkan oleh customer'
         WHERE id_order = ? AND status_order = 'Menunggu Konfirmasi' AND status_pembayaran = 'Belum Dibayar'"
    );
    $stmt->execute([$id_order]);
    return $stmt->rowCount() > 0;
}

/**
 * Customer menekan "Saya sudah bayar" (khusus QRIS Bayar Sekarang). Status pembayaran
 * menjadi "Menunggu Verifikasi" supaya admin tahu harus mengecek mutasi.
 */
function report_payment(PDO $pdo, string $id_order): bool
{
    // Satu UPDATE atomik: hanya berhasil jika batas waktu belum lewat (jam database) dan
    // pesanan belum dibatalkan. Kalau waktu habis lebih dulu, pesanan dibatalkan sistem
    // dan tombol ini tidak berpengaruh. Status Lunas TIDAK pernah diset di sini.
    $menit = max(1, (int) QRIS_PAY_WINDOW_MINUTES);
    $stmt = $pdo->prepare(
        "UPDATE orders SET status_pembayaran = 'Menunggu Verifikasi', bayar_dilaporkan_at = NOW()
         WHERE id_order = ? AND status_order = 'Menunggu Konfirmasi' AND metode_pembayaran = 'Qris'
           AND waktu_bayar = 'Sekarang' AND status_pembayaran = 'Belum Dibayar'
           AND bayar_dilaporkan_at IS NULL
           AND tgl_order > (NOW() - INTERVAL {$menit} MINUTE)"
    );
    $stmt->execute([$id_order]);
    return $stmt->rowCount() > 0;
}


/**
 * Ringkasan tampilan untuk status sebuah order. Dipakai bersama oleh partial
 * halaman (render awal) dan endpoint order-status.php (polling), supaya semua teks
 * selalu cocok dengan status pesanan DAN status pembayaran yang sebenarnya.
 */
function order_status_info(array $order): array
{
    $class_map = [
        'Menunggu Konfirmasi' => 'status-menunggu',
        'Diproses'            => 'status-diproses',
        'Siap'                => 'status-siap',
        'Selesai'             => 'status-selesai',
        'Dibatalkan'          => 'status-dibatalkan',
    ];
    $status = $order['status_order'];

    // Nama lama (jika migrasi_4 belum dijalankan) dipetakan ke nama baru agar teks tidak salah.
    $pay = $order['status_pembayaran'];
    if ($pay === 'Belum Bayar') { $pay = 'Belum Dibayar'; }
    if ($pay === 'Sudah Bayar') { $pay = 'Lunas'; }

    $cancel_wa = '';
    switch ($status) {
        case 'Menunggu Konfirmasi':
            $message = ($order['metode_pembayaran'] === 'Qris' && ($order['waktu_bayar'] ?? '') === 'Sekarang' && $pay === 'Belum Dibayar')
                ? '' : 'Tunggu konfirmasi dari Sweet Lissa.';
            if ($pay === 'Lunas') {
                // sudah dibayar: pembatalan lewat WhatsApp
                $cancel_state = 'locked';
                $cancel_label = 'Pembatalan melalui Sweet Lissa';
                $cancel_wa    = whatsapp_link('Halo Sweet Lissa, saya ingin menanyakan pembatalan pesanan ' . $order['id_order'] . '.');
            } elseif ($pay === 'Menunggu Verifikasi') {
                // sudah melapor bayar: sedang diperiksa admin
                $cancel_state = 'locked';
                $cancel_label = 'Pembatalan melalui Sweet Lissa';
                $cancel_wa    = whatsapp_link('Halo Sweet Lissa, saya ingin menanyakan pembatalan pesanan ' . $order['id_order'] . '.');
            } else {
                // belum membayar: boleh membatalkan sendiri
                $cancel_state = 'active';
                $cancel_label = 'Batalkan Pesanan';
            }
            break;
        case 'Diproses':
            $message = 'Tunggu hingga pesanan siap diambil atau diantar.';
            $cancel_state = 'locked';
            $cancel_label = 'Pembatalan tidak tersedia';
            break;
        case 'Siap':
            $message = $order['metode_pengambilan'] === 'Diantar'
                ? 'Pesanan siap diantar.'
                : 'Pesanan siap diambil.';
            $cancel_state = 'locked';
            $cancel_label = 'Pembatalan tidak tersedia';
            break;
        case 'Selesai':
            $message = 'Pesanan selesai. Terima kasih sudah memesan di Sweet Lissa!';
            $cancel_state = 'hidden';
            $cancel_label = '';
            break;
        default:
            $message = 'Pesanan ini dibatalkan.' . (!empty($order['alasan_batal']) ? ' Alasan: ' . rtrim($order['alasan_batal'], '.') . '.' : '');
            $cancel_state = 'cancelled';
            $cancel_label = 'Pesanan dibatalkan';
    }

    $qris_now       = $order['metode_pembayaran'] === 'Qris' && ($order['waktu_bayar'] ?? '') === 'Sekarang';
    $can_report_pay = $qris_now && $pay === 'Belum Dibayar' && $status === 'Menunggu Konfirmasi'
                      && empty($order['bayar_dilaporkan_at']);

    // Batas pembayaran selalu dari jam database (sama dengan yang dipakai pembatalan otomatis)
    $batas = $order['batas_bayar_jam'] ?? date('H.i', strtotime($order['tgl_order']) + (int) QRIS_PAY_WINDOW_MINUTES * 60);

    if ($status === 'Dibatalkan') {
        $pay_label = ''; $pay_class = ''; $pay_hint = '';
    } elseif ($pay === 'Lunas') {
        $pay_label = 'Pembayaran diterima'; $pay_class = 'pay-ok'; $pay_hint = '';
    } elseif ($pay === 'Menunggu Verifikasi') {
        $pay_label = 'Menunggu verifikasi pembayaran'; $pay_class = 'pay-wait';
        $pay_hint  = '';
    } elseif ($qris_now) {
        $pay_label = 'Menunggu pembayaran'; $pay_class = 'pay-wait';
        $pay_hint  = "Bayar melalui QRIS, lalu pilih Saya Sudah Bayar sebelum batas waktu.";
    } elseif ($order['metode_pembayaran'] === 'Qris') {
        $pay_label = 'QRIS saat serah terima'; $pay_class = 'pay-later';
        $pay_hint  = '';
    } else {
        $pay_label = 'Tunai saat serah terima'; $pay_class = 'pay-later';
        $pay_hint  = '';
    }

    return [
        'status_order'      => $status,
        'status_class'      => $class_map[$status] ?? '',
        'status_pembayaran' => $pay,
        'message'           => $message,
        'cancel_state'      => $cancel_state,
        'cancel_label'      => $cancel_label,
        'cancel_wa'         => $cancel_wa,
        'pay_label'         => $pay_label,
        'pay_class'         => $pay_class,
        'pay_hint'          => $pay_hint,
        'pay_deadline'      => $can_report_pay ? $batas : null,
        'show_qris'         => $can_report_pay,
        'pay_seconds_left'  => $can_report_pay ? (int) ($order['detik_bayar_tersisa'] ?? 0) : null,
        'final'             => in_array($status, ['Selesai', 'Dibatalkan'], true),
    ];
}
