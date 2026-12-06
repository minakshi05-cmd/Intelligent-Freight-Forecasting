<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/ml_api.php';
require_login();

$pdo = db();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$req = $id ? fetch_request($pdo, (int) $id) : null;
if (!$req) {
    set_flash('danger', 'That request was not found.');
    redirect('history.php');
}

// Re-run the rules on the saved inputs to show the full vessel comparison and rate history.
$analysis = build_analysis($pdo, [
    'origin_port_id' => (int) $req['origin_port_id'], 'destination_port_id' => (int) $req['destination_port_id'],
    'cargo_type' => $req['cargo_type'], 'cargo_quantity' => (float) $req['cargo_quantity'],
    'contract_duration' => $req['contract_duration'], 'preferred_vessel' => $req['preferred_vessel'],
]);
$evaluations = $analysis['evaluations'] ?? [];
$vessel = $req['recommended_vessel'];
$history = ($vessel && isset($analysis['histories'][$vessel])) ? array_reverse($analysis['histories'][$vessel]) : []; // oldest first
$guidance = $vessel ? ($analysis['guidance'] ?? null) : null;
$riskReasons = split_lines($req['risk_reasons']);
$notes = split_lines($req['operational_notes']);
$recommended = $analysis['recommended'] ?? null;

// ── ML Prediction ─────────────────────────────────────────────────────────────
$mlResult = null;
if ($vessel && $vessel !== 'None') {
    $origin = fetch_port($pdo, (int) $req['origin_port_id']);
    $dest   = fetch_port($pdo, (int) $req['destination_port_id']);
    if ($origin && $dest) {
        $mlPayload = [
            'origin_port'      => $origin['port_name'],
            'destination_port' => $dest['port_name'],
            'vessel_type'      => $vessel,
            'cargo_type'       => $req['cargo_type'],
            'month'            => (int) date('n', strtotime($req['created_at'])),
        ];
        $mlResult = get_ml_prediction($mlPayload);
    }
}

$pageTitle  = 'Analysis ' . request_code((int) $req['id']);
$activePage = 'history';
$extraScripts = ['https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'];
require __DIR__ . '/includes/header.php';
$none = $vessel === null;
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 no-print">
    <div>
        <h2 class="h5 mb-0"><?= h($req['origin_name']) ?> <i class="bi bi-arrow-right fp-route-arrow"></i> <?= h($req['destination_name']) ?></h2>
        <small class="text-muted"><?= h(request_code((int) $req['id'])) ?> &middot; <?= h(format_date($req['created_at'], true)) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="charter_request.php?analysis_id=<?= (int)$req['id'] ?>" class="btn btn-fp btn-sm"><i class="bi bi-send me-1"></i>Request Charter</a>
        <a href="analysis.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-circle me-1"></i>New Analysis</a>
        <a href="history.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i>History</a>
        <button class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    </div>
</div>

