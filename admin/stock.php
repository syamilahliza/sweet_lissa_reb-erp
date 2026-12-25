<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();

$page_title  = 'Kuota PO';
$active_menu = 'stock';

$success = '';
$error   = '';

// Ubah total kuota PO (batas total pcs semua pesanan, semua varian)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan_kuota') {
    $baru = (int) ($_POST['kuota_total'] ?? -1);

    try {
        $pdo->beginTransaction();
        // Kunci baris yang sama dengan checkout customer supaya hitungan konsisten
        $pdo->query('SELECT status_po FROM pengaturan_po WHERE id = 1 FOR UPDATE')->fetchColumn();
        $k = get_kuota_info($pdo);

        if ($baru < 1) {
            $pdo->rollBack();
            $error = 'Kuota minimal 1 pcs.';
        } elseif ($baru < $k['terpakai']) {
            $pdo->rollBack();
            $error = "Kuota tidak boleh lebih kecil dari yang sudah terpakai ({$k['terpakai']} pcs).";
        } else {
            $pdo->prepare('UPDATE pengaturan_po SET kuota_total = ? WHERE id = 1')->execute([$baru]);
            $pdo->commit();
            $success = "Kuota PO diubah menjadi {$baru} pcs.";
        }
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'Gagal memperbarui kuota. Silakan coba lagi.';
    }
}

$k = get_kuota_info($pdo);
$persen = $k['total'] > 0 ? min(100, round($k['terpakai'] / $k['total'] * 100)) : 0;
$per_produk = get_kuota_per_produk($pdo, $k['periode_mulai']);

$produk = $pdo->query(
    'SELECT p.id_product, p.nama_product, c.nama_category
     FROM products p LEFT JOIN categories c ON p.id_category = c.id_category
     ORDER BY c.nama_category, p.nama_product'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<?php if ($success): ?><div class="alert alert-success"><?= h($success) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

<div class="stats-grid">
    <div class="card stat-box">
        <span class="stat-icon stat-icon-toffee">📦</span>
        <span class="stat-label">Kuota Total</span>
        <span class="stat-value" id="q-total"><?= (int) $k['total'] ?> pcs</span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-rose">🧾</span>
        <span class="stat-label">Terpakai (termasuk menunggu konfirmasi)</span>
        <span class="stat-value" id="q-terpakai"><?= (int) $k['terpakai'] ?> pcs</span>
    </div>
    <div class="card stat-box">
        <span class="stat-icon stat-icon-sage">✅</span>
        <span class="stat-label">Sisa</span>
        <span class="stat-value" id="q-sisa"><?= (int) $k['sisa'] ?> pcs</span>
    </div>
</div>

<div class="card">
    <h2>Atur Kuota PO</h2>
    <div class="quota-bar"><div class="quota-bar-fill" id="q-bar" style="width:<?= (int) $persen ?>%;"></div></div>
    <p class="text-muted" style="margin:10px 0 14px;">
        Periode dimulai: <?= h(format_tanggal($k['periode_mulai'])) ?>.<br>
        Kuota mencakup seluruh varian. Pesanan dibatalkan akan mengembalikan kuota.
    </p>
    <form method="POST" class="inline-form">
        <input type="hidden" name="action" value="simpan_kuota">
        <label for="kuota_total">Total kuota (pcs)</label>
        <input type="number" id="kuota_total" name="kuota_total" min="1" value="<?= (int) $k['total'] ?>" class="stock-input"
               data-original="<?= (int) $k['total'] ?>">
        <button type="submit">Simpan Kuota</button>
        <span class="text-muted" id="last-updated">Diperbarui otomatis</span>
    </form>
</div>

<div class="card">
    <h2>Pesanan per Varian (periode ini)</h2>
    <div class="table-scroll">
    <table class="data-table">
        <thead><tr><th>Varian</th><th>Kategori</th><th>Jumlah Dipesan</th></tr></thead>
        <tbody>
        <?php foreach ($produk as $p): ?>
            <tr>
                <td><?= h($p['nama_product']) ?></td>
                <td><?= h($p['nama_category'] ?? '-') ?></td>
                <td><span data-pcs="<?= h($p['id_product']) ?>"><?= (int) ($per_produk[$p['id_product']] ?? 0) ?></span> pcs</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<script src="../assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/../assets/js/poll.js') ?: 1 ?>"></script>
<script>
(function () {
    var input = document.getElementById('kuota_total');
    var stamp = document.getElementById('last-updated');

    slPoll(function () {
        return fetch('api.php?r=stock', { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                document.getElementById('q-total').textContent = d.total + ' pcs';
                document.getElementById('q-terpakai').textContent = d.terpakai + ' pcs';
                document.getElementById('q-sisa').textContent = d.sisa + ' pcs';
                document.getElementById('q-bar').style.width = (d.total > 0 ? Math.min(100, Math.round(d.terpakai / d.total * 100)) : 0) + '%';

                document.querySelectorAll('[data-pcs]').forEach(function (el) {
                    var v = d.per_produk[el.dataset.pcs] || 0;
                    if (el.textContent !== String(v)) el.textContent = v;
                });

                // Kolom total kuota tidak ditimpa jika sedang kamu edit
                var dirty = input.value !== input.dataset.original;
                if (document.activeElement !== input && !dirty) {
                    input.value = d.total;
                    input.dataset.original = d.total;
                }
                stamp.textContent = 'Diperbarui otomatis, terakhir pukul ' + new Date().toLocaleTimeString('id-ID');
            });
    }, 5000);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
