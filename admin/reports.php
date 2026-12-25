<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();
expire_stale_orders($pdo);

$page_title  = 'Laporan';
$active_menu = 'reports';

$opsi_order  = ['Menunggu Konfirmasi', 'Diproses', 'Siap', 'Selesai', 'Dibatalkan'];
$opsi_bayar  = ['Belum Dibayar', 'Menunggu Verifikasi', 'Lunas'];
$opsi_metode = ['Qris', 'Tunai'];

// Filter (semua opsional). Nilai di luar daftar diabaikan.
$f = [
    'dari'              => trim($_GET['dari'] ?? ''),
    'sampai'            => trim($_GET['sampai'] ?? ''),
    'status_order'      => in_array($_GET['status_order'] ?? '', $opsi_order, true) ? $_GET['status_order'] : '',
    'status_pembayaran' => in_array($_GET['status_pembayaran'] ?? '', $opsi_bayar, true) ? $_GET['status_pembayaran'] : '',
    'metode'            => in_array($_GET['metode'] ?? '', $opsi_metode, true) ? $_GET['metode'] : '',
];

// Satu query untuk tampilan dan export: semua pesanan sesuai filter, termasuk yang belum dibayar dan dibatalkan.
$sql = "SELECT o.*, c.nama_customer, c.no_telp,
               (SELECT COALESCE(SUM(od.qty), 0) FROM order_details od WHERE od.id_order = o.id_order) AS total_pcs,
               (SELECT GROUP_CONCAT(CONCAT(p.nama_product, ' x', od.qty) ORDER BY p.nama_product SEPARATOR ', ')
                  FROM order_details od JOIN products p ON p.id_product = od.id_product
                 WHERE od.id_order = o.id_order) AS rincian
        FROM orders o JOIN customers c ON c.id_customer = o.id_customer
        WHERE 1 = 1";
$params = [];
if ($f['dari'] !== '')              { $sql .= ' AND DATE(o.tgl_order) >= ?';  $params[] = $f['dari']; }
if ($f['sampai'] !== '')            { $sql .= ' AND DATE(o.tgl_order) <= ?';  $params[] = $f['sampai']; }
if ($f['status_order'] !== '')      { $sql .= ' AND o.status_order = ?';      $params[] = $f['status_order']; }
if ($f['status_pembayaran'] !== '') { $sql .= ' AND o.status_pembayaran = ?'; $params[] = $f['status_pembayaran']; }
if ($f['metode'] !== '')            { $sql .= ' AND o.metode_pembayaran = ?'; $params[] = $f['metode']; }
$sql .= ' ORDER BY o.tgl_order DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

/** Waktu pembayaran yang mudah dibaca: tunai selalu dibayar saat serah terima. */
function waktu_pembayaran(array $o): string
{
    if ($o['waktu_bayar']) {
        return $o['waktu_bayar'];
    }
    return $o['metode_pembayaran'] === 'Tunai' ? 'Saat Pengambilan' : '';
}

/**
 * Nilai yang dihitung per pesanan. Dipakai bersama oleh ringkasan di halaman dan export CSV
 * supaya angkanya selalu sama. Pesanan dibatalkan tidak dihitung sebagai tagihan, uang
 * diterima, menunggu verifikasi, maupun belum dibayar.
 * Tagihan = Diterima + Menunggu Verifikasi + Belum Dibayar.
 */
function nilai_order(array $o): array
{
    $total = (int) round((float) $o['total_bayar']);
    $nol   = ['tagihan' => 0, 'diterima' => 0, 'verifikasi' => 0, 'belum' => 0];
    if ($o['status_order'] === 'Dibatalkan') {
        return $nol;
    }
    $n = $nol;
    $n['tagihan'] = $total;
    if ($o['status_pembayaran'] === 'Lunas') {
        $n['diterima'] = $total;
    } elseif ($o['status_pembayaran'] === 'Menunggu Verifikasi') {
        $n['verifikasi'] = $total;
    } else {
        $n['belum'] = $total;
    }
    return $n;
}

// ---------- Export Excel (CSV) mengikuti filter yang dipilih ----------
if (($_GET['export'] ?? '') === '1') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-sweet-lissa-' . date('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
    fwrite($out, "sep=;\r\n");      // agar Excel memakai titik koma sebagai pemisah kolom
    // Satu baris = satu pesanan. 'Nilai Pesanan' adalah nilai asli (pesanan batal tetap tampil sebagai riwayat).
    // Kolom Tagihan, Diterima, Menunggu Verifikasi, dan Belum Dibayar mengabaikan pesanan dibatalkan,
    // jadi aman dijumlahkan di Excel dan sama dengan ringkasan di halaman laporan.
    fputcsv($out, ['No. Pesanan', 'Tanggal Order', 'Nama', 'No. WhatsApp', 'Produk & Jumlah', 'Total Pcs',
                   'Nilai Pesanan', 'Metode Pembayaran', 'Waktu Pembayaran', 'Status Pembayaran', 'Status Pesanan',
                   'Tagihan (tidak termasuk batal)', 'Diterima (Lunas)', 'Menunggu Verifikasi', 'Belum Dibayar',
                   'Pengambilan', 'Alamat', 'Alasan Batal'], ';');
    foreach ($orders as $o) {
        $n = nilai_order($o);
        fputcsv($out, [
            $o['id_order'], $o['tgl_order'], $o['nama_customer'], '="' . $o['no_telp'] . '"',
            $o['rincian'], (int) $o['total_pcs'],
            (int) round((float) $o['total_bayar']), $o['metode_pembayaran'], waktu_pembayaran($o),
            $o['status_pembayaran'], $o['status_order'],
            $n['tagihan'], $n['diterima'], $n['verifikasi'], $n['belum'],
            $o['metode_pengambilan'], $o['alamat_pengantaran'] ?? '', $o['alasan_batal'] ?? '',
        ], ';');
    }
    fclose($out);
    exit;
}

