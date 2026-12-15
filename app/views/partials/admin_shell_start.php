<?php
$pageTitle = $pageTitle ?? 'StockManager';
$breadcrumb = $breadcrumb ?? $pageTitle;
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$currentUser = $_SESSION['user'] ?? null;
$isVisitor = ($currentUser['role'] ?? '') === 'visiteur';
$canManageStock = in_array($currentUser['role'] ?? '', ['admin', 'gestionnaire'], true);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$breadcrumbs = is_array($breadcrumb) ? $breadcrumb : [['label' => (string) $breadcrumb]];
$showHomeBreadcrumb = !is_array($breadcrumb);
$isActive = static function (string $path) use ($currentPath): string {
    return $currentPath === $path || ($path !== '/' && strpos($currentPath, $path . '/') === 0) ? ' active' : '';
};
$cspNonce = \Flight::get('csp_nonce');
?>
<!doctype html>
<html lang="<?= $escape(\app\utils\Lang::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape((string) $pageTitle) ?> - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.17.1/styles/overlayscrollbars.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@4.10.4/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="/assets/app.css">
    <script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">
    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a></li>
                <li class="nav-item d-none d-md-block"><span class="nav-link fw-semibold">StockManager</span></li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <?php if ($currentUser !== null): ?>
                    <li class="nav-item d-flex align-items-center me-3 small text-secondary">
                        <i class="bi bi-person-circle me-1"></i><?= $escape((string) $currentUser['nom']) ?>
                    </li>
                    <li class="nav-item">
                        <form method="post" action="/logout">
                            <input type="hidden" name="csrf_token" value="<?= $escape(\app\utils\Csrf::token()) ?>">
                            <button class="btn btn-outline-secondary btn-sm mt-1" type="submit"><i class="bi bi-box-arrow-right me-1"></i><?= $escape(t('nav.logout')) ?></button>
                        </form>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <aside class="app-sidebar bg-dark shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="/" class="brand-link"><i class="bi bi-box-seam me-2"></i><span class="brand-text fw-light">StockManager</span></a>
        </div>
        <div class="sidebar-wrapper">
            <nav class="mt-2" aria-label="<?= $escape(t('nav.main')) ?>">
                <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                    <?php if ($isVisitor): ?>
                        <li class="nav-item"><a href="/boutique" class="nav-link<?= $isActive('/boutique') ?>"><i class="nav-icon bi bi-shop"></i><p><?= $escape(t('nav.shop')) ?></p></a></li>
                        <li class="nav-item"><a href="/mes-commandes" class="nav-link<?= $isActive('/mes-commandes') ?>"><i class="nav-icon bi bi-receipt"></i><p><?= $escape(t('nav.my_orders')) ?></p></a></li>
                    <?php else: ?>
                        <li class="nav-item"><a href="/" class="nav-link<?= $isActive('/') ?>"><i class="nav-icon bi bi-speedometer2"></i><p><?= $escape(t('nav.dashboard')) ?></p></a></li>
                        <li class="nav-item"><a href="/fournisseurs" class="nav-link<?= $isActive('/fournisseurs') ?>"><i class="nav-icon bi bi-truck"></i><p><?= $escape(t('nav.suppliers')) ?></p></a></li>
                        <li class="nav-item"><a href="/produits" class="nav-link<?= $isActive('/produits') ?>"><i class="nav-icon bi bi-box-seam"></i><p><?= $escape(t('nav.products')) ?></p></a></li>
                        <?php if ($canManageStock): ?>
                            <li class="nav-item"><a href="/entrees" class="nav-link<?= $isActive('/entrees') ?>"><i class="nav-icon bi bi-box-arrow-in-down"></i><p><?= $escape(t('nav.stock_in')) ?></p></a></li>
                        <?php endif; ?>
                        <li class="nav-item"><a href="/sorties" class="nav-link<?= $isActive('/sorties') ?>"><i class="nav-icon bi bi-box-arrow-up"></i><p><?= $escape(t('nav.stock_out')) ?></p></a></li>
                        <li class="nav-item"><a href="/stock" class="nav-link<?= $isActive('/stock') ?>"><i class="nav-icon bi bi-clipboard-data"></i><p><?= $escape(t('nav.stock')) ?></p></a></li>
                        <li class="nav-item"><a href="/categories" class="nav-link<?= $isActive('/categories') ?>"><i class="nav-icon bi bi-tags"></i><p><?= $escape(t('nav.categories')) ?></p></a></li>
                        <li class="nav-item"><a href="/mouvements" class="nav-link<?= $isActive('/mouvements') ?>"><i class="nav-icon bi bi-arrow-left-right"></i><p><?= $escape(t('nav.movements')) ?></p></a></li>
                        <?php if ($canManageStock): ?>
                            <li class="nav-item"><a href="/commandes" class="nav-link<?= $isActive('/commandes') ?>"><i class="nav-icon bi bi-bag-check"></i><p><?= $escape(t('nav.orders')) ?></p></a></li>
                        <?php endif; ?>
                        <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                            <li class="nav-item"><a href="/admin" class="nav-link<?= $isActive('/admin') ?>"><i class="nav-icon bi bi-shield-lock"></i><p><?= $escape(t('nav.admin')) ?></p></a></li>
                            <li class="nav-item"><a href="/admin/corbeille" class="nav-link<?= $isActive('/admin/corbeille') ?>"><i class="nav-icon bi bi-trash3"></i><p><?= $escape(t('nav.trash')) ?></p></a></li>
                            <li class="nav-item"><a href="/admin/journal" class="nav-link<?= $isActive('/admin/journal') ?>"><i class="nav-icon bi bi-journal-text"></i><p><?= $escape(t('nav.journal')) ?></p></a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                    <li class="nav-item"><a href="/profil" class="nav-link<?= $isActive('/profil') ?>"><i class="nav-icon bi bi-person-circle"></i><p><?= $escape(t('nav.profile')) ?></p></a></li>
                </ul>
            </nav>
        </div>
    </aside>
    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <div class="row"><div class="col-sm-6"><h3 class="mb-0"><?= $escape((string) $pageTitle) ?></h3></div><div class="col-sm-6"><ol class="breadcrumb float-sm-end"><?php if ($showHomeBreadcrumb): ?><li class="breadcrumb-item"><a href="/"><?= $escape(t('nav.home')) ?></a></li><?php endif; ?><?php foreach ($breadcrumbs as $item): ?><?php if (!empty($item['url'])): ?><li class="breadcrumb-item"><a href="<?= $escape((string) $item['url']) ?>"><?= $escape((string) ($item['label'] ?? '')) ?></a></li><?php else: ?><li class="breadcrumb-item active" aria-current="page"><?= $escape((string) ($item['label'] ?? '')) ?></li><?php endif; ?><?php endforeach; ?></ol></div></div>
            </div>
        </div>
        <div class="app-content"><div class="container-fluid">
