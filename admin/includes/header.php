<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? h($page_title) . ' - ' : '' ?>Sweet Lissa Admin</title>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/admin.css') ?: time() ?>">
</head>
<body>
<div class="admin-layout">
    <button class="sidebar-toggle" onclick="document.querySelector('.sidebar').classList.toggle('open')">&#9776;</button>
    <aside class="sidebar">
        <div class="sidebar-top">
            <span class="logo-badge">🍪</span>
            <div>
                <div class="sidebar-brand">Sweet Lissa</div>
                <div class="sidebar-sub">Admin Panel</div>
            </div>
        </div>
        <nav>
            <span class="nav-group-label">Menu Utama</span>
            <a href="dashboard.php" class="<?= ($active_menu ?? '') === 'dashboard' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/></svg>
                Dashboard
            </a>

            <span class="nav-group-label">Kelola Toko</span>
            <a href="categories.php" class="<?= ($active_menu ?? '') === 'categories' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M20.59 13.41 11 3.83A2 2 0 0 0 9.59 3.2L4 3a1 1 0 0 0-1 1l.2 5.59a2 2 0 0 0 .63 1.41l9.58 9.59a2 2 0 0 0 2.83 0l4.35-4.35a2 2 0 0 0 0-2.83Z"/><circle cx="7.5" cy="7.5" r="1.2" fill="currentColor" stroke="none"/></svg>
                Kelola Kategori
            </a>
            <a href="products.php" class="<?= ($active_menu ?? '') === 'products' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="m21 8-9-5-9 5 9 5 9-5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/></svg>
                Kelola Produk
            </a>
            <a href="stock.php" class="<?= ($active_menu ?? '') === 'stock' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M21 8 12 3 3 8l9 5 9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/></svg>
                Stok / Kuota PO
            </a>
            <a href="orders.php" class="<?= ($active_menu ?? '') === 'orders' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M6 2h9l3 3v17H6Z"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>
                Pesanan
            </a>

            <a href="customer_access.php" class="<?= ($active_menu ?? '') === 'customer_access' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
                Akses Pelanggan
            </a>

            <span class="nav-group-label">Laporan</span>
            <a href="reports.php" class="<?= ($active_menu ?? '') === 'reports' ? 'active' : '' ?>">
                <svg class="nav-icon" viewBox="0 0 24 24"><path d="M3 3v18h18"/><rect x="7" y="12" width="3" height="6"/><rect x="12" y="8" width="3" height="10"/><rect x="17" y="5" width="3" height="13"/></svg>
                Laporan
            </a>
        </nav>
        <a href="logout.php" class="logout-link">
            <svg class="nav-icon" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            Keluar
        </a>
    </aside>
    <main class="content">
        <header class="topbar">
            <h1><?= h($page_title ?? '') ?></h1>
            <div class="admin-user">
                <span class="user-avatar"><?= h(strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1))) ?></span>
                <div>
                    <span class="user-name"><?= h($_SESSION['admin_username'] ?? '') ?></span>
                    <span class="user-role">Admin</span>
                </div>
            </div>
        </header>
        <div class="content-body">
