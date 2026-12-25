<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title = 'Akun Pelanggan';
$active_page = 'akun';
header('Cache-Control: no-store, private');

$tujuan = $_GET['tujuan'] ?? $_POST['tujuan'] ?? 'pesanan';
$destinations = ['pesan' => 'pesan.php', 'pesanan' => 'cek-pesanan.php', 'profil' => 'profil.php'];
if (!is_string($tujuan) || !isset($destinations[$tujuan])) { $tujuan = 'pesanan'; }
$destination = $destinations[$tujuan];
$mode = $_GET['mode'] ?? ($tujuan === 'pesan' ? 'daftar' : 'masuk');
if (!in_array($mode, ['masuk', 'daftar', 'aktivasi'], true)) { $mode = 'masuk'; }
if (!empty($_SESSION['sl_customer'])) {
    header('Location: ' . $destination);
    exit;
}
$error = '';
$nama = '';
$phone_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = is_string($_POST['mode'] ?? null) ? $_POST['mode'] : '';
    $nama = trim(is_string($_POST['nama'] ?? null) ? $_POST['nama'] : '');
    $phone_input = trim(is_string($_POST['no_telp'] ?? null) ? $_POST['no_telp'] : '');
    $phone = normalize_phone($phone_input);
    $pin = is_string($_POST['pin'] ?? null) ? $_POST['pin'] : '';
    $code = strtoupper(trim(is_string($_POST['kode'] ?? null) ? $_POST['kode'] : ''));
    if (!customer_check_csrf()) {
        $error = 'Formulir kedaluwarsa. Silakan isi ulang.';
    } elseif (!in_array($mode, ['masuk', 'daftar', 'aktivasi'], true)) {
        $mode = 'masuk';
        $error = 'Pilihan tidak valid.';
    } elseif ($mode === 'daftar' && $nama === '') {
        $error = 'Nama wajib diisi.';
    } elseif ($mode === 'daftar' && strlen($nama) > 100) {
        $error = 'Nama maksimal 100 karakter.';
    } elseif ($phone_input === '') {
        $error = 'Nomor WhatsApp wajib diisi.';
    } elseif (!preg_match('/\A[+0-9\s()\-]{9,20}\z/', $phone_input) || !customer_valid_phone($phone)) {
        $error = 'Nomor WhatsApp tidak valid.';
    } elseif ($mode === 'aktivasi' && $code === '') {
        $error = 'Kode aktivasi wajib diisi.';
    } elseif ($mode === 'aktivasi' && !preg_match('/\A[A-F0-9]{12}\z/', $code)) {
        $error = 'Format kode aktivasi tidak valid. Gunakan kode dari admin.';
    } elseif ($pin === '') {
        $error = 'PIN wajib diisi.';
    } elseif (!customer_valid_pin($pin)) {
        $error = 'PIN harus terdiri dari 6 angka.';
    } elseif ($mode !== 'masuk' && ($_POST['pin_confirm'] ?? '') === '') {
        $error = 'Konfirmasi PIN wajib diisi.';
    } elseif ($mode !== 'masuk' && $pin !== ($_POST['pin_confirm'] ?? '')) {
        $error = 'Konfirmasi PIN tidak cocok.';
    } else {
        try {
            $pdo->beginTransaction();
            // Serialize new customer ID allocation without changing the checkout rules.
            if ($mode === 'daftar') {
                $pdo->query('SELECT id FROM pengaturan_po WHERE id = 1 FOR UPDATE')->fetchColumn();
            }
            $stmt = $pdo->prepare('SELECT *, (pin_locked_until > NOW()) AS locked,
                (recovery_expires_at > NOW()) AS recovery_valid FROM customers WHERE no_telp = ? FOR UPDATE');
            $stmt->execute([$phone]);
            $row = $stmt->fetch();
            $authenticated = false;
            if ($mode === 'daftar') {
                if ($row) {
                    // Keep the same typed phone and direct to the appropriate flow.
                    $mode = $row['pin_hash'] ? 'masuk' : 'aktivasi';
                    $error = $mode === 'masuk'
                        ? 'Nomor WhatsApp sudah terdaftar. Silakan masuk.'
                        : 'Akun belum aktif. Minta kode aktivasi dari Sweet Lissa.';
                } else {
                    // Original ID format, with numeric ordering even after CUS-999.
                    $last = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id_customer, 5) AS UNSIGNED)), 0) FROM customers")->fetchColumn();
                    $id = 'CUS-' . str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare('INSERT INTO customers (id_customer, nama_customer, no_telp, pin_hash) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$id, $nama, $phone, password_hash($pin, PASSWORD_DEFAULT)]);
                    $row = ['id_customer' => $id, 'nama_customer' => $nama, 'no_telp' => $phone];
                    $authenticated = true;
                }
            } elseif ($row && (int) $row['locked'] === 1) {
                $error = 'Terlalu banyak percobaan. Coba lagi setelah 15 menit.';
            } elseif ($mode === 'masuk') {
                if ($row && $row['pin_hash'] && password_verify($pin, $row['pin_hash'])) {
                    $stmt = $pdo->prepare('UPDATE customers SET pin_attempts = 0, pin_locked_until = NULL WHERE id_customer = ?');
                    $stmt->execute([$row['id_customer']]);
                    $authenticated = true;
                } else {
                    if ($row) { customer_record_failure($pdo, $row); }
                    $error = 'Nomor WhatsApp atau PIN salah.';
                }
            } else {
                $code_matches = $row && $row['recovery_hash']
                    && password_verify($code, $row['recovery_hash']);
                if ($code_matches && (int) $row['recovery_valid'] !== 1) {
                    $error = 'Kode aktivasi kedaluwarsa. Minta kode baru.';
                } elseif ($code_matches) {
                    $stmt = $pdo->prepare('UPDATE customers SET pin_hash = ?, pin_attempts = 0, pin_locked_until = NULL,
                        recovery_hash = NULL, recovery_expires_at = NULL WHERE id_customer = ?');
                    $stmt->execute([password_hash($pin, PASSWORD_DEFAULT), $row['id_customer']]);
                    // All devices lose access after a PIN reset; the new token is issued below.
                    $stmt = $pdo->prepare('DELETE FROM customer_tokens WHERE id_customer = ?');
                    $stmt->execute([$row['id_customer']]);
                    $authenticated = true;
                } else {
                    if ($row) { customer_record_failure($pdo, $row); }
                    $error = 'Nomor WhatsApp atau kode aktivasi salah.';
                }
            }
            if ($authenticated) {
                $token = customer_create_token($pdo, $row['id_customer'], isset($_POST['remember']));
                $pdo->commit();
                customer_finish_login($row, $token, isset($_POST['remember']));
                header('Location: ' . $destination);
                exit;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            error_log('Sweet Lissa customer authentication: ' . $e->getMessage());
            // Do not expose raw SQL, credentials, or internal paths to customers.
            if ($e instanceof PDOException && in_array((string) $e->getCode(), ['42S02', '42S22'], true)) {
                $error = 'Layanan akun belum siap karena pembaruan sistem belum selesai. Hubungi Sweet Lissa.';
            } else {
                $error = $mode === 'aktivasi'
                    ? 'Aktivasi gagal karena gangguan sistem. Coba lagi nanti.'
                    : ($mode === 'daftar'
                        ? 'Pendaftaran gagal karena gangguan sistem. Coba lagi nanti.'
                        : 'Login gagal karena gangguan sistem. Coba lagi nanti.');
            }
        }
    }
}
if (!in_array($mode, ['masuk','daftar','aktivasi'], true)) { $mode = 'masuk'; }
$labels = ['daftar' => 'Data Pelanggan', 'masuk' => 'Masuk', 'aktivasi' => 'Aktivasi / Lupa PIN'];
require __DIR__ . '/customer/includes/header.php';
?>
<section class="tight">
    <div class="wrap">
        <div class="card account-card">
            <?php if ($tujuan === 'pesan' && $mode !== 'aktivasi'): ?><span class="badge badge-toffee" style="margin-bottom:14px;">Langkah 1 dari 4</span><?php endif; ?>
            <h2 style="font-size:22px;margin-bottom:6px;"><?= h($labels[$mode]) ?></h2>
            <?php if ($mode !== 'aktivasi'): ?>
                <div class="account-tabs">
                    <a class="<?= $mode === 'daftar' ? 'active' : '' ?>" href="masuk.php?tujuan=<?= h($tujuan) ?>&amp;mode=daftar">Pelanggan Baru</a>
                    <a class="<?= $mode === 'masuk' ? 'active' : '' ?>" href="masuk.php?tujuan=<?= h($tujuan) ?>&amp;mode=masuk">Masuk</a>
                </div>
            <?php else: ?>
                <a class="btn btn-outline btn-sm recovery-request" target="_blank" rel="noopener noreferrer" href="<?= h(whatsapp_link('Halo Sweet Lissa, saya ingin meminta kode aktivasi akun / reset PIN.')) ?>">Minta Kode via WhatsApp</a>
                <p class="account-help" style="font-size:12.5px;margin:0 0 20px;">Minta kode dari nomor WhatsApp terdaftar, lalu isi formulir di bawah. Kode berlaku 15 menit.</p>
            <?php endif; ?>
            <div id="account-error" class="alert alert-error" role="alert" <?= $error === '' ? 'hidden' : '' ?>><?= h($error) ?></div>
            <form method="POST" id="account-form" action="masuk.php" novalidate>
                <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
                <input type="hidden" name="mode" value="<?= h($mode) ?>">
                <input type="hidden" name="tujuan" value="<?= h($tujuan) ?>">
                <?php if ($mode === 'daftar'): ?>
                    <div class="form-field"><label for="nama">Nama</label>
                        <input id="nama" name="nama" value="<?= h($nama) ?>" maxlength="100" autocomplete="name" required>
                    </div>
                <?php endif; ?>
                <div class="form-field"><label for="no_telp"><?= $mode === 'aktivasi' ? 'Nomor WhatsApp Terdaftar' : 'Nomor WhatsApp' ?></label>
                    <input type="tel" id="no_telp" name="no_telp" value="<?= h($phone_input) ?>" maxlength="20" autocomplete="tel" required>
                </div>
                <?php if ($mode === 'aktivasi'): ?>
                    <div class="form-field"><label for="kode">Kode Aktivasi</label><input id="kode" name="kode" minlength="12" maxlength="12" pattern="[A-Fa-f0-9]{12}" autocapitalize="characters" autocomplete="one-time-code" required></div>
                <?php endif; ?>
                <div class="form-field"><label for="pin"><?= $mode === 'masuk' ? 'PIN (6 angka)' : ($mode === 'aktivasi' ? 'PIN Baru (6 angka)' : 'PIN (6 angka)') ?></label>
                    <div class="pin-input">
                        <input type="password" id="pin" name="pin" inputmode="numeric" pattern="[0-9]{6}" minlength="6" maxlength="6" autocomplete="<?= $mode === 'masuk' ? 'current-password' : 'new-password' ?>" required>
                        <button type="button" class="pin-toggle" aria-label="Tampilkan PIN" aria-pressed="false" data-pin-target="pin">Lihat</button>
                    </div>
                </div>
                <?php if ($mode !== 'masuk'): ?>
                    <div class="form-field"><label for="pin_confirm">Ulangi PIN</label><div class="pin-input"><input type="password" id="pin_confirm" name="pin_confirm" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" autocomplete="new-password" required><button type="button" class="pin-toggle" aria-label="Tampilkan konfirmasi PIN" aria-pressed="false" data-pin-target="pin_confirm">Lihat</button></div></div>
                <?php endif; ?>
                <label class="remember-device"><input type="checkbox" name="remember" value="1" <?= $_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['remember']) ? 'checked' : '' ?>> Ingat saya (90 hari)</label>
                <p class="account-help" style="font-size:12.5px;margin:0 0 16px;">Berlaku sejak kunjungan terakhir. Gunakan hanya pada perangkat pribadi.</p>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">
                    <?= $tujuan === 'pesan' ? ($mode === 'aktivasi' ? 'Simpan PIN & Lanjut' : ($mode === 'daftar' ? 'Lanjut ke Katalog' : 'Masuk & Pilih Produk')) : ($mode === 'daftar' ? 'Simpan & Masuk' : ($mode === 'aktivasi' ? 'Simpan PIN & Masuk' : 'Masuk')) ?>
                </button>
            </form>
            <?php if ($mode !== 'aktivasi'): ?><p class="account-help" style="margin:18px 0 0;text-align:center;"><a class="account-link" href="masuk.php?tujuan=<?= h($tujuan) ?>&amp;mode=aktivasi">Belum punya PIN / Lupa PIN</a></p>
            <?php else: ?><p class="account-help" style="margin:18px 0 0;text-align:center;"><a class="account-link" href="masuk.php?tujuan=<?= h($tujuan) ?>&amp;mode=masuk">Kembali ke Masuk</a></p><?php endif; ?>
        </div>
    </div>
