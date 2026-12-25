<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin_login();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$page_title = 'Akses Pelanggan';
$active_menu = 'customer_access';
$schema_issue = customer_account_migration_problem($pdo);
if ($schema_issue !== '') {
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">Akses pelanggan belum siap. ' .
         ($schema_issue === 'unknown' ? 'Struktur database tidak dapat diperiksa.' : 'Jalankan database/' . h($schema_issue) . ' terlebih dahulu.') . '</div>';
    echo '<a class="back-link" href="dashboard.php">Kembali ke Dashboard</a>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
if (empty($_SESSION['admin_customer_access_csrf'])) {
    $_SESSION['admin_customer_access_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$issued = null;
$code = '';
// Flash is consumed on GET: refreshing this page must not issue a different code.
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_SESSION['admin_access_code_flash'])) {
    $flash = $_SESSION['admin_access_code_flash'];
    unset($_SESSION['admin_access_code_flash']);
    if (($flash['expires'] ?? 0) > time()) {
        $issued = $flash['customer'];
        $code = $flash['code'];
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['admin_customer_access_csrf'], $_POST['csrf'])) {
        $error = 'Halaman sudah tidak berlaku. Silakan coba lagi.';
    } else {
        $id = trim((string) ($_POST['id_customer'] ?? ''));
        $stmt = $pdo->prepare('SELECT id_customer, nama_customer, no_telp FROM customers WHERE id_customer = ?');
        $stmt->execute([$id]);
        $issued = $stmt->fetch();
        if (!$issued) {
            $error = 'Pelanggan tidak ditemukan.';
        } else {
            $code = strtoupper(bin2hex(random_bytes(6)));
            $stmt = $pdo->prepare('UPDATE customers SET recovery_hash = ?, recovery_expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE),
                pin_attempts = 0, pin_locked_until = NULL WHERE id_customer = ?');
            $stmt->execute([password_hash($code, PASSWORD_DEFAULT), $id]);
            $_SESSION['admin_access_code_flash'] = ['customer' => $issued, 'code' => $code, 'expires' => time() + 900];
            header('Location: customer_access.php');
            exit;
        }
    }
}
$customers = $pdo->query("SELECT id_customer, nama_customer, no_telp, (pin_hash IS NOT NULL) AS sudah_pin, (recovery_hash IS NOT NULL AND recovery_expires_at > NOW()) AS kode_aktif
    FROM customers ORDER BY nama_customer, id_customer")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<div class="card">
    <h2>Aktivasi Akun & Reset PIN</h2>
    <p class="text-muted" style="margin:8px 0 0;">Verifikasi permintaan dari nomor WhatsApp terdaftar sebelum membuat kode. Kode berlaku 15 menit dan hanya dapat digunakan sekali.</p>
</div>

<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<?php if ($issued && $code): ?>
<div class="card">
    <h2>Kode untuk <?= h($issued['nama_customer']) ?></h2>
    <p>Nomor tujuan: <?= h($issued['no_telp']) ?></p>
    <p id="issued-code" style="font-size:26px;font-weight:700;letter-spacing:2px;overflow-wrap:anywhere;"><?= h($code) ?></p>
    <p>Kode ditampilkan sekali. Kirim ke nomor terdaftar sebelum meninggalkan halaman.</p>
    <?php
        $phone = normalize_phone($issued['no_telp']);
        $message = 'Kode aktivasi / reset PIN Sweet Lissa kamu: ' . $code . '. Berlaku 15 menit dan hanya bisa dipakai sekali. Jangan bagikan kode ini.';
    ?>
    <?php if (preg_match('/\A62[0-9]{8,13}\z/', $phone)): ?>
        <p><a class="btn-small" target="_blank" rel="noopener noreferrer" href="<?= h('https://wa.me/' . $phone . '?text=' . rawurlencode($message)) ?>">Kirim via WhatsApp</a></p>
    <?php else: ?>
        <p>Nomor WhatsApp tidak valid. Verifikasi data pelanggan.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card">
    <h2>Daftar Pelanggan</h2>
    <div class="stacked-form" style="margin-bottom:14px;max-width:420px;">
        <label for="customer-search">Cari pelanggan (nama, WhatsApp, atau ID)</label>
        <input type="text" id="customer-search" autocomplete="off">
    </div>
    <div style="overflow-x:auto;">
        <table class="data-table">
            <thead><tr><th>ID</th><th>Nama</th><th>WhatsApp</th><th>Status PIN</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($customers as $c): ?>
                <tr data-customer-record data-phone="<?= h($c['no_telp']) ?>">
                    <td><?= h($c['id_customer']) ?></td><td><?= h($c['nama_customer']) ?></td><td><?= h($c['no_telp']) ?></td>
                    <td><?= $c['sudah_pin'] ? 'PIN aktif' : 'Belum aktif' ?><?= $c['kode_aktif'] ? ' · Kode aktif' : '' ?></td>
                    <td><form method="POST" class="inline" onsubmit="return confirm('Buat kode untuk nomor pelanggan terdaftar? Kode sebelumnya akan dinonaktifkan.');">
                        <input type="hidden" name="csrf" value="<?= h($_SESSION['admin_customer_access_csrf']) ?>">
                        <input type="hidden" name="id_customer" value="<?= h($c['id_customer']) ?>">
                        <button type="submit" class="btn-small"><?= $c['kode_aktif'] ? 'Buat Kode Baru' : ($c['sudah_pin'] ? 'Reset PIN' : 'Aktivasi') ?></button>
                    </form></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$customers): ?><tr><td colspan="5">Belum ada pelanggan.</td></tr><?php endif; ?>
            <tr id="no-customer-match" hidden><td colspan="5">Pelanggan tidak ditemukan.</td></tr>
            </tbody>
        </table>
    </div>
</div>
<script>
(function () {
    var field = document.getElementById('customer-search');
    var rows = document.querySelectorAll('[data-customer-record]');
    var empty = document.getElementById('no-customer-match');
    function filter() {
        var query = field.value.trim().toLowerCase();
        var digits = query.replace(/[^0-9]/g, '');
        if (digits.charAt(0) === '0') digits = '62' + digits.slice(1);
        var numeric = /^[-+0-9\s]+$/.test(query);
        var visible = 0;
        rows.forEach(function (row) {
            var match = !query || row.textContent.toLowerCase().indexOf(query) !== -1
                || (numeric && digits && row.dataset.phone.indexOf(digits) !== -1);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        if (empty) empty.hidden = !rows.length || visible > 0;
    }
    field.addEventListener('input', filter);
    filter();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