// ---------- Ringkasan angka ----------
$tagihan = $diterima = $verifikasi = $belum = 0;
$jml_berlaku = $jml_batal = $nilai_batal = $pcs_berlaku = 0;
foreach ($orders as $o) {
    if ($o['status_order'] === 'Dibatalkan') {
        $jml_batal++;
        $nilai_batal += (int) round((float) $o['total_bayar']);
        continue;
    }
    $n = nilai_order($o);
    $jml_berlaku++;
    $pcs_berlaku += (int) $o['total_pcs'];
    $tagihan    += $n['tagihan'];
    $diterima   += $n['diterima'];
    $verifikasi += $n['verifikasi'];
    $belum      += $n['belum'];
}

$query_export = http_build_query(array_filter($f, function ($v) { return $v !== ''; }) + ['export' => 1]);

require __DIR__ . '/includes/header.php';
?>

<div class="card">
    <h2>Filter Laporan</h2>
    <form method="GET" class="filter-grid">
        <div><label>Dari tanggal</label><input type="date" name="dari" value="<?= h($f['dari']) ?>"></div>
        <div><label>Sampai tanggal</label><input type="date" name="sampai" value="<?= h($f['sampai']) ?>"></div>
        <div>
            <label>Status pesanan</label>
            <select name="status_order">
                <option value="">Semua</option>
                <?php foreach ($opsi_order as $v): ?><option value="<?= h($v) ?>" <?= $f['status_order'] === $v ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Status pembayaran</label>
            <select name="status_pembayaran">
                <option value="">Semua</option>
                <?php foreach ($opsi_bayar as $v): ?><option value="<?= h($v) ?>" <?= $f['status_pembayaran'] === $v ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Metode pembayaran</label>
            <select name="metode">
                <option value="">Semua</option>
                <?php foreach ($opsi_metode as $v): ?><option value="<?= h($v) ?>" <?= $f['metode'] === $v ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="submit">Terapkan</button>
            <a href="reports.php" class="btn-secondary">Reset</a>
            <a href="reports.php?<?= h($query_export) ?>" class="btn-secondary">Ekspor CSV</a>
        </div>
    </form>
</div>

<div class="stats-grid">
    <div class="card stat-box">
        <span class="stat-label">Total Tagihan</span>
        <span class="stat-value" style="font-size:22px;"><?= format_rupiah($tagihan) ?></span>
        <span class="stat-sub"><?= (int) $jml_berlaku ?> pesanan, <?= (int) $pcs_berlaku ?> pcs</span>
    </div>
    <div class="card stat-box">
        <span class="stat-label">Diterima (Lunas)</span>
        <span class="stat-value" style="font-size:22px;"><?= format_rupiah($diterima) ?></span>
        
    </div>
    <div class="card stat-box">
        <span class="stat-label">Menunggu Verifikasi</span>
        <span class="stat-value" style="font-size:22px;"><?= format_rupiah($verifikasi) ?></span>
        
    </div>
    <div class="card stat-box">
        <span class="stat-label">Belum Dibayar</span>
        <span class="stat-value" style="font-size:22px;"><?= format_rupiah($belum) ?></span>
        
    </div>
</div>
<p class="text-muted" style="margin:-4px 4px 18px;">
    Pesanan dibatalkan: <?= (int) $jml_batal ?> · <?= format_rupiah($nilai_batal) ?> (tidak termasuk ringkasan di atas).
</p>

<div class="card">
    <h2>Data Pesanan</h2>
    <div class="table-scroll">
    <table class="data-table">
        <thead>
            <tr>
                <th>No. Pesanan</th><th>Tanggal</th><th>Customer</th><th>Produk &amp; Jumlah</th>
                <th>Nilai Pesanan</th><th>Metode</th><th>Waktu Bayar</th><th>Status Bayar</th><th>Status Pesanan</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr class="<?= $o['status_order'] === 'Dibatalkan' ? 'row-cancelled' : '' ?>">
                <td><a href="order_detail.php?id=<?= urlencode($o['id_order']) ?>"><?= h($o['id_order']) ?></a></td>
                <td><?= h(format_tanggal($o['tgl_order'])) ?></td>
                <td><?= h($o['nama_customer']) ?><br><small class="text-muted"><?= h($o['no_telp']) ?></small></td>
                <td style="white-space:normal;min-width:200px;"><?= h($o['rincian']) ?><br><small class="text-muted"><?= (int) $o['total_pcs'] ?> pcs</small></td>
                <td class="amount"><?= format_rupiah($o['total_bayar']) ?></td>
                <td><?= h($o['metode_pembayaran']) ?></td>
                <td><?= h(waktu_pembayaran($o)) ?></td>
                <td><?= pay_badge($o['status_pembayaran']) ?></td>
                <td>
                    <span class="badge badge-status-<?= h(strtolower(str_replace(' ', '-', $o['status_order']))) ?>"><?= h($o['status_order']) ?></span>
                    <?php if ($o['status_order'] === 'Dibatalkan' && !empty($o['alasan_batal'])): ?>
                        <br><small class="text-muted"><?= h($o['alasan_batal']) ?></small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
            <tr><td colspan="9" class="empty-row">Tidak ada pesanan untuk filter ini.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