<!-- Recommendation banner -->
<div class="fp-reco <?= $none ? 'fp-reco-none' : '' ?> mb-3">
    <?php if ($none): ?>
        <div class="label">Recommendation</div>
        <div class="vessel"><i class="bi bi-x-octagon me-2"></i>No compatible vessel found</div>
        <p class="mb-0 mt-2"><?= h($req['recommendation_text']) ?> Risk level: <strong>High</strong>.</p>
    <?php else: ?>
        <div class="row g-3 align-items-center">
            <div class="col-lg-4">
                <div class="label">Recommended vessel</div>
                <div class="vessel"><i class="bi bi-truck me-2"></i><?= h($vessel) ?></div>
                <?php if ($recommended): ?>
                    <div class="mt-1"><?= compat_badge($recommended['status']) ?>
                        <span class="small ms-1"><?= (int) $recommended['voyages'] ?> voyage<?= $recommended['voyages'] > 1 ? 's' : '' ?>, <?= h((string) $recommended['utilisation']) ?>% utilisation</span></div>
                <?php endif; ?>
            </div>
            <div class="col-6 col-lg-2"><div class="label">Reference rate</div><div class="big"><?= h(inr((float) $req['estimated_rate'])) ?>/MT</div></div>
            <div class="col-6 col-lg-3"><div class="label">Estimated cargo cost</div><div class="big"><?= h(inr((float) $req['estimated_cost'])) ?></div>
                <div class="small text-light opacity-75"><?= h(inr_crore((float) $req['estimated_cost'])) ?> &middot; <?= h(format_mt((float) $req['cargo_quantity'])) ?></div></div>
            <div class="col-lg-3"><div class="label">Risk level</div><div class="mt-1"><?= risk_badge($req['risk_level']) ?></div>
                <div class="mt-2"><?= guidance_badge($req['market_guidance']) ?></div></div>
        </div>
        <p class="mb-0 mt-3 small"><i class="bi bi-lightbulb me-1"></i><?= h($req['recommendation_text']) ?></p>
    <?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-card-checklist"></i>Request details</span></div>
            <div class="fp-card-body">
                <table class="table table-sm mb-0">
                    <tr><th class="text-muted fw-normal">Origin</th><td><?= h($req['origin_name']) ?>, <?= h($req['origin_country']) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Destination</th><td><?= h($req['destination_name']) ?>, <?= h($req['destination_country']) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Cargo</th><td><?= h($req['cargo_type']) ?> &middot; <?= h(format_mt((float) $req['cargo_quantity'])) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Contract</th><td><?= h($req['contract_duration']) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Preferred vessel</th><td><?= h($req['preferred_vessel']) ?></td></tr>
                    <tr><th class="text-muted fw-normal">Shipment window</th><td><?= h(date('F Y', strtotime($req['created_at']))) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-graph-up"></i>Market guidance</span></div>
            <div class="fp-card-body">
                <?php if ($guidance && $guidance['average'] !== null): ?>
                    <div class="d-flex flex-wrap gap-4 mb-2">
                        <div><div class="text-muted small">Current reference</div><div class="fw-bold fs-5"><?= h(inr($guidance['current'])) ?></div></div>
                        <div><div class="text-muted small">Recent average (<?= GUIDANCE_AVERAGE_MONTHS ?> mo)</div><div class="fw-bold fs-5"><?= h(inr($guidance['average'])) ?></div></div>
                        <div><div class="text-muted small">Difference</div><div class="fw-bold fs-5"><?= $guidance['difference_pct'] > 0 ? '+' : '' ?><?= h((string) $guidance['difference_pct']) ?>%</div></div>
                    </div>
                    <div><?= guidance_badge($guidance['status']) ?> <span class="small text-muted ms-1"><?= h($guidance['text']) ?></span></div>
                <?php else: ?>
                    <div class="text-muted">Market guidance is not available for this request.</div>
                <?php endif; ?>
                <div class="fp-note mt-3">Guidance compares the stored reference rate with its recent average. It is not a forecast and not financial advice.</div>
            </div>
        </div>
    </div>
</div>

<!-- ── ML Forecast & Market Outlook ────────────────────────────────────── -->
<?php if ($mlResult): ?>
<?php
$refRate = (float) ($req['estimated_rate'] ?? 0);
$projections = $mlResult['monthly_projection'] ?? [];
$mlRate = $mlResult['ok'] ? $mlResult['prediction'] : null;
$mlCost = $mlRate ? round($mlRate * (float) $req['cargo_quantity'], 2) : null;
$rateDiff = ($mlRate && $refRate > 0) ? (($mlRate - $refRate) / $refRate * 100) : null;

// Determine market outlook narrative from projections
$outlookText = 'Forward rates are projected to track historical seasonal patterns for this trade corridor.';
if ($mlResult['ok'] && count($projections) >= 2) {
    $firstRate = $projections[0]['predicted_rate_inr_mt'] ?? null;
    $lastRate = end($projections)['predicted_rate_inr_mt'] ?? null;
    if ($firstRate && $lastRate) {
        $projChange = (($lastRate - $firstRate) / $firstRate) * 100;
        if ($projChange > 2.0) {
            $outlookText = 'Seasonal projection indicates firming freight rates over the next 60 days (+' . round($projChange, 1) . '%). Forward vessel positioning or early chartering commitments may mitigate upward rate exposure.';
        } elseif ($projChange < -2.0) {
            $outlookText = 'Seasonal projection indicates softening freight rates over the next 60 days (' . round($projChange, 1) . '%). If delivery schedules permit laycan flexibility, monitoring prompt positions may offer procurement cost advantages.';
        } else {
            $outlookText = 'Seasonal projection indicates relatively stable freight rates over the next 60 days (within ±2% band). Normal spot chartering or planned contract liftings remain commercially viable.';
        }
    }
}

