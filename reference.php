<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$pdo = db();
$ports = fetch_ports($pdo);
$vessels = fetch_vessels($pdo);

$pageTitle  = 'Ports & Vessels';
$activePage = 'reference';
require __DIR__ . '/includes/header.php';
?>
<div class="fp-note mb-3">Reference data used by the rules engine. All limits and specifications are <strong>sample values</strong> for demonstration.</div>

<div class="fp-card mb-3">
    <div class="fp-card-header"><span><i class="bi bi-geo-alt"></i>Ports</span></div>
    <div class="table-responsive">
        <table class="table fp-table">
            <thead><tr><th>Port</th><th>Country</th><th>Role</th><th class="text-end">Max draft<?= tip('draft') ?></th><th class="text-end">Max LOA<?= tip('loa') ?></th><th class="text-end">Max beam<?= tip('beam') ?></th><th class="text-end">Handling (MT/day)</th><th>Congestion</th><th class="text-end">Wait (h)</th></tr></thead>
            <tbody>
            <?php foreach ($ports as $p): ?>
                <tr>
                    <td class="fw-semibold"><?= h($p['port_name']) ?></td>
                    <td><?= h($p['country']) ?></td>
                    <td><span class="badge fp-badge <?= $p['port_role'] === 'Origin' ? 'fp-badge-info' : 'fp-badge-secondary' ?>"><?= h($p['port_role']) ?></span></td>
                    <td class="text-end"><?= h(number_format((float) $p['max_draft'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format((float) $p['max_loa'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format((float) $p['max_beam'], 1)) ?> m</td>
                    <td class="text-end"><?= h(format_indian((float) $p['handling_rate'])) ?></td>
                    <td><?= congestion_badge($p['congestion_level']) ?></td>
                    <td class="text-end"><?= h((string) ($p['waiting_hours'] ?? '-')) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="fp-card">
    <div class="fp-card-header"><span><i class="bi bi-truck"></i>Vessel types</span></div>
    <div class="table-responsive">
        <table class="table fp-table">
            <thead><tr><th>Vessel type</th><th class="text-end">Cargo capacity</th><th class="text-end">Typical LOA<?= tip('loa') ?></th><th class="text-end">Typical beam<?= tip('beam') ?></th><th class="text-end">Typical draft<?= tip('draft') ?></th></tr></thead>
            <tbody>
            <?php foreach ($vessels as $v): ?>
                <tr>
                    <td class="fw-semibold"><?= h($v['vessel_type']) ?></td>
                    <td class="text-end"><?= h(format_mt((float) $v['cargo_capacity'])) ?></td>
                    <td class="text-end"><?= h(number_format((float) $v['loa'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format((float) $v['beam'], 1)) ?> m</td>
                    <td class="text-end"><?= h(number_format((float) $v['draft'], 1)) ?> m</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
