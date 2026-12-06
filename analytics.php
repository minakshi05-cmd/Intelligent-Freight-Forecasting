<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$pageTitle  = 'Analytics';
$activePage = 'analytics';
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'];
$pageScripts  = ['assets/js/charts.js'];
require __DIR__ . '/includes/header.php';

$cards = [
    ['chartTrend',      'bi-graph-up',   'Freight rate trend by vessel type (monthly average)', 'col-lg-8', 'tall'],
    ['chartVessels',    'bi-pie-chart',  'Recommended vessel distribution', 'col-lg-4', 'tall'],
    ['chartRoutes',     'bi-bar-chart',  'Route comparison: Panamax coal rate by origin (latest month)', 'col-lg-6', ''],
    ['chartCargo',      'bi-bar-chart',  'Cargo distribution (requested MT)', 'col-lg-6', ''],
    ['chartRisk',       'bi-shield',     'Risk distribution', 'col-lg-4', ''],
    ['chartHandling',   'bi-speedometer','Port handling comparison (MT/day)', 'col-lg-8', 'tall'],
    ['chartCongestion', 'bi-hourglass-split', 'Port congestion: sample waiting hours', 'col-12', 'tall'],
];
?>
<div class="fp-note mb-3"><i class="bi bi-bar-chart-line me-1"></i> Historical freight trends, route rate comparisons, and operational port conditions across key overseas bulk trade corridors to the East Coast of India.</div>
<div class="row g-3">
    <?php foreach ($cards as [$id, $icon, $title, $col, $size]): ?>
        <div class="<?= h($col) ?>">
            <div class="fp-card h-100">
                <div class="fp-card-header"><span><i class="bi <?= h($icon) ?>"></i><?= h($title) ?></span></div>
                <div class="fp-card-body"><div class="fp-chart-box <?= h($size) ?>"><canvas id="<?= h($id) ?>"></canvas></div></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