// Suggested chartering action
$suggestedAction = 'Proceed with planned chartering tender. Validate final owner offers against prevailing market fixtures before fixing.';
if ($req['risk_level'] === 'High') {
    $suggestedAction = 'High operational risk identified due to destination congestion or restricted berth dimensions. Prioritize vessel compatibility and negotiate sufficient laytime / demurrage tolerance over aggressive rate minimization.';
} elseif ($rateDiff !== null && $rateDiff < -3.0) {
    $suggestedAction = 'Model forecast is favorable relative to recent route averages. Prompt chartering recommended to lock in prevailing rate levels for this shipment window.';
} elseif ($rateDiff !== null && $rateDiff > 5.0) {
    $suggestedAction = 'Current forecast reflects elevated rate levels. Consider negotiating short laycan flexibility or evaluating split-cargo options if storage capacity permits.';
}
?>

<div class="fp-card mb-3 border border-2 border-primary-subtle">
    <div class="fp-card-header" style="background: linear-gradient(135deg, #0e7c86 0%, #1a7abf 100%); color:#fff;">
        <span><i class="bi bi-graph-up-arrow me-1"></i><strong>Intelligent Freight Rate Forecast</strong></span>
        <span class="badge" style="background:rgba(255,255,255,0.25); color:#fff;">
            <i class="bi bi-shield-check me-1"></i>Decision Support Forecast
        </span>
    </div>
    <div class="fp-card-body">
        <?php if ($mlResult['ok']): ?>
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3">
                    <div class="text-muted small mb-1">Predicted Freight Rate</div>
                    <div class="fw-bold fs-3 text-primary"><?= h(inr($mlRate)) ?><small class="text-muted fs-6">/MT</small></div>
                </div>
                <div class="col-md-4">
                    <div class="text-muted small mb-1">Estimated Cargo Freight Cost</div>
                    <div class="fw-bold fs-5 text-dark"><?= h(inr($mlCost)) ?></div>
                    <div class="small text-muted"><?= h(inr_crore($mlCost)) ?> &middot; <?= h(format_mt((float) $req['cargo_quantity'])) ?></div>
                </div>
                <div class="col-md-2">
                    <div class="text-muted small mb-1">vs Route Benchmark</div>
                    <?php if ($rateDiff !== null): ?>
                        <div class="fw-semibold <?= $rateDiff > 3 ? 'text-danger' : ($rateDiff < -3 ? 'text-success' : 'text-primary') ?>">
                            <?= $rateDiff > 0 ? '+' : '' ?><?= round($rateDiff, 1) ?>%
                        </div>
                        <div class="small text-muted">Ref: <?= h(inr($refRate)) ?>/MT</div>
                    <?php else: ?>
                        <div class="text-muted small">No reference rate</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-3">
                    <div class="text-muted small mb-1">Shipment Horizon</div>
                    <div class="small fw-semibold text-dark"><?= h(date('F Y', strtotime($req['created_at']))) ?></div>
                    <div class="small text-muted"><?= h($vessel) ?> &middot; <?= h($req['cargo_type']) ?></div>
                </div>
            </div>

            <!-- Multi-Month Seasonal Trajectory -->
            <?php if (!empty($projections)): ?>
            <div class="border rounded p-3 bg-light-subtle mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <span class="fw-semibold small text-uppercase text-muted"><i class="bi bi-calendar3 me-1"></i>Forward Seasonal Rate Trajectory (3-Month Horizon)</span>
                    <span class="badge bg-secondary-subtle text-secondary small">Holding Trailing Baseline</span>
                </div>
                <div class="row g-2 text-center">
                    <?php foreach ($projections as $p): ?>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-white">
                                <div class="small text-muted fw-semibold"><?= h($p['month_name']) ?> (<?= h($p['period_label']) ?>)</div>
                                <div class="fw-bold fs-6 text-primary mt-1"><?= h(inr((float)$p['predicted_rate_inr_mt'])) ?>/MT</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Market Outlook & Suggested Action -->
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="p-3 border rounded bg-white h-100">
                        <div class="fw-semibold small text-dark mb-1"><i class="bi bi-compass me-1 text-primary"></i>Market Outlook</div>
                        <p class="small text-muted mb-0"><?= h($outlookText) ?></p>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="p-3 border rounded bg-white h-100">
                        <div class="fw-semibold small text-dark mb-1"><i class="bi bi-lightbulb me-1 text-warning"></i>Suggested Action</div>
                        <p class="small text-muted mb-0"><?= h($suggestedAction) ?></p>
                    </div>
                </div>
            </div>

            <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Indicative commercial rate estimate. Final fixtures subject to broker negotiations and vessel laycan confirmation.</small>
                <a href="charter_request.php?analysis_id=<?= (int)$req['id'] ?>" class="btn btn-sm btn-fp"><i class="bi bi-send me-1"></i>Request Charter for this Route &rarr;</a>
            </div>

        <?php else: ?>
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-exclamation-triangle-fill text-warning fs-4"></i>
                <div>
                    <strong>Freight estimate unavailable:</strong> <?= h($mlResult['error'] ?? 'Service temporarily unreachable') ?><br>
                    <small class="text-muted">The reference rate above remains active as fallback.</small>
                </div>
            </div>
            <?php if ($refRate > 0): ?>
            <div class="mt-2">
                <div class="text-muted small">Using rule-based reference rate as fallback:</div>
                <div class="fw-bold fs-5"><?= h(inr($refRate)) ?>/MT <small class="text-muted">(rule-based benchmark)</small></div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<!-- ── Chartering Option Comparison (Spot vs. Contract Estimate) ───────────── -->
