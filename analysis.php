<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/ml_api.php';
require_login();

$pdo = db();
$errors = [];
$defaultCargo    = $_SESSION['default_cargo'] ?? ($_COOKIE['fp_default_cargo'] ?? 'Coal');
$defaultContract = $_SESSION['default_contract'] ?? ($_COOKIE['fp_default_contract'] ?? 'Spot');

$form = ['origin_port_id' => '', 'destination_port_id' => '', 'cargo_type' => $defaultCargo,
         'cargo_quantity' => '', 'contract_duration' => $defaultContract, 'preferred_vessel' => 'Any'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, array_intersect_key($_POST, $form));
    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please submit the form again.';
    } else {
        [$clean, $errors] = validate_analysis_input($_POST, $pdo);
        if (!$errors) {
            $analysis = build_analysis($pdo, $clean);
            if ($analysis['error']) {
                $errors[] = $analysis['error'];
            } else {
                try {
                    $id = save_analysis($pdo, (int) current_user()['id'], $analysis);
                    redirect('result.php?id=' . $id);
                } catch (Throwable $e) {
                    error_log('FreightPro save failed: ' . $e->getMessage());
                    $errors[] = 'The analysis could not be saved. Please try again.';
                }
            }
        }
    }
}

$origins = fetch_ports($pdo, 'Origin');
$destinations = fetch_ports($pdo, 'Destination');

$pageTitle  = __('nav_analysis', 'New Analysis');
$activePage = 'analysis';
require __DIR__ . '/includes/header.php';

/** Render the <option> list for a port select. */
function port_options(array $ports, $selected): void
{
    foreach ($ports as $p) {
        printf(
            '<option value="%d" data-loa="%s" data-beam="%s" data-draft="%s" data-handling="%s" data-congestion="%s"%s>%s (%s)</option>',
            (int) $p['id'], h($p['max_loa']), h($p['max_beam']), h($p['max_draft']), h($p['handling_rate']),
            h($p['congestion_level'] ?? 'N/A'), (string) $selected === (string) $p['id'] ? ' selected' : '',
            h($p['port_name']), h($p['country'])
        );
    }
}
?>
<div class="row g-3">
    <div class="col-xl-8">
        <div class="fp-card">
            <div class="fp-card-header"><span><i class="bi bi-clipboard-data"></i><?= h(__('hdr_new_analysis', 'Procurement request')) ?></span></div>
            <div class="fp-card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="analysis.php" id="analysisForm" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="origin_port_id"><?= h(__('lbl_origin', 'Origin (loading) port')) ?></label>
                            <select class="form-select" id="origin_port_id" name="origin_port_id" required>
                                <option value="">Select origin port...</option>
                                <?php port_options($origins, $form['origin_port_id']); ?>
                            </select>
                            <div class="invalid-feedback">Please select an origin port.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="destination_port_id"><?= h(__('lbl_destination', 'Destination (discharge) port')) ?></label>
                            <select class="form-select" id="destination_port_id" name="destination_port_id" required>
                                <option value="">Select destination port...</option>
                                <?php port_options($destinations, $form['destination_port_id']); ?>
                            </select>
                            <div class="invalid-feedback">Please select a destination port.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cargo_type"><?= h(__('lbl_cargo_type', 'Cargo type')) ?></label>
                            <select class="form-select" id="cargo_type" name="cargo_type" required>
                                <?php foreach (CARGO_TYPES as $c): ?>
                                    <option<?= $form['cargo_type'] === $c ? ' selected' : '' ?>><?= h($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="cargo_quantity"><?= h(__('lbl_cargo_qty', 'Cargo quantity (MT)')) ?></label>
                            <input type="number" class="form-control" id="cargo_quantity" name="cargo_quantity" min="1" max="1000000" step="any"
                                   value="<?= h($form['cargo_quantity']) ?>" placeholder="e.g. 70000" required>
                            <div class="invalid-feedback">Enter a quantity between 1 and 1,000,000 MT.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="contract_duration"><?= h(__('lbl_contract', 'Contract duration')) ?></label>
                            <select class="form-select" id="contract_duration" name="contract_duration" required>
                                <?php foreach (CONTRACT_TYPES as $c): ?>
                                    <option<?= $form['contract_duration'] === $c ? ' selected' : '' ?>><?= h($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="preferred_vessel"><?= h(__('lbl_vessel_pref', 'Preferred vessel type')) ?></label>
                            <select class="form-select" id="preferred_vessel" name="preferred_vessel">
                                <option value="Any">Any (let FreightPro decide)</option>
                                <?php foreach (VESSEL_TYPES as $v): ?>
                                    <option<?= $form['preferred_vessel'] === $v ? ' selected' : '' ?>><?= h($v) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-fp"><i class="bi bi-search me-1"></i> <?= h(__('btn_analyse', 'Analyse')) ?></button>
                        <button type="reset" class="btn btn-outline-secondary"><?= h(__('btn_reset', 'Reset')) ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="fp-card mb-3">
            <div class="fp-card-header"><span><i class="bi bi-geo-alt"></i>Selected ports</span></div>
            <div class="fp-card-body small" id="portInfo">
                <div class="text-muted">Select ports to see their limits.</div>
            </div>
        </div>
        <div class="fp-note">
            <strong>How it works.</strong> FreightPro checks every vessel type against the port limits and cargo size,
            then recommends the lowest reference-rate option using fixed business rules.
            All ports, rates and congestion values are sample data.
        </div>
    </div>
</div>

<script>
// Show the physical limits of the selected ports (read from the option data-attributes).
(function () {
    var box = document.getElementById('portInfo');
    var selects = [['origin_port_id', 'Origin'], ['destination_port_id', 'Destination']];
    function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }
    function update() {
        var html = '';
        selects.forEach(function (s) {
            var opt = document.getElementById(s[0]).selectedOptions[0];
            if (!opt || !opt.value) { return; }
            html += '<div class="mb-3"><div class="fw-semibold">' + s[1] + ': ' + esc(opt.textContent) + '</div>' +
                '<div>Max draft: <b>' + esc(opt.dataset.draft) + ' m</b> &middot; Max LOA: <b>' + esc(opt.dataset.loa) + ' m</b> &middot; Max beam: <b>' + esc(opt.dataset.beam) + ' m</b></div>' +
                '<div>Handling: <b>' + Number(opt.dataset.handling).toLocaleString('en-IN') + ' MT/day</b> &middot; Congestion (sample): <b>' + esc(opt.dataset.congestion) + '</b></div></div>';
        });
        box.innerHTML = html || '<div class="text-muted">Select ports to see their limits.</div>';
    }
    selects.forEach(function (s) { document.getElementById(s[0]).addEventListener('change', update); });
    update();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
