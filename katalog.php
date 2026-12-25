<?php
require_once __DIR__ . '/customer/includes/init.php';
$page_title  = 'Pilih Cookies';
$active_page = '';

// Wajib sudah isi Form Pembeli
if (!isset($_SESSION['sl_customer'])) {
    header('Location: pesan.php');
    exit;
}

// PO yang ditutup (mis. otomatis saat kuota penuh) tidak lagi membuang customer ke Beranda tanpa penjelasan:
// halaman tetap tampil dengan pesan jelas dan tombol pesan dinonaktifkan.
$po_buka = get_status_po($pdo) === 'Buka';

// Pesan dari checkout (mis. kuota tidak cukup saat submit)
$error = $_SESSION['sl_flash_error'] ?? '';
unset($_SESSION['sl_flash_error']);

$kuota = get_kuota_info($pdo);

$pesan_tutup = ($kuota['terpakai'] > 0 && $kuota['sisa'] <= 0)
    ? 'Kuota PO sudah penuh, jadi PO ditutup. Pesanan baru belum bisa dibuat.'
    : 'PO sedang ditutup. Pesanan baru belum bisa dibuat.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!customer_check_csrf()) {
        $_SESSION['sl_flash_error'] = 'Formulir kedaluwarsa. Silakan pilih produk kembali.';
        header('Location: katalog.php');
        exit;
    }
    $cart = [];
    foreach (($_POST['qty'] ?? []) as $id_product => $qty) {
        $qty = (int) $qty;
        if ($qty > 0) {
            $cart[$id_product] = $qty;
        }
    }
    $total_qty = array_sum($cart);

    if (!$po_buka) {
        $error = $pesan_tutup;
    } elseif (empty($cart)) {
        $error = 'Pilih minimal satu produk.';
    } elseif ($total_qty > $kuota['sisa']) {
        $error = "Jumlah pesanan ({$total_qty} pcs) melebihi sisa kuota ({$kuota['sisa']} pcs).";
    } else {
        // Hanya produk aktif yang boleh dipesan
        $placeholders = implode(',', array_fill(0, count($cart), '?'));
        $stmt = $pdo->prepare("SELECT id_product FROM products WHERE is_active = 1 AND id_product IN ($placeholders)");
        $stmt->execute(array_keys($cart));
        $aktif = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $valid_cart = array_intersect_key($cart, array_flip($aktif));

        if (empty($valid_cart)) {
            $error = 'Produk yang dipilih sudah tidak tersedia.';
        } elseif (count($valid_cart) !== count($cart)) {
            $error = 'Sebagian produk sudah tidak tersedia. Periksa kembali pilihan produk.';
        } else {
            $cart = $valid_cart;
            $_SESSION['sl_cart'] = $cart;
            header('Location: checkout.php');
            exit;
        }
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY nama_category')->fetchAll();
$filter_cat = $_GET['kategori'] ?? '';

// Semua produk aktif dimuat sekaligus; filter kategori dilakukan di browser
// supaya jumlah yang sudah dipilih tidak hilang saat pindah kategori.
$products = $pdo->query(
    "SELECT p.*, c.nama_category FROM products p
     LEFT JOIN categories c ON p.id_category = c.id_category
     WHERE p.is_active = 1
     ORDER BY c.nama_category, p.nama_product"
)->fetchAll();

// Jumlah yang sudah dipilih: dari form yang baru dikirim, atau keranjang sesi (mis. kembali dari checkout)
$old_qty = $_POST['qty'] ?? $_SESSION['sl_cart'] ?? [];

if (!$po_buka && $error === '') {
    $error = $pesan_tutup;
}

require __DIR__ . '/customer/includes/header.php';
?>

<section class="tight">
    <div class="wrap">
        <div class="section-head">
            <span class="badge badge-toffee" style="margin-bottom:14px;">Langkah 2 dari 4</span>
            <h2>Pilih Cookies Favoritmu</h2>
        </div>

        <div class="kuota-card" id="kuota-card">
            <div>
                <span class="kuota-label">Kuota tersisa</span>
                <span class="kuota-value"><b id="kuota-sisa"><?= (int) $kuota['sisa'] ?></b> pcs</span>
            </div>
            <span class="kuota-sub" id="kuota-sub">dari <?= (int) $kuota['total'] ?> pcs (semua varian)</span>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>

        <div class="filter-pills" id="filter-pills">
            <a href="katalog.php" data-cat="" class="<?= $filter_cat === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a href="katalog.php?kategori=<?= urlencode($cat['id_category']) ?>"
                    data-cat="<?= h($cat['id_category']) ?>"
                    class="<?= $filter_cat === $cat['id_category'] ? 'active' : '' ?>"><?= h($cat['nama_category']) ?></a>
            <?php endforeach; ?>
        </div>


        <form method="POST" id="katalog-form">
            <input type="hidden" name="csrf" value="<?= h(customer_csrf()) ?>">
            <div class="product-grid">
                <?php foreach ($products as $p): ?>
                    <div class="product-card" data-cat="<?= h($p['id_category']) ?>">
                        <?php if (!empty($p['foto']) && is_file(__DIR__ . '/assets/uploads/products/' . $p['foto'])): ?>
                            <div class="product-photo">
                                <img src="assets/uploads/products/<?= h($p['foto']) ?>" alt="<?= h($p['nama_product']) ?>" style="width:100%;height:100%;object-fit:cover;">
                            </div>
                        <?php endif; ?>
                        <div class="product-body">
                            <span class="product-cat"><?= h($p['nama_category'] ?? '') ?></span>
                            <span class="product-name"><?= h($p['nama_product']) ?></span>
                            <span class="product-price"><?= format_rupiah($p['harga']) ?></span>
                            <div class="qty-stepper">
                                <button type="button" class="qty-btn qty-minus" aria-label="Kurangi jumlah">&minus;</button>
                                <input type="number" class="qty-input" aria-label="Jumlah <?= h($p['nama_product']) ?>" name="qty[<?= h($p['id_product']) ?>]" min="0"
                                       value="<?= (int) ($old_qty[$p['id_product']] ?? 0) ?>" inputmode="numeric">
                                <button type="button" class="qty-btn qty-plus" aria-label="Tambah jumlah">+</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="empty-state" id="empty-cat" hidden>Belum ada produk pada kategori ini.</div>

            <div class="order-bar">
                <div class="order-bar-info">
                    <span>Dipilih: <b id="dipilih">0</b> pcs</span>
                    <span class="order-bar-warn" id="order-warn" hidden></span>
                </div>
                <button type="submit" class="btn btn-primary" id="btn-checkout">Lanjut ke Checkout</button>
            </div>
        </form>
    </div>
</section>

<script src="assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/assets/js/poll.js') ?: 1 ?>"></script>
<script>
(function () {
    var sisa = <?= (int) $kuota['sisa'] ?>;
    var totalKuota = <?= (int) $kuota['total'] ?>;
    var poBuka = <?= $po_buka ? 'true' : 'false' ?>;

    var inputs = Array.prototype.slice.call(document.querySelectorAll('.qty-input'));
    var elSisa = document.getElementById('kuota-sisa');
    var elSub = document.getElementById('kuota-sub');
    var elCard = document.getElementById('kuota-card');
    var elDipilih = document.getElementById('dipilih');
    var elWarn = document.getElementById('order-warn');
    var btn = document.getElementById('btn-checkout');

    function val(input) {
        var v = parseInt(input.value, 10);
        return isNaN(v) || v < 0 ? 0 : v;
    }
    function total() {
        return inputs.reduce(function (s, i) { return s + val(i); }, 0);
    }
    // Total semua varian tidak boleh melebihi sisa kuota
    function setVal(input, desired) {
        desired = Math.max(0, parseInt(desired, 10) || 0);
        var lainnya = total() - val(input);
        input.value = Math.min(desired, Math.max(0, sisa - lainnya));
    }

    function refresh() {
        var t = total();
        var over = t > sisa;
        var warn = '';
        if (!poBuka) warn = 'PO sudah ditutup.';
        else if (sisa <= 0) warn = 'Kuota PO sudah penuh.';
        else if (over) warn = 'Jumlah pesanan melebihi kuota tersisa (' + sisa + ' pcs).';

        elDipilih.textContent = t;
        elWarn.textContent = warn;
        elWarn.hidden = warn === '';
        btn.disabled = warn !== '' || t === 0;
        btn.textContent = !poBuka || sisa <= 0 ? 'PO Ditutup'
            : over ? 'Kurangi Jumlah' : t === 0 ? 'Pilih Produk Dulu' : 'Lanjut ke Checkout';
        elCard.classList.toggle('kuota-habis', sisa <= 0 || !poBuka);

        document.querySelectorAll('.qty-plus').forEach(function (b) {
            b.disabled = !poBuka || t >= sisa;
        });
    }

    inputs.forEach(function (input) {
        var stepper = input.closest('.qty-stepper');
        stepper.querySelector('.qty-minus').addEventListener('click', function () {
            setVal(input, val(input) - 1);
            refresh();
        });
        stepper.querySelector('.qty-plus').addEventListener('click', function () {
            setVal(input, val(input) + 1);
            refresh();
        });
        input.addEventListener('input', function () {
            if (input.value === '') { refresh(); return; }
            setVal(input, input.value);
            refresh();
        });
        input.addEventListener('blur', function () {
            if (input.value === '') input.value = 0;
            refresh();
        });
    });

    // Filter kategori tanpa reload (jumlah pilihan tidak hilang)
    var pills = document.querySelectorAll('#filter-pills a');
    var cards = document.querySelectorAll('.product-card');
    var elEmpty = document.getElementById('empty-cat');

    function filterKategori(cat) {
        var tampil = 0;
        cards.forEach(function (c) {
            var cocok = cat === '' || c.getAttribute('data-cat') === cat;
            c.hidden = !cocok;
            if (cocok) tampil++;
        });
        pills.forEach(function (p) {
            p.classList.toggle('active', p.getAttribute('data-cat') === cat);
        });
        elEmpty.hidden = tampil !== 0;
    }

    pills.forEach(function (p) {
        p.addEventListener('click', function (e) {
            e.preventDefault();
            var cat = p.getAttribute('data-cat');
            filterKategori(cat);
            history.replaceState(null, '', cat ? '?kategori=' + encodeURIComponent(cat) : 'katalog.php');
        });
    });

    filterKategori(<?= json_encode($filter_cat) ?>);

    refresh();

    // Kuota diperbarui otomatis dari database. Jumlah yang sudah kamu pilih tidak diubah,
    // hanya diberi peringatan jika sudah melebihi sisa kuota.
    slPoll(function () {
        return fetch('kuota.php', { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                sisa = d.sisa;
                totalKuota = d.total;
                poBuka = d.po === 'Buka';
                elSisa.textContent = d.sisa;
                elSub.textContent = !poBuka ? 'PO sudah ditutup'
                    : d.sisa <= 0 ? 'Kuota PO sudah penuh'
                    : 'dari ' + d.total + ' pcs (semua varian)';
                refresh();
            });
    }, 5000);
})();
</script>

<?php require __DIR__ . '/customer/includes/footer.php'; ?>
