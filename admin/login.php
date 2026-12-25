<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id_user, username, password FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $user['id_user'];
            $_SESSION['admin_username'] = $user['username'];
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Username atau password salah.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Sweet Lissa Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?: time() ?>">
    <link rel="stylesheet" href="../assets/css/admin-login.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin-login.css') ?: time() ?>">
</head>
<body class="login-page">
<div class="login-bg" aria-hidden="true">
    <span class="blob blob-1"></span><span class="blob blob-2"></span><span class="blob blob-3"></span>
    <img class="float-photo p1" src="../assets/uploads/products/classic_og.jpg" alt="">
    <img class="float-photo p2" src="../assets/uploads/products/strawbelle.jpg" alt="">
    <img class="float-photo p3" src="../assets/uploads/products/tiramisu.jpg" alt="">
    <img class="float-photo p4" src="../assets/uploads/products/matcha_berry.jpg" alt="">
</div>

<main class="login-card">
    <div class="login-brand">
        <span class="logo-badge">🍪</span>
        <span class="login-brand-name">Sweet Lissa</span>
    </div>
    <h1>Masuk Admin</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="login-form">
        <label class="field-label" for="username">Username</label>
        <div class="field">
            <svg class="field-icon" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <input type="text" id="username" name="username" required autofocus autocomplete="username" aria-label="Username">
        </div>
        <label class="field-label" for="password">Password</label>
        <div class="field">
            <svg class="field-icon" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            <input type="password" name="password" id="password" required autocomplete="current-password" aria-label="Password">
            <button type="button" class="pw-toggle" id="pw-toggle" aria-label="Tampilkan password">
                <svg viewBox="0 0 24 24" width="18" height="18"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
        </div>
        <button type="submit" class="login-btn" id="login-btn">Masuk</button>
    </form>
</main>

<script>
(function () {
    var pw = document.getElementById('password');
    document.getElementById('pw-toggle').addEventListener('click', function () {
        pw.type = pw.type === 'password' ? 'text' : 'password';
    });
    document.getElementById('login-form').addEventListener('submit', function () {
        var b = document.getElementById('login-btn');
        b.textContent = 'Memeriksa...';
        setTimeout(function () { b.disabled = true; }, 0);
    });
})();
</script>
</body>
</html>
