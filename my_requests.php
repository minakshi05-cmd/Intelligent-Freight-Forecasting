<?php
/**
 * FreightPro — My Requests (Charter Request Tracking)
 * Displays submitted commercial charter requests and detailed tracking view.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/data.php';
require_login();

$pdo = db();
$user = current_user();

// Detail view mode if 'id' is requested
$detailId = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$detail = null;
if ($detailId) {
    $detail = fetch_charter_request($pdo, (int) $detailId);
    if (!$detail) {
        set_flash('danger', 'The requested charter inquiry was not found or access was restricted.');
        redirect('my_requests.php');
    }
}

$requests = list_charter_requests($pdo);

$pageTitle  = $detail ? 'Charter Request ' . charter_code((int)$detail['id']) : __('hdr_my_requests', 'My Requests');
$activePage = 'requests';
require __DIR__ . '/includes/header.php';
?>

<?php if ($detail): ?>
    <!-- ── Detailed Request View ────────────────────────────────────────────── -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h5 mb-0">
                <?= h($detail['origin_name']) ?> <i class="bi bi-arrow-right fp-route-arrow"></i> <?= h($detail['destination_name']) ?>
            </h2>
            <small class="text-muted"><?= h(charter_code((int)$detail['id'])) ?> &middot; Submitted <?= h(format_date($detail['created_at'], true)) ?></small>
        </div>
        <div class="d-flex gap-2">
            <a href="my_requests.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>All Requests</a>
            <a href="charter_request.php" class="btn btn-fp btn-sm"><i class="bi bi-plus-circle me-1"></i>New Request</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="fp-card mb-3">
                <div class="fp-card-header">
                    <span><i class="bi bi-send-check"></i>Charter Inquiry Specification</span>
                    <?= charter_status_badge($detail['status']) ?>
                </div>
                <div class="fp-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="text-muted small">Origin (Loading) Port</div>
                            <div class="fw-semibold fs-6"><?= h($detail['origin_name']) ?>, <?= h($detail['origin_country']) ?></div>
                            <div class="small text-muted">Max draft: <?= h($detail['origin_max_draft']) ?>m &middot; Max LOA: <?= h($detail['origin_max_loa']) ?>m</div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-muted small">Destination (Discharge) Port</div>
                            <div class="fw-semibold fs-6"><?= h($detail['destination_name']) ?>, <?= h($detail['destination_country']) ?></div>
                            <div class="small text-muted">Max draft: <?= h($detail['dest_max_draft']) ?>m &middot; Max LOA: <?= h($detail['dest_max_loa']) ?>m</div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Cargo &amp; Parcel Size</div>
                            <div class="fw-semibold"><?= h($detail['cargo_type']) ?></div>
                            <div><?= h(format_mt((float)$detail['cargo_quantity'])) ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Preferred Vessel Class</div>
                            <div class="fw-semibold"><?= h($detail['preferred_vessel']) ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Laycan / Departure Period</div>
                            <div class="fw-semibold"><?= h($detail['departure_period']) ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Contract Structure</div>
                            <div class="fw-semibold"><?= h($detail['contract_type']) ?></div>
                            <div class="small text-muted"><?= (int)$detail['voyages_count'] ?> voyage<?= (int)$detail['voyages_count'] > 1 ? 's' : '' ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Indicative Target Rate</div>
                            <div class="fw-semibold"><?= $detail['target_rate'] !== null ? h(inr((float)$detail['target_rate'])) . '/MT' : 'Not specified' ?></div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-muted small">Submitted By</div>
                            <div class="fw-semibold"><?= h($detail['user_name']) ?></div>
                            <div class="small text-muted"><?= h($detail['user_email']) ?></div>
                        </div>
                        <?php if (!empty($detail['remarks'])): ?>
                        <div class="col-12">
                            <div class="text-muted small mb-1">Operational Remarks / Special Terms</div>
                            <div class="p-2 border rounded bg-light small"><?= nl2br(h($detail['remarks'])) ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="fp-card mb-3">
                <div class="fp-card-header"><span><i class="bi bi-clock-history"></i>Inquiry Status Timeline</span></div>
                <div class="fp-card-body small">
                    <div class="d-flex align-items-start mb-3">
                        <div class="badge rounded-pill bg-success me-2 mt-1"><i class="bi bi-check"></i></div>
                        <div>
                            <div class="fw-semibold">1. Request Received</div>
                            <div class="text-muted"><?= h(format_date($detail['created_at'], true)) ?></div>
                            <div class="text-muted">Registered in database under <?= h(charter_code((int)$detail['id'])) ?>.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-start mb-3">
                        <div class="badge rounded-pill bg-warning text-dark me-2 mt-1"><i class="bi bi-arrow-repeat"></i></div>
                        <div>
                            <div class="fw-semibold">2. Operations &amp; Commercial Review</div>
                            <div class="text-muted">Status: <strong><?= h($detail['status']) ?></strong></div>
                            <div class="text-muted">Chartering desk evaluating port draft clearance and owner position lists.</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-start opacity-50">
                        <div class="badge rounded-pill bg-secondary me-2 mt-1"><i class="bi bi-dash"></i></div>
                        <div>
                            <div class="fw-semibold">3. Vessel Fixture Quotation</div>
                            <div class="text-muted">Pending desk confirmation.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="fp-note">
                <i class="bi bi-info-circle me-1"></i>Charter inquiries are tracked in accordance with standard maritime procurement governance. No binding obligations exist until formal Charter Party recap.
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- ── Full Requests Listing ────────────────────────────────────────────── -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h5 mb-0"><?= h(__('hdr_my_requests', 'My Requests')) ?></h2>
            <small class="text-muted">Submitted charter inquiries and current operational review statuses.</small>
        </div>
        <a href="charter_request.php" class="btn btn-fp btn-sm"><i class="bi bi-plus-circle me-1"></i>Submit Charter Request</a>
    </div>

    <div class="fp-card">
        <div class="table-responsive">
            <table class="table fp-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Route</th>
                        <th>Cargo</th>
                        <th class="text-end">Quantity</th>
                        <th>Vessel</th>
                        <th>Contract &amp; Window</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="9">
                            <div class="fp-empty py-4 text-center">
                                <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>
                                <div class="fw-semibold text-muted">No charter inquiries submitted yet.</div>
                                <div class="small text-muted mb-3">Submit your first charter request from an analysis result or using the form.</div>
                                <a href="charter_request.php" class="btn btn-fp btn-sm"><i class="bi bi-send me-1"></i>Submit Charter Request</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>
                                <a href="my_requests.php?id=<?= (int)$r['id'] ?>" class="fw-bold text-decoration-none">
                                    <?= h(charter_code((int)$r['id'])) ?>
                                </a>
                            </td>
                            <td>
                                <?= h($r['origin_name']) ?> <i class="bi bi-arrow-right fp-route-arrow"></i> <?= h($r['destination_name']) ?>
                            </td>
                            <td><?= h($r['cargo_type']) ?></td>
                            <td class="text-end"><?= h(format_mt((float)$r['cargo_quantity'])) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= h($r['preferred_vessel']) ?></span></td>
                            <td>
                                <div class="small fw-semibold"><?= h($r['contract_type']) ?> (<?= (int)$r['voyages_count'] ?> vyg)</div>
                                <div class="small text-muted"><?= h($r['departure_period']) ?></div>
                            </td>
                            <td><?= charter_status_badge($r['status']) ?></td>
                            <td class="small text-muted"><?= h(format_date($r['created_at'])) ?></td>
                            <td class="text-end">
                                <a href="my_requests.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-eye me-1"></i>Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
