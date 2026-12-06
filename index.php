<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$pdo    = db();
$stats  = dashboard_stats($pdo);
$market = market_overview($pdo, 6);
$recent = list_requests($pdo, [], 5);
$alerts = array_slice(build_alerts($pdo), 0, 4);

$pageTitle  = 'Dashboard';
$activePage = 'dashboard';
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'];
$pageScripts  = ['assets/js/charts.js'];
require __DIR__ . '/includes/header.php';

$kpis = [
    ['Procurement requests', (string) $stats['requests'],           'bi-clipboard-check', 'kpi-blue', ''],
    ['Ports in database',    (string) $stats['ports'],              'bi-geo-alt',         'kpi-teal', ''],
    ['Vessel types',         (string) $stats['vessel_types'],       'bi-truck',           'kpi-purple', ''],
    ['Avg reference rate',   inr($stats['avg_rate']),               'bi-currency-rupee',  'kpi-amber', '/MT'],
    ['High-risk routes',     (string) $stats['high_risk_routes'],   'bi-shield-exclamation', 'kpi-red', ''],
    ['Vessel matches found', (string) $stats['vessel_matches'],     'bi-check2-circle',   'kpi-green', ''],
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div>
        <h2 class="h5 mb-0">Welcome, <?= h(current_user()['name']) ?></h2>
        <small class="text-muted">Overview of chartering analyses and market reference indicators.</small>
    </div>
    <a href="analysis.php" class="btn btn-fp"><i class="bi bi-plus-circle me-1"></i> New Analysis</a>
</div>

<div class="row g-3 mb-3">
    <?php foreach ($kpis as [$label, $value, $icon, $tone, $unit]): ?>
        <div class="col-6 col-lg-4 col-xl-2">
            <div class="fp-card fp-kpi">
                <div class="fp-kpi-icon <?= h($tone) ?>"><i class="bi <?= h($icon) ?>"></i></div>
                <div class="fp-kpi-body">
                    <div class="fp-kpi-value" title="<?= h($value . ($unit ? ' ' . $unit : '')) ?>">
                        <?= h($value) ?><?php if ($unit): ?><span class="fp-kpi-unit"><?= h($unit) ?></span><?php endif; ?>
                    </div>
                    <div class="fp-kpi-label" title="<?= h($label) ?>"><?= h($label) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-graph-up"></i>Freight rate trend (monthly average, sample data)</span></div>
            <div class="fp-card-body"><div class="fp-chart-box"><canvas id="chartTrend"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-pie-chart"></i>Risk distribution</span></div>
            <div class="fp-card-body"><div class="fp-chart-box"><canvas id="chartRisk"></canvas></div></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-globe2"></i>Route / market overview</span>
                <a href="history.php" class="small">View all</a></div>
            <div class="table-responsive">
                <table class="table fp-table">
                    <thead><tr><th>Route</th><th>Cargo</th><th>Vessel</th><th class="text-end">Ref. rate</th><th>Guidance</th><th>Risk</th></tr></thead>
                    <tbody>
                    <?php if (!$market): ?>
                        <tr><td colspan="6"><div class="fp-empty"><i class="bi bi-inbox"></i>No analyses yet. Run your first one.</div></td></tr>
                    <?php endif; ?>
                    <?php foreach ($market as $m): ?>
                        <tr>
                            <td><a href="result.php?id=<?= (int) $m['id'] ?>" class="text-decoration-none fw-semibold">
                                <?= h($m['origin_name']) ?><i class="bi bi-arrow-right fp-route-arrow"></i><?= h($m['destination_name']) ?></a></td>
                            <td><?= h($m['cargo_type']) ?></td>
                            <td><?= h($m['recommended_vessel'] ?? 'None') ?></td>
                            <td class="text-end"><?= $m['estimated_rate'] !== null ? h(inr((float) $m['estimated_rate'])) : 'N/A' ?></td>
                            <td><?= guidance_badge($m['market_guidance']) ?></td>
                            <td><?= risk_badge($m['risk_level']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-bell"></i>Alerts</span><a href="alerts.php" class="small">View all</a></div>
            <div class="fp-card-body d-grid gap-2">
                <?php if (!$alerts): ?>
                    <div class="fp-empty"><i class="bi bi-check-circle"></i>No alerts right now.</div>
                <?php endif; ?>
                <?php foreach ($alerts as $a): ?>
                    <div class="fp-alert-item <?= h($a['type']) ?>">
                        <i class="bi <?= h($a['icon']) ?> ico"></i>
                        <div><div class="fw-semibold small"><?= h($a['title']) ?></div>
                            <div class="text-muted small"><?= h($a['detail']) ?></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="fp-card">
    <div class="fp-card-header"><span><i class="bi bi-clock-history"></i>Recent requests</span><a href="history.php" class="small">Full history</a></div>
    <div class="table-responsive">
        <table class="table fp-table">
            <thead><tr><th>ID</th><th>Route</th><th>Cargo</th><th class="text-end">Quantity</th><th>Vessel</th><th class="text-end">Est. cost</th><th>Risk</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$recent): ?>
                <tr><td colspan="8"><div class="fp-empty"><i class="bi bi-inbox"></i>No requests yet.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($recent as $r): ?>
                <tr>
                    <td><a href="result.php?id=<?= (int) $r['id'] ?>"><?= h(request_code((int) $r['id'])) ?></a></td>
                    <td><?= h($r['origin_name']) ?> <i class="bi bi-arrow-right fp-route-arrow"></i> <?= h($r['destination_name']) ?></td>
                    <td><?= h($r['cargo_type']) ?></td>
                    <td class="text-end"><?= h(format_mt((float) $r['cargo_quantity'])) ?></td>
                    <td><?= h($r['recommended_vessel'] ?? 'None') ?></td>
                    <td class="text-end"><?= $r['estimated_cost'] !== null ? h(inr_crore((float) $r['estimated_cost'])) : 'N/A' ?></td>
                    <td><?= risk_badge($r['risk_level']) ?></td>
                    <td class="text-muted small"><?= h(format_date($r['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Canvases that the dashboard does not display still need to exist? No - charts.js skips missing canvases. -->
<?php require __DIR__ . '/includes/footer.php'; ?>