</section>
<script>
// Validate before submitting so input mistakes do not clear the PIN or activation code.
(function () {
    var form = document.getElementById('account-form');
    var alertBox = document.getElementById('account-error');
    form.addEventListener('submit', function (event) {
        var name = document.getElementById('nama');
        var phone = document.getElementById('no_telp');
        var code = document.getElementById('kode');
        var pin = document.getElementById('pin');
        var confirmation = document.getElementById('pin_confirm');
        var field = null, message = '';
        var digits = phone.value.replace(/[^0-9]/g, '');
        if (digits.charAt(0) === '0') digits = '62' + digits.slice(1);
        if (name && !name.value.trim()) { field = name; message = 'Nama wajib diisi.'; }
        else if (!phone.value.trim()) { field = phone; message = 'Nomor WhatsApp wajib diisi.'; }
        else if (!/^[+0-9\s()\-]{9,20}$/.test(phone.value.trim()) || !/^62[0-9]{8,13}$/.test(digits)) { field = phone; message = 'Nomor WhatsApp tidak valid.'; }
        else if (code && !code.value.trim()) { field = code; message = 'Kode aktivasi wajib diisi.'; }
        else if (code && !/^[A-Fa-f0-9]{12}$/.test(code.value.trim())) { field = code; message = 'Format kode aktivasi tidak valid. Gunakan kode dari admin.'; }
        else if (!pin.value) { field = pin; message = 'PIN wajib diisi.'; }
        else if (!/^[0-9]{6}$/.test(pin.value)) { field = pin; message = 'PIN harus terdiri dari 6 angka.'; }
        else if (confirmation && !confirmation.value) { field = confirmation; message = 'Konfirmasi PIN wajib diisi.'; }
        else if (confirmation && confirmation.value !== pin.value) { field = confirmation; message = 'Konfirmasi PIN tidak cocok.'; }
        alertBox.textContent = message;
        alertBox.hidden = !message;
        if (field) {
            event.preventDefault();
            alertBox.scrollIntoView({block: 'nearest'});
            field.focus({preventScroll: true});
        }
    });
})();
document.querySelectorAll('[data-pin-target]').forEach(function (button) {
    button.addEventListener('click', function () {
        var input = document.getElementById(button.dataset.pinTarget);
        if (!input) return;
        var visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? 'Sembunyikan' : 'Lihat';
        button.setAttribute('aria-pressed', visible ? 'true' : 'false');
    });
});
</script>
<?php require __DIR__ . '/customer/includes/footer.php'; ?>
