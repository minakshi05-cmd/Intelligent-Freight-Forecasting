<?php
/**
 * Shared page layout (top part): sidebar + top bar.
 * Set $pageTitle and $activePage before including this file.
 */
require_once __DIR__ . '/auth.php';
$pageTitle  = $pageTitle ?? 'Dashboard';
$activePage = $activePage ?? '';
$user = current_user();
$nav = [
    'dashboard'   => ['index.php',          'bi-speedometer2',  __('nav_dashboard', 'Dashboard')],
    'analysis'    => ['analysis.php',        'bi-clipboard-data', __('nav_analysis', 'New Analysis')],
    'history'     => ['history.php',         'bi-clock-history',  __('nav_history', 'Analysis History')],
    'requests'    => ['my_requests.php',     'bi-send-check',     __('nav_requests', 'My Requests')],
    'map'         => ['port_monitoring.php', 'bi-geo-alt',       __('nav_port_monitoring', 'Port Monitoring')],
    'reference'   => ['reference.php',       'bi-database',       __('nav_reference', 'Ports & Vessels')],
    'analytics'   => ['analytics.php',       'bi-bar-chart-line', __('nav_analytics', 'Analytics')],
    'alerts'      => ['alerts.php',          'bi-bell',           __('nav_alerts', 'Alerts')],
    'settings'    => ['settings.php',        'bi-gear',           __('nav_settings', 'Settings')],
];
?>
<!DOCTYPE html>
<html lang="<?= h(current_lang()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle) ?> | FreightPro</title>
    <meta name="description" content="FreightPro - Intelligent Freight Chartering &amp; Cargo Procurement decision-support dashboard.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <?php foreach (($extraStyles ?? []) as $href): ?>
        <link href="<?= h($href) ?>" rel="stylesheet">
    <?php endforeach; ?>
</head>
<body>
<div class="fp-shell">
    <aside class="fp-sidebar" id="fpSidebar">
        <a class="fp-brand" href="index.php">
            <span class="fp-brand-icon"><i class="bi bi-compass"></i></span>
            <span><strong>FreightPro</strong><small>Chartering &amp; Procurement</small></span>
        </a>
        <nav class="fp-nav" aria-label="Main navigation">
            <?php foreach ($nav as $key => [$href, $icon, $label]): ?>
                <a href="<?= h($href) ?>" class="fp-nav-link<?= $activePage === $key ? ' active' : '' ?>">
                    <i class="bi <?= h($icon) ?>"></i><span><?= h($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="fp-sidebar-foot">
            <i class="bi bi-shield-check"></i> FreightPro &middot; Intelligent Freight Forecasting
        </div>
    </aside>

    <div class="fp-main">
        <header class="fp-topbar">
            <button class="btn btn-light fp-menu-btn" type="button" id="fpMenuBtn" aria-label="Toggle navigation">
                <i class="bi bi-list"></i>
            </button>
            <h1 class="fp-page-title"><?= h($pageTitle) ?></h1>
            <div class="fp-user">
                <?php
                $currPageScript = basename($_SERVER['PHP_SELF'] ?? 'index.php');
                $currQueryStr   = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
                $toggleReturn   = urlencode($currPageScript . $currQueryStr);
                $targetLang     = current_lang() === 'hi' ? 'en' : 'hi';
                ?>
                <a href="settings.php?set_lang=<?= h($targetLang) ?>&return=<?= $toggleReturn ?>" class="badge rounded-pill bg-light text-secondary border text-decoration-none px-2 py-1" title="<?= current_lang() === 'hi' ? 'Switch to English' : 'हिन्दी में बदलें' ?>">
                    <i class="bi bi-translate me-1"></i><?= current_lang() === 'hi' ? 'हिन्दी (Switch EN)' : 'EN (Switch हिन्दी)' ?>
                </a>
                <div class="fp-user-info text-end">
                    <div class="fw-semibold"><?= h($user['name'] ?? '') ?></div>
                    <small class="text-muted text-capitalize"><?= h($user['role'] ?? '') ?></small>
                </div>
                <a class="btn btn-outline-secondary btn-sm" href="logout.php"><i class="bi bi-box-arrow-right"></i> <?= h(__('nav_logout', 'Logout')) ?></a>
            </div>
        </header>

        <main class="fp-content">
            <?php foreach (pull_flash() as $flash): ?>
                <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= h($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>
