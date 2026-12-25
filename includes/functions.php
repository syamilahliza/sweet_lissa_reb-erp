<?php
/**
 * Format angka menjadi Rupiah, mis. 66831 -> "Rp 66.831"
 */
function format_rupiah($angka): string
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/**
 * Shortcut aman untuk htmlspecialchars, dipakai di semua output ke HTML.
 */
function h($string): string
{
    return htmlspecialchars((string) $string, ENT_QUOTES, 'UTF-8');
}

/**
 * Normalisasi nomor WhatsApp jadi format konsisten (62xxxxxxxxxxx)
 * supaya pencarian di Cek Pesanan cocok walau customer mengetik
 * dengan format 08xx, +62xx, atau 62xx.
 */
function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone);
    if ($digits !== '' && $digits[0] === '0') {
        $digits = '62' . substr($digits, 1);
    }
    return $digits;
}

/**
 * Normalisasi input Nomor Pesanan, mis. "5" atau "005" -> "ORD-005".
 * Kalau sudah berformat ORD-xxx, dibiarkan apa adanya.
 */
function normalize_order_id(string $input): string
{
    $input = strtoupper(trim($input));
    if ($input === '') {
        return '';
    }
    if (str_starts_with($input, 'ORD-')) {
        return $input;
    }
    if (preg_match('/^(\d+)$/', $input, $m)) {
        return 'ORD-' . str_pad($m[1], 3, '0', STR_PAD_LEFT);
    }
    return $input;
}

/**
 * Format tanggal Indonesia singkat, mis. "26 Sep 2026, 14:30"
 */
function format_tanggal($datetime): string
{
    if (!$datetime) {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($datetime);
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y, H:i', $ts);
}



/**
 * Pendapatan bulan ini: hanya order yang pembayarannya sudah lunas ("Lunas")
 * dan tidak dibatalkan. Order belum dibayar / menunggu pembayaran tidak dihitung.
 */
function get_pendapatan_bulan_ini(PDO $pdo): float
{
    return (float) $pdo->query(
        "SELECT COALESCE(SUM(total_bayar), 0) FROM orders
         WHERE status_pembayaran = 'Lunas'
           AND status_order != 'Dibatalkan'
           AND MONTH(tgl_order) = MONTH(CURDATE()) AND YEAR(tgl_order) = YEAR(CURDATE())"
    )->fetchColumn();
}


/**
 * Badge status pembayaran untuk tampilan admin.
 */
function pay_badge(string $status): string
{
    $map = [
        'Lunas'               => 'badge-pay-lunas',
        'Menunggu Verifikasi' => 'badge-pay-verifikasi',
        'Belum Dibayar'       => 'badge-pay-belum',
    ];
    return '<span class="badge ' . ($map[$status] ?? 'badge-pay-belum') . '">' . h($status) . '</span>';
}


/**
 * Daftar masalah struktur database (migrasi yang belum dijalankan). Ditampilkan di Dashboard admin
 * supaya tidak ada perilaku aneh yang sulit dilacak, mis. status pembayaran masih bernama lama.
 * @return string[]
 */
function migration_problems(PDO $pdo): array
{
    $p = [];
    try {
        $col = $pdo->query("SHOW COLUMNS FROM orders LIKE 'status_pembayaran'")->fetch();
        $tipe = $col['Type'] ?? '';
        if (strpos($tipe, 'Belum Dibayar') === false || strpos($tipe, 'Lunas') === false) {
            $p[] = 'Status pembayaran masih memakai nama lama (Belum Bayar / Sudah Bayar). Jalankan database/migrasi_4_status_pembayaran.sql.';
        }
        if (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'bayar_dilaporkan_at'")->fetch()) {
            $p[] = 'Kolom orders.bayar_dilaporkan_at belum ada, sehingga tombol "Saya sudah bayar" dan pembatalan otomatis 30 menit tidak berfungsi. Jalankan database/migrasi_4_status_pembayaran.sql.';
        }
        if (!$pdo->query("SHOW COLUMNS FROM orders LIKE 'alasan_batal'")->fetch()) {
            $p[] = 'Kolom orders.alasan_batal belum ada. Jalankan database/migrasi_3_verifikasi_pembayaran.sql.';
        }
        foreach (['kuota_total', 'periode_mulai'] as $c) {
            if (!$pdo->query("SHOW COLUMNS FROM pengaturan_po LIKE '{$c}'")->fetch()) {
                $p[] = "Kolom pengaturan_po.{$c} belum ada. Jalankan database/migrasi_kuota_global_dan_foto.sql.";
            }
        }
    } catch (PDOException $e) {
        $p[] = 'Gagal memeriksa struktur database: ' . $e->getMessage();
    }
    return $p;
}

/** Return the missing account migration, if any. Used only by the admin UI. */
function customer_account_migration_problem(PDO $pdo): string
{
    try {
        $stmt = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('customers','customer_tokens')");
        $columns = [];
        foreach ($stmt->fetchAll() as $col) {
            $columns[$col['TABLE_NAME']][$col['COLUMN_NAME']] = true;
        }
        foreach (['pin_hash','pin_attempts','pin_locked_until','recovery_hash','recovery_expires_at'] as $col) {
            if (empty($columns['customers'][$col])) { return 'migrasi_5_auto_login.sql'; }
        }
        foreach (['selector','validator_hash','id_customer','expires_at'] as $col) {
            if (empty($columns['customer_tokens'][$col])) { return 'migrasi_5_auto_login.sql'; }
        }
        return empty($columns['customer_tokens']['remember_device']) ? 'migrasi_6_ingat_perangkat.sql' : '';
    } catch (PDOException $e) {
        error_log('Sweet Lissa account schema: ' . $e->getMessage());
        return 'unknown';
    }
}

/** Payment can be marked as paid after a QRIS-now report, or for confirmed pay-later orders. */
function admin_can_mark_paid(array $order): bool
{
    if ($order['status_order'] === 'Dibatalkan' || $order['status_pembayaran'] === 'Lunas') { return false; }
    if ($order['metode_pembayaran'] === 'Qris' && ($order['waktu_bayar'] ?? '') === 'Sekarang') {
        return $order['status_pembayaran'] === 'Menunggu Verifikasi';
    }
    return in_array($order['status_order'], ['Diproses', 'Siap', 'Selesai'], true);
}

/** Use an atomic predicate so a stale admin page cannot mark an ineligible order as paid. */
function admin_mark_paid(PDO $pdo, string $id_order): bool
{
    $stmt = $pdo->prepare("UPDATE orders SET status_pembayaran = 'Lunas'
        WHERE id_order = ? AND status_order <> 'Dibatalkan' AND status_pembayaran <> 'Lunas'
          AND ((metode_pembayaran = 'Qris' AND waktu_bayar = 'Sekarang' AND status_pembayaran = 'Menunggu Verifikasi')
               OR ((metode_pembayaran <> 'Qris' OR COALESCE(waktu_bayar, '') <> 'Sekarang')
                   AND status_order IN ('Diproses','Siap','Selesai')))");
    $stmt->execute([$id_order]);
    return $stmt->rowCount() > 0;
}
