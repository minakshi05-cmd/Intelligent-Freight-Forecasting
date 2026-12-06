<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$filters = [
    'q'      => trim((string) ($_GET['q'] ?? '')),
    'cargo'  => (string) ($_GET['cargo'] ?? ''),
    'risk'   => (string) ($_GET['risk'] ?? ''),
    'vessel' => (string) ($_GET['vessel'] ?? ''),
];
$rows = list_requests(db(), $filters);
$hasFilter = (bool) array_filter($filters);

$pageTitle  = 'Request History';
$activePage = 'history';
require __DIR__ . '/includes/header.php';
?>
<div class="fp-card">
    <div class="fp-card-body border-bottom">
        <form method="get" action="history.php" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label" for="q">Search</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= h($filters['q']) ?>" placeholder="Port, cargo, vessel or FP-0001">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="cargo">Cargo</label>
                <select class="form-select" id="cargo" name="cargo" data-autosubmit>
                    <option value="">All</option>
                    <?php foreach (CARGO_TYPES as $c): ?><option<?= $filters['cargo'] === $c ? ' selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="vessel">Vessel</label>
                <select class="form-select" id="vessel" name="vessel" data-autosubmit>
                    <option value="">All</option>
                    <?php foreach (VESSEL_TYPES as $v): ?><option<?= $filters['vessel'] === $v ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="risk">Risk</label>
                <select class="form-select" id="risk" name="risk" data-autosubmit>
                    <option value="">All</option>
                    <?php foreach (['Low', 'Medium', 'High'] as $r): ?><option<?= $filters['risk'] === $r ? ' selected' : '' ?>><?= h($r) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-fp" type="submit"><i class="bi bi-search"></i></button>
                <?php if ($hasFilter): ?><a href="history.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table fp-table">
            <thead><tr><th>ID</th><th>Route</th><th>Cargo</th><th class="text-end">Quantity</th><th>Contract</th><th>Vessel</th><th class="text-end">Est. cost</th><th>Risk</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="10"><div class="fp-empty"><i class="bi bi-inbox"></i>
                    <?= $hasFilter ? 'No requests match your search.' : 'No requests yet.' ?>
                    <div class="mt-2"><a href="analysis.php" class="btn btn-fp btn-sm">Run an analysis</a></div></div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= h(request_code((int) $r['id'])) ?></td>
                    <td><?= h($r['origin_name']) ?> <i class="bi bi-arrow-right fp-route-arrow"></i> <?= h($r['destination_name']) ?></td>
                    <td><?= h($r['cargo_type']) ?></td>
                    <td class="text-end"><?= h(format_mt((float) $r['cargo_quantity'])) ?></td>
                    <td><?= h($r['contract_duration']) ?></td>
                    <td><?= h($r['recommended_vessel'] ?? 'None') ?></td>
                    <td class="text-end"><?= $r['estimated_cost'] !== null ? h(inr_crore((float) $r['estimated_cost'])) : 'N/A' ?></td>
                    <td><?= risk_badge($r['risk_level']) ?></td>
                    <td class="text-muted small text-nowrap"><?= h(format_date($r['created_at'])) ?></td>
                    <td><a class="btn btn-sm btn-outline-secondary" href="result.php?id=<?= (int) $r['id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="fp-card-body small text-muted border-top"><?= count($rows) ?> request<?= count($rows) === 1 ? '' : 's' ?></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
