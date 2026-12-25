<footer class="site-footer">
    <div class="wrap">
        <div class="footer-grid">
            <div>
                <h4>Sweet Lissa</h4>
                <p><?= h(SITE_TAGLINE) ?></p>
            </div>
            <div>
                <h4>Navigasi</h4>
                <nav>
                    <a href="index.php">Beranda</a>
                    <a href="menu.php">Menu</a>
                    <a href="cara-pesan.php">Cara Pesan</a>
                    <a href="faq.php">FAQ</a>
                </nav>
            </div>
            <div>
                <h4>Kontak</h4>
                <a href="<?= h(whatsapp_link()) ?>" target="_blank" style="color:#fff;font-weight:600;">Chat WhatsApp &rarr;</a>
                <div class="social-links">
                    <a href="<?= h(SITE_INSTAGRAM_URL) ?>" target="_blank" rel="noopener" aria-label="Instagram Sweet Lissa">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg>
                        Instagram
                    </a>
                    <a href="<?= h(SITE_TIKTOK_URL) ?>" target="_blank" rel="noopener" aria-label="TikTok Sweet Lissa">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5"/></svg>
                        TikTok
                    </a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            &copy; <?= date('Y') ?> Sweet Lissa. Semua hak cipta dilindungi.
        </div>
    </div>
</footer>

<a href="<?= h(whatsapp_link()) ?>" target="_blank" class="wa-float" title="Chat WhatsApp Sweet Lissa">&#128172;</a>

<script src="assets/js/poll.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/poll.js') ?: 1 ?>"></script>
<script>
// Status PO & kuota diperbarui otomatis di semua halaman customer, tanpa reload.
(function () {
    slPoll(function () {
        return fetch('kuota.php', { cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                var buka = d.po === 'Buka';
                document.querySelectorAll('[data-po-open]').forEach(function (el) { el.hidden = !buka; });
                document.querySelectorAll('[data-po-closed]').forEach(function (el) { el.hidden = buka; });
                var s = document.getElementById('hero-kuota-sisa');
                if (s) s.textContent = d.sisa;
                if (buka && document.querySelector('[data-reload-on-open]')) location.reload();
            });
    }, 6000);
})();
</script>

<?php if (!empty($_SESSION['sl_customer'])): ?>
<script>
window.addEventListener('pageshow', function (event) {
    if (event.persisted) location.reload();
});
</script>
<?php endif; ?>
</body>
</html>
