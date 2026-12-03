<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Hanya admin yang boleh mengakses halaman admin
if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: index.php?action=login");
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= htmlspecialchars(
            $page_title ?? 'Dashboard Admin - BeliLapak'
        ); ?>
    </title>

    <link
        rel="stylesheet"
        href="/BeliLapak/src/static/css/style.css?v=<?= time(); ?>"
    >

</head>

<body class="admin-body">

<div class="admin-container">

    <!-- SIDEBAR ADMIN -->
    <aside class="admin-sidebar">

        <div class="sidebar-brand">
            BeliLapak
        </div>

        <div class="sidebar-label">
            ADMIN PANEL
        </div>

        <ul class="sidebar-menu">

            <li>
                <a
                    href="index.php?action=admin_dashboard"
                    class="<?= (
                        isset($active_page) &&
                        $active_page === 'dashboard'
                    ) ? 'active' : ''; ?>"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard</span>
                </a>
            </li>

            <li>
                <a
                    href="index.php?action=manage_products"
                    class="<?= (
                        isset($active_page) &&
                        $active_page === 'products'
                    ) ? 'active' : ''; ?>"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/>
                        <path d="m3.3 7 8.7 5 8.7-5"/>
                        <path d="M12 22V12"/>
                    </svg>
                    <span>Kelola Produk</span>
                </a>
            </li>

            <li>
                <a
                    href="index.php?action=manage_stock"
                    class="<?= (
                        isset($active_page) &&
                        $active_page === 'stock'
                    ) ? 'active' : ''; ?>"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m12 3 9 4.5-9 4.5-9-4.5Z"/>
                        <path d="m3 12 9 4.5 9-4.5"/>
                        <path d="m3 16.5 9 4.5 9-4.5"/>
                    </svg>
                    <span>Kelola Stok</span>
                </a>
            </li>

            <li>
                <a
                    href="index.php?action=order_list"
                    class="<?= (
                        isset($active_page) &&
                        $active_page === 'orders'
                    ) ? 'active' : ''; ?>"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/>
                        <path d="M3 6h18"/>
                        <path d="M16 10a4 4 0 0 1-8 0"/>
                    </svg>
                    <span>Daftar Pesanan</span>
                </a>
            </li>

            <li class="logout-item">

                <a href="index.php?action=logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Keluar</span>
                </a>

            </li>

        </ul>

    </aside>


    <!-- AREA UTAMA ADMIN -->
    <main class="admin-main">

        <header class="admin-header">

            <h2>
                <?= htmlspecialchars(
                    $page_title ?? 'Dashboard'
                ); ?>
            </h2>

            <div class="admin-profile">

                <div class="admin-avatar">
                    A
                </div>

                <div class="admin-profile-text">

                    <span>Halo,</span>

                    <strong>
                        <?= htmlspecialchars(
                            $_SESSION['nama'] ?? 'Admin'
                        ); ?>
                    </strong>

                </div>

            </div>

        </header>


        <div class="admin-content">