<?php if ($vessel && $vessel !== 'None'): ?>
<?php
$spotRate = $mlRate ?: $refRate;
$spotCost = round($spotRate * (float) $req['cargo_quantity'], 2);
$contractRate = ($guidance && $guidance['average']) ? (float)$guidance['average'] : $refRate;
$contractCost = round($contractRate * (float) $req['cargo_quantity'], 2);
$costDiff = $spotCost - $contractCost;
$rateDiffContract = $spotRate - $contractRate;
?>
<div class="fp-card mb-3">
    <div class="fp-card-header">
        <span><i class="bi bi-arrow-left-right me-1"></i>Freight Option Comparison (Spot vs. Multi-Voyage Contract)</span>
        <span class="badge bg-light text-dark border">Decision Guidance</span>
    </div>
    <div class="fp-card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-2">
                <thead class="table-light">
                    <tr>
                        <th>Option</th>
                        <th>Basis &amp; Horizon</th>
                        <th class="text-end">Rate (₹/MT)</th>
                        <th class="text-end">Estimated Freight Cost</th>
                        <th>Commercial Tradeoff</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="<?= $req['contract_duration'] === 'Spot' ? 'table-primary-subtle fw-semibold' : '' ?>">
                        <td><i class="bi bi-lightning-charge me-1 text-primary"></i><strong>Spot Charter</strong></td>
                        <td class="small">Single prompt voyage &middot; Current forecast</td>
                        <td class="text-end fw-bold"><?= h(inr($spotRate)) ?></td>
                        <td class="text-end fw-bold"><?= h(inr($spotCost)) ?><br><small class="text-muted fw-normal"><?= h(inr_crore($spotCost)) ?></small></td>
                        <td class="small text-muted">Immediate vessel fixation; exposed to prompt bunker and spot volatility.</td>
                    </tr>
                    <tr class="<?= $req['contract_duration'] !== 'Spot' ? 'table-primary-subtle fw-semibold' : '' ?>">
                        <td><i class="bi bi-calendar-check me-1 text-success"></i><strong>Period Contract (COA)</strong></td>
                        <td class="small">Multi-voyage commitment &middot; Trailing benchmark</td>
                        <td class="text-end fw-bold"><?= h(inr($contractRate)) ?></td>
                        <td class="text-end fw-bold"><?= h(inr($contractCost)) ?><br><small class="text-muted fw-normal"><?= h(inr_crore($contractCost)) ?></small></td>
                        <td class="small text-muted">Rate stability across sequential voyages; volume commitment required.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-2">
            <div class="small">
                <strong>Variance:</strong>
                <?php if (abs($rateDiffContract) < 1): ?>
                    <span class="text-muted">Spot forecast is on par with recent multi-month period average.</span>
                <?php elseif ($rateDiffContract < 0): ?>
                    <span class="text-success fw-semibold">Spot rate is ₹<?= number_format(abs($rateDiffContract), 2) ?>/MT below period average (Est. difference: <?= h(inr_crore(abs($costDiff))) ?>).</span>
                <?php else: ?>
                    <span class="text-danger fw-semibold">Spot rate is ₹<?= number_format($rateDiffContract, 2) ?>/MT above period average (Est. premium: <?= h(inr_crore($costDiff)) ?>).</span>
                <?php endif; ?>
            </div>
            <div class="small text-muted fst-italic">Illustrative decision-support comparison based on historical route averages; not a broker fixture quote.</div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-shield-check"></i>Risk assessment</span><?= risk_badge($req['risk_level']) ?></div>
            <div class="fp-card-body">
                <ul class="fp-list">
                    <?php foreach ($riskReasons as $r): ?><li><?= h($r) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="fp-card h-100">
            <div class="fp-card-header"><span><i class="bi bi-journal-text"></i>Operational notes</span></div>
            <div class="fp-card-body">
                <?php if (!$notes): ?><div class="text-muted">No notes.</div><?php endif; ?>
                <ul class="fp-list">
                    <?php foreach ($notes as $n): ?><li><?= h($n) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Vessel comparison -->
