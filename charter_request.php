<?php
/**
 * FreightPro — Charter Request Submission Form
 * Allows users to submit a commercial charter request based on an analysis or standalone.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$pdo = db();
$user = current_user();
$errors = [];

// Check if pre-populating from an existing analysis
$analysisId = filter_var($_GET['analysis_id'] ?? '', FILTER_VALIDATE_INT);
$analysis = $analysisId ? fetch_request($pdo, (int) $analysisId) : null;

$defaultCargo    = $_SESSION['default_cargo'] ?? ($_COOKIE['fp_default_cargo'] ?? 'Coal');
$defaultContract = $_SESSION['default_contract'] ?? ($_COOKIE['fp_default_contract'] ?? 'Spot');

$form = [
    'origin_port_id'      => $analysis ? (string)$analysis['origin_port_id'] : '',
    'destination_port_id' => $analysis ? (string)$analysis['destination_port_id'] : '',
    'cargo_type'          => $analysis ? $analysis['cargo_type'] : $defaultCargo,
    'cargo_quantity'      => $analysis ? (string)$analysis['cargo_quantity'] : '',
    'preferred_vessel'    => $analysis ? ($analysis['recommended_vessel'] ?: $analysis['preferred_vessel']) : 'Any',
    'departure_period'    => date('F Y'),
    'contract_type'       => $analysis ? $analysis['contract_duration'] : $defaultContract,
    'voyages_count'       => '1',
    'target_rate'         => $analysis ? (string)$analysis['estimated_rate'] : '',
    'remarks'             => '',
    'analysis_id'         => $analysis ? (string)$analysis['id'] : '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, array_intersect_key($_POST, $form));

    if (!csrf_valid()) {
        $errors[] = 'Your session expired. Please submit the form again.';
    } else {
        $originId  = filter_var($_POST['origin_port_id'] ?? '', FILTER_VALIDATE_INT);
        $destId    = filter_var($_POST['destination_port_id'] ?? '', FILTER_VALIDATE_INT);
        $cargo     = trim((string) ($_POST['cargo_type'] ?? ''));
        $rawQty    = trim((string) ($_POST['cargo_quantity'] ?? ''));
        $vessel    = trim((string) ($_POST['preferred_vessel'] ?? 'Any'));
        $period    = trim((string) ($_POST['departure_period'] ?? ''));
        $contract  = trim((string) ($_POST['contract_type'] ?? 'Spot'));
        $voyages   = filter_var($_POST['voyages_count'] ?? '1', FILTER_VALIDATE_INT);
        $rate      = trim((string) ($_POST['target_rate'] ?? ''));
        $remarks   = trim((string) ($_POST['remarks'] ?? ''));
        $linkedId  = filter_var($_POST['analysis_id'] ?? '', FILTER_VALIDATE_INT);

        if (!$originId || !$destId) {
            $errors[] = 'Please select both loading (origin) and discharge (destination) ports.';
        } else {
            $origin = fetch_port($pdo, (int) $originId);
            $dest   = fetch_port($pdo, (int) $destId);
            if (!$origin || !$dest || $origin['port_role'] !== 'Origin' || $dest['port_role'] !== 'Destination') {
                $errors[] = 'Invalid port selection: please choose an Origin port and a Destination port.';
            }
        }

        if (!in_array($cargo, CARGO_TYPES, true)) {
            $errors[] = 'Please choose a valid cargo type.';
        }

        if ($rawQty === '' || !is_numeric($rawQty) || (float) $rawQty <= 0) {
            $errors[] = 'Please enter a valid cargo quantity (in MT).';
        } elseif ((float) $rawQty > 1000000) {
            $errors[] = 'Cargo quantity cannot exceed 1,000,000 MT.';
        }

        if ($vessel !== 'Any' && !in_array($vessel, VESSEL_TYPES, true)) {
            $errors[] = 'Please choose a valid vessel type.';
        }

        if ($period === '') {
            $errors[] = 'Please specify the desired departure month or laycan window.';
        }

        if (!in_array($contract, CONTRACT_TYPES, true)) {
            $errors[] = 'Please select a valid contract type.';
        }

        if ($voyages === false || $voyages < 1 || $voyages > 50) {
            $errors[] = 'Number of voyages must be between 1 and 50.';
        }

        if ($rate !== '' && (!is_numeric($rate) || (float) $rate < 0)) {
            $errors[] = 'Target freight rate must be a valid positive number.';
        }

        if (!$errors) {
            try {
                $data = [
                    'origin_port_id'      => (int) $originId,
                    'destination_port_id' => (int) $destId,
                    'cargo_type'          => $cargo,
                    'cargo_quantity'      => (float) $rawQty,
                    'preferred_vessel'    => $vessel,
                    'departure_period'    => $period,
                    'contract_type'       => $contract,
                    'voyages_count'       => (int) $voyages,
                    'target_rate'         => $rate !== '' ? (float) $rate : null,
                    'remarks'             => $remarks,
                    'analysis_id'         => $linkedId ?: null,
                ];
                $charterId = save_charter_request($pdo, (int) $user['id'], $data);
                $code = charter_code($charterId);
                set_flash('success', "Charter request {$code} submitted successfully! Your request is currently Pending Review by the chartering desk.");
                redirect('my_requests.php?id=' . $charterId);
            } catch (Throwable $e) {
                error_log('FreightPro charter save failed: ' . $e->getMessage());
                $errors[] = 'The charter request could not be saved. Please try again.';
            }
        }
    }
}

$origins      = fetch_ports($pdo, 'Origin');
$destinations = fetch_ports($pdo, 'Destination');

$pageTitle  = __('hdr_charter_form', 'Submit Charter Request');
$activePage = 'requests';
require __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h2 class="h5 mb-0"><?= h(__('hdr_charter_form', 'Submit Charter Request')) ?></h2>
        <small class="text-muted">Formal commercial chartering inquiry for vessel placement and rate fixture.</small>
    </div>
    <a href="my_requests.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clock-history me-1"></i><?= h(__('nav_requests', 'My Requests')) ?></a>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="fp-card">
            <div class="fp-card-header">
                <span><i class="bi bi-send-check"></i>Charter Inbound Request Form</span>
                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Initial Status: Pending Review</span>
            </div>
            <div class="fp-card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="charter_request.php" novalidate>
                    <?= csrf_field() ?>
                    <?php if (!empty($form['analysis_id'])): ?>
                        <input type="hidden" name="analysis_id" value="<?= h($form['analysis_id']) ?>">
                        <div class="alert alert-info py-2 small mb-3">
                            <i class="bi bi-info-circle me-1"></i>Pre-filled from Analysis <strong><?= h(request_code((int)$form['analysis_id'])) ?></strong>. You may edit any parameter before submitting.
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="origin_port_id"><?= h(__('lbl_origin', 'Origin (loading) port')) ?></label>
                            <select class="form-select" id="origin_port_id" name="origin_port_id" required>
                                <option value="">Select loading port...</option>
                                <?php foreach ($origins as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>"<?= (string)$form['origin_port_id'] === (string)$p['id'] ? ' selected' : '' ?>>
                                        <?= h($p['port_name']) ?> (<?= h($p['country']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="destination_port_id"><?= h(__('lbl_destination', 'Destination (discharge) port')) ?></label>
                            <select class="form-select" id="destination_port_id" name="destination_port_id" required>
                                <option value="">Select discharge port...</option>
                                <?php foreach ($destinations as $p): ?>
                                    <option value="<?= (int)$p['id'] ?>"<?= (string)$form['destination_port_id'] === (string)$p['id'] ? ' selected' : '' ?>>
                                        <?= h($p['port_name']) ?> (<?= h($p['country']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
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
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="preferred_vessel"><?= h(__('lbl_vessel_pref', 'Preferred vessel type')) ?></label>
                            <select class="form-select" id="preferred_vessel" name="preferred_vessel">
                                <option value="Any">Any (Let Chartering Desk decide)</option>
                                <?php foreach (VESSEL_TYPES as $v): ?>
                                    <option<?= $form['preferred_vessel'] === $v ? ' selected' : '' ?>><?= h($v) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="departure_period"><?= h(__('lbl_shipment_window', 'Desired Departure Month / Laycan Window')) ?></label>
                            <input type="text" class="form-control" id="departure_period" name="departure_period"
                                   value="<?= h($form['departure_period']) ?>" placeholder="e.g. October 2026 or 15–25 Nov" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="contract_type"><?= h(__('lbl_contract', 'Contract preference')) ?></label>
                            <select class="form-select" id="contract_type" name="contract_type" required>
                                <?php foreach (CONTRACT_TYPES as $c): ?>
                                    <option<?= $form['contract_type'] === $c ? ' selected' : '' ?>><?= h($c) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="voyages_count">Number of Voyages</label>
                            <input type="number" class="form-control" id="voyages_count" name="voyages_count" min="1" max="50"
                                   value="<?= h($form['voyages_count']) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="target_rate">Indicative Target Rate (₹/MT, Optional)</label>
                            <input type="number" step="0.01" class="form-control" id="target_rate" name="target_rate"
                                   value="<?= h($form['target_rate']) ?>" placeholder="e.g. 1773.50">
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="remarks"><?= h(__('lbl_remarks', 'Operational remarks / Specific berth or laycan requirements')) ?></label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="3" placeholder="Provide any additional chartering specifications, discharge gear requirements, or payment terms..."><?= h($form['remarks']) ?></textarea>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-fp"><i class="bi bi-send me-1"></i><?= h(__('btn_request_charter', 'Submit Charter Request')) ?></button>
                        <a href="<?= !empty($form['analysis_id']) ? 'result.php?id=' . (int)$form['analysis_id'] : 'analysis.php' ?>" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="fp-card mb-3">
            <div class="fp-card-header"><span><i class="bi bi-info-circle"></i>Charter Request Workflow</span></div>
            <div class="fp-card-body small">
                <ol class="ps-3 mb-0">
                    <li class="mb-2"><strong>Submission:</strong> Inquiry is registered with status <span class="badge bg-warning text-dark">Pending Review</span>.</li>
                    <li class="mb-2"><strong>Desk Evaluation:</strong> Operations validates physical port clearance (draft/LOA) and position lists.</li>
                    <li class="mb-2"><strong>Fixture Quotation:</strong> Commercial desk issues indicative charter party terms.</li>
                    <li><strong>Tracking:</strong> Real-time progress is visible anytime in <em>My Requests</em>.</li>
                </ol>
            </div>
        </div>
        <div class="fp-note">
            <i class="bi bi-shield-check me-1"></i><strong>Safe Commercial Workflow.</strong> This registers an internal procurement charter inquiry. No binding commitments or financial liabilities are incurred until formal Charter Party fixture confirmation.
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
