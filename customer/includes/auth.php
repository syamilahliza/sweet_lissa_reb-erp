<?php
// Customer authentication is separate from admin authentication and checkout state.
// The browser receives a random token, never a customer ID, phone number or PIN.
const SL_CUSTOMER_COOKIE = 'sl_customer_device_v2';
const SL_DEVICE_DAYS = 90;
const SL_SESSION_HOURS = 12;
const SL_PIN_MAX_ATTEMPTS = 5;

function customer_cookie_options(int $expires): array
{
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    return [
        'expires' => $expires, 'path' => $path . '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true, 'samesite' => 'Lax',
    ];
}

function customer_clear_cookie(): void
{
    setcookie(SL_CUSTOMER_COOKIE, '', customer_cookie_options(time() - 3600));
    unset($_COOKIE[SL_CUSTOMER_COOKIE]);
}

function customer_clear_checkout(): void
{
    unset($_SESSION['sl_customer'], $_SESSION['sl_cart'], $_SESSION['sl_prefill'],
        $_SESSION['sl_orders'], $_SESSION['sl_last_order'], $_SESSION['sl_flash_error'], $_SESSION['sl_checkout_completed'], $_SESSION['sl_order_feedback'], $_SESSION['sl_checkout_error']);
}

function customer_token_parts(): ?array
{
    $cookie = $_COOKIE[SL_CUSTOMER_COOKIE] ?? '';
    if (!is_string($cookie) || !preg_match('/\A([a-f0-9]{32})\.([a-f0-9]{64})\z/', $cookie, $matches)) {
        return null;
    }
    return [$matches[1], $matches[2]];
}

function customer_session_init(PDO $pdo): void
{
    $parts = customer_token_parts();
    $row = false;
    if ($parts) {
        $stmt = $pdo->prepare('SELECT c.id_customer, c.nama_customer, c.no_telp, t.validator_hash, t.remember_device
            FROM customer_tokens t JOIN customers c ON c.id_customer = t.id_customer
            WHERE t.selector = ? AND t.expires_at > NOW() AND c.pin_hash IS NOT NULL');
        $stmt->execute([$parts[0]]);
        $candidate = $stmt->fetch();
        if ($candidate && hash_equals($candidate['validator_hash'], hash('sha256', $parts[1]))) {
            $row = $candidate;
        }
    }
    if (!$row) {
        if (isset($_COOKIE[SL_CUSTOMER_COOKIE])) { customer_clear_cookie(); }
        customer_clear_checkout();
        return;
    }
    if (($_SESSION['sl_customer']['id_customer'] ?? null) !== $row['id_customer']) {
        customer_clear_checkout();
        unset($_SESSION['sl_csrf']);
    }
    // Perpanjang hanya pada navigasi nyata; polling otomatis bukan aktivitas pelanggan.
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ((int) $row['remember_device'] === 1 && !in_array($page, ['kuota.php', 'order-status.php', 'pesanan-status.php'], true)) {
        $stmt = $pdo->prepare('UPDATE customer_tokens SET expires_at = DATE_ADD(NOW(), INTERVAL ' . SL_DEVICE_DAYS . ' DAY)
            WHERE selector = ? AND validator_hash = ? AND expires_at > NOW() AND remember_device = 1');
        $stmt->execute([$parts[0], $row['validator_hash']]);
        // PDO may return 0 on same-second no-op: reread to distinguish from revoked/expired token.
        $stmt = $pdo->prepare('SELECT UNIX_TIMESTAMP(expires_at) FROM customer_tokens
            WHERE selector = ? AND validator_hash = ? AND expires_at > NOW() AND remember_device = 1');
        $stmt->execute([$parts[0], $row['validator_hash']]);
        $expiry = $stmt->fetchColumn();
        if (!$expiry) {
            customer_clear_cookie();
            customer_clear_checkout();
            unset($_SESSION['sl_csrf']);
            return;
        }
        setcookie(SL_CUSTOMER_COOKIE, $parts[0] . '.' . $parts[1], customer_cookie_options((int) $expiry));
    }
    $_SESSION['sl_customer'] = [
        'id_customer' => $row['id_customer'], 'nama' => $row['nama_customer'], 'no_telp' => $row['no_telp'],
    ];
}

function customer_create_token(PDO $pdo, string $id_customer, bool $remember): string
{
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $interval = $remember ? SL_DEVICE_DAYS . ' DAY' : SL_SESSION_HOURS . ' HOUR';
    $stmt = $pdo->prepare('INSERT INTO customer_tokens (selector, validator_hash, id_customer, remember_device, expires_at)
        VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ' . $interval . '))');
    $stmt->execute([$selector, hash('sha256', $validator), $id_customer, $remember ? 1 : 0]);
    return $selector . '.' . $validator;
}

function customer_finish_login(array $customer, string $token, bool $remember): void
{
    setcookie(SL_CUSTOMER_COOKIE, $token,
        customer_cookie_options($remember ? time() + 86400 * SL_DEVICE_DAYS : 0));
    session_regenerate_id(true);
    customer_clear_checkout();
    unset($_SESSION['sl_csrf']);
    $_SESSION['sl_customer'] = [
        'id_customer' => $customer['id_customer'], 'nama' => $customer['nama_customer'], 'no_telp' => $customer['no_telp'],
    ];
}

function customer_logout(PDO $pdo): void
{
    $parts = customer_token_parts();
    if ($parts) {
        $stmt = $pdo->prepare('DELETE FROM customer_tokens WHERE selector = ? AND validator_hash = ?');
        $stmt->execute([$parts[0], hash('sha256', $parts[1])]);
    }
    customer_clear_cookie();
    customer_clear_checkout();
    unset($_SESSION['sl_csrf']);
    session_regenerate_id(true);
}

function customer_csrf(): string
{
    if (empty($_SESSION['sl_csrf'])) {
        $_SESSION['sl_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['sl_csrf'];
}

function customer_check_csrf(): bool
{
    return isset($_SESSION['sl_csrf'], $_POST['csrf']) && is_string($_POST['csrf'])
        && hash_equals($_SESSION['sl_csrf'], $_POST['csrf']);
}

function customer_require_login(string $destination = 'pesanan'): void
{
    if (empty($_SESSION['sl_customer'])) {
        header('Location: masuk.php?tujuan=' . urlencode($destination));
        exit;
    }
}

function customer_owns_order(array $order): bool
{
    return isset($_SESSION['sl_customer']['id_customer'])
        && $_SESSION['sl_customer']['id_customer'] === $order['id_customer'];
}

function customer_valid_phone(string $phone): bool
{
    return preg_match('/\A62[0-9]{8,13}\z/', $phone) === 1;
}

function customer_valid_pin(string $pin): bool
{
    return preg_match('/\A[0-9]{6}\z/', $pin) === 1;
}

// Per-account throttling lives in the DB, so opening a new browser does not bypass it.
// Caller holds a row lock (SELECT FOR UPDATE).
function customer_record_failure(PDO $pdo, array $row): void
{
    $attempts = (int) $row['pin_attempts'] + 1;
    $stmt = $pdo->prepare('UPDATE customers SET pin_attempts = ?, pin_locked_until = '
        . ($attempts >= SL_PIN_MAX_ATTEMPTS ? 'DATE_ADD(NOW(), INTERVAL 15 MINUTE)' : 'NULL')
        . ' WHERE id_customer = ?');
    $stmt->execute([$attempts >= SL_PIN_MAX_ATTEMPTS ? 0 : $attempts, $row['id_customer']]);
}