<div class="fp-card mb-3">
    <div class="fp-card-header"><span><i class="bi bi-table"></i>Vessel compatibility comparison</span></div>
    <div class="table-responsive">
        <table class="table fp-table">
            <thead><tr><th>Vessel type</th><th class="text-end">Capacity</th><th class="text-end">Draft<?= tip('draft') ?></th><th class="text-end">LOA<?= tip('loa') ?></th><th class="text-end">Beam<?= tip('beam') ?></th><th>Port fit</th><th>Cargo fit</th><th class="text-end">Ref. rate</th><th>Result</th></tr></thead>
            <tbody>
            <?php foreach ($evaluations as $e): ?>
                <?php $rate = $analysis['latest_rates'][$e['vessel_type']] ?? null; ?>
                <tr class="fp-compare-row<?= $e['vessel_type'] === $vessel ? ' is-recommended' : '' ?>">
                    <td class="fw-semibold"><?= h($e['vessel_type']) ?><?= $e['vessel_type'] === $vessel ? ' <i class="bi bi-star-fill text-warning" title="Recommended"></i>' : '' ?></td>
                    <td class="text-end"><?= h(format_mt((float) $e['capacity'])) ?></td>
                    <td class="text-end"><?= h(number_format($e['draft'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format($e['loa'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format($e['beam'], 1)) ?> m</td>
                    <td><?= compat_badge($e['port_fit']) ?></td>
                    <td><?= compat_badge($e['cargo_fit']) ?></td>
                    <td class="text-end"><?= $rate !== null ? h(inr($rate)) : 'N/A' ?></td>
                    <td><?= compat_badge($e['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Why each vessel passed / failed -->
<div class="fp-card mb-3">
    <div class="fp-card-header"><span><i class="bi bi-list-check"></i>Compatibility checks by vessel</span></div>
    <div class="fp-card-body">
        <div class="accordion" id="checkAcc">
            <?php foreach ($evaluations as $i => $e): ?>
                <div class="accordion-item">
                    <h3 class="accordion-header">
                        <button class="accordion-button<?= $e['vessel_type'] === $vessel ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#chk<?= $i ?>">
                            <?= h($e['vessel_type']) ?>&nbsp;<?= compat_badge($e['status']) ?>
                        </button>
                    </h3>
                    <div id="chk<?= $i ?>" class="accordion-collapse collapse<?= $e['vessel_type'] === $vessel ? ' show' : '' ?>" data-bs-parent="#checkAcc">
                        <div class="accordion-body">
                            <?php foreach ($e['checks'] as $c): ?>
                                <div class="fp-check <?= h($c['state']) ?>">
                                    <i class="bi <?= $c['state'] === 'pass' ? 'bi-check-circle-fill' : ($c['state'] === 'warn' ? 'bi-exclamation-circle-fill' : 'bi-x-circle-fill') ?>"></i>
                                    <span><?= h($c['text']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php if ($history): ?>
<div class="fp-card mb-3">
    <div class="fp-card-header"><span><i class="bi bi-graph-up"></i><?= h($vessel) ?> reference rate history on this route</span></div>
    <div class="fp-card-body"><div class="fp-chart-box"><canvas id="rateHistory"></canvas></div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var labels = <?= json_encode(array_map(fn($r) => date('M Y', strtotime($r['rate_date'])), $history)) ?>;
    var values = <?= json_encode(array_map(fn($r) => (float) $r['freight_rate'], $history)) ?>;
    new Chart(document.getElementById('rateHistory'), {
        type: 'line',
        data: { labels: labels, datasets: [{ label: 'INR per MT', data: values, borderColor: '#0e7c86', backgroundColor: 'rgba(14,124,134,.12)', fill: true, tension: .3, pointRadius: 3 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { y: { ticks: { callback: function (v) { return '₹' + v.toLocaleString('en-IN'); } } } } }
    });
});
</script>
<?php endif; ?>

<div class="fp-note">
    Rule-based decision support using sample reference data. Port limits, vessel specifications, freight rates and congestion
    values are illustrative. Verify with brokers, port authorities and live market sources before any commercial decision.
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
