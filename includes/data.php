<?php
/**
 * Data access + the analysis workflow.
 * Every query uses PDO prepared statements.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/engine.php';

// =====================================================================
// Basic lookups
// =====================================================================

/** Ports with their sample congestion data. $role = 'Origin' | 'Destination' | null */
function fetch_ports(PDO $pdo, ?string $role = null): array
{
    $sql = 'SELECT p.*, pc.congestion_level, pc.waiting_hours, pc.updated_at AS condition_updated
              FROM ports p LEFT JOIN port_conditions pc ON pc.port_id = p.id';
    $params = [];
    if ($role !== null) {
        $sql .= ' WHERE p.port_role = ?';
        $params[] = $role;
    }
    $sql .= ' ORDER BY p.port_role, p.country, p.port_name';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_port(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT p.*, pc.congestion_level, pc.waiting_hours, pc.updated_at AS condition_updated
           FROM ports p LEFT JOIN port_conditions pc ON pc.port_id = p.id WHERE p.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function fetch_vessels(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM vessels ORDER BY cargo_capacity')->fetchAll();
}

/** Stored reference rates for one route / vessel / cargo, NEWEST FIRST. */
function fetch_rate_history(PDO $pdo, int $originId, int $destId, string $vessel, string $cargo, int $limit = 12): array
{
    $stmt = $pdo->prepare(
        'SELECT rate_date, freight_rate FROM freight_rates
          WHERE origin_port_id = ? AND destination_port_id = ? AND vessel_type = ? AND cargo_type = ?
          ORDER BY rate_date DESC LIMIT ' . (int) $limit
    );
    $stmt->execute([$originId, $destId, $vessel, $cargo]);
    return $stmt->fetchAll();
}

/** null for admins (see everything); the user's id for everyone else. */
function scope_user_id(): ?int
{
    return is_admin() ? null : (int) (current_user()['id'] ?? 0);
}

// =====================================================================
// Input validation
// =====================================================================

/** Returns [cleanInput, errors]. Every message is safe to show to the user. */
function validate_analysis_input(array $post, PDO $pdo): array
{
    $errors = [];
    $originId = filter_var($post['origin_port_id'] ?? '', FILTER_VALIDATE_INT);
    $destId   = filter_var($post['destination_port_id'] ?? '', FILTER_VALIDATE_INT);
    $cargo    = (string) ($post['cargo_type'] ?? '');
    $contract = (string) ($post['contract_duration'] ?? '');
    $preferred = (string) ($post['preferred_vessel'] ?? 'Any');
    $rawQty   = trim((string) ($post['cargo_quantity'] ?? ''));

    if (!$originId || !$destId || $cargo === '' || $contract === '' || $rawQty === '') {
        $errors[] = 'Please fill in every field of the form.';
    }
    if ($rawQty !== '' && (!is_numeric($rawQty) || (float) $rawQty <= 0)) {
        $errors[] = 'Cargo quantity must be a positive number (in MT).';
    } elseif ($rawQty !== '' && (float) $rawQty > 1000000) {
        $errors[] = 'Cargo quantity cannot exceed 1,000,000 MT in this prototype.';
    }
    if ($cargo !== '' && !in_array($cargo, CARGO_TYPES, true)) {
        $errors[] = 'Please choose a valid cargo type.';
    }
    if ($contract !== '' && !in_array($contract, CONTRACT_TYPES, true)) {
        $errors[] = 'Please choose a valid contract duration.';
    }
    if ($preferred !== 'Any' && !in_array($preferred, VESSEL_TYPES, true)) {
        $errors[] = 'Please choose a valid preferred vessel.';
    }

    if (!$errors) {
        $origin = fetch_port($pdo, (int) $originId);
        $dest   = fetch_port($pdo, (int) $destId);
        if (!$origin || !$dest || $origin['port_role'] !== 'Origin' || $dest['port_role'] !== 'Destination') {
            $errors[] = 'Invalid port combination: choose a loading (origin) port and a discharge (destination) port.';
        }
    }

    $clean = [
        'origin_port_id'      => (int) $originId,
        'destination_port_id' => (int) $destId,
        'cargo_type'          => $cargo,
        'cargo_quantity'      => (float) $rawQty,
        'contract_duration'   => $contract,
        'preferred_vessel'    => $preferred,
    ];
    return [$clean, $errors];
}

// =====================================================================
// The analysis workflow (see includes/engine.php for the rules)
// =====================================================================

/**
 * Run the full freight analysis for a request. Nothing is saved here.
 * Returns an array with 'error' (string|null) plus all results.
 */
function build_analysis(PDO $pdo, array $in): array
{
    // 1. Ports
    $origin = fetch_port($pdo, (int) $in['origin_port_id']);
    $dest   = fetch_port($pdo, (int) $in['destination_port_id']);
    if (!$origin || !$dest || $origin['port_role'] !== 'Origin' || $dest['port_role'] !== 'Destination') {
        return ['error' => 'Invalid port combination: choose a loading (origin) port and a discharge (destination) port.'];
    }

    // 2. Vessel compatibility for every vessel type
    $evaluations = [];
    foreach (fetch_vessels($pdo) as $vessel) {
        $evaluations[] = evaluate_vessel($vessel, $origin, $dest, (float) $in['cargo_quantity']);
    }

    // 3. Reference rate history for every vessel type on this route and cargo
    $histories = [];
    $latestRates = [];
    foreach ($evaluations as $e) {
        $rows = fetch_rate_history($pdo, (int) $origin['id'], (int) $dest['id'], $e['vessel_type'], $in['cargo_type']);
        $histories[$e['vessel_type']] = $rows;
        $latestRates[$e['vessel_type']] = $rows ? (float) $rows[0]['freight_rate'] : null;
    }

    // 4. Recommendation
    $preferred = $in['preferred_vessel'] ?? 'Any';
    $reco = select_recommendation($evaluations, $latestRates, $preferred);
    $compatibleCount = count(array_filter($evaluations, fn($e) => $e['status'] !== 'Not Suitable'));

    $result = [
        'error' => null, 'input' => $in, 'origin' => $origin, 'destination' => $dest,
        'evaluations' => $evaluations, 'histories' => $histories, 'latest_rates' => $latestRates,
        'recommendation' => $reco, 'recommended' => $reco['evaluation'] ?? null,
        'compatible_count' => $compatibleCount, 'rate' => null, 'cost' => null,
        'guidance' => market_guidance([]), 'notes' => [],
    ];

    // 5. No compatible vessel: HIGH risk, explain why, nothing more to calculate.
    if (!$reco) {
        $result['risk'] = assess_risk(['has_vessel' => false]);
        foreach ($evaluations as $e) {
            if ($preferred !== 'Any' && $e['vessel_type'] !== $preferred) {
                continue;
            }
            $result['notes'][] = $e['vessel_type'] . ': ' . ($e['fail_reasons'][0] ?? 'not compatible');
        }
        $result['recommendation_text'] = 'No vessel type passed the configured business rules for this request.';
        return $result;
    }

    $vesselType = $reco['evaluation']['vessel_type'];
    $rateRows = $histories[$vesselType];
    if (!$rateRows) {
        return ['error' => 'No freight reference data is stored for this route, cargo and vessel type.'];
    }

    // 6. Rate, cost, guidance
    $history = array_map(fn($r) => (float) $r['freight_rate'], $rateRows);
    $result['rate'] = $history[0];
    $result['cost'] = round($history[0] * (float) $in['cargo_quantity'], 2);   // quantity x rate
    $result['guidance'] = market_guidance($history);

    // 7. Risk
    $rec = $reco['evaluation'];
    $result['risk'] = assess_risk([
        'has_vessel'             => true,
        'vessel_status'          => $rec['status'],
        'conditional_reason'     => implode('; ', array_map(fn($t) => lcfirst(preg_replace('/ \(.*/', '', $t)), $rec['warn_reasons'])),
        'compatible_count'       => $compatibleCount,
        'guidance_status'        => $result['guidance']['status'],
        'rate_spread_pct'        => rate_spread_percent($history),
        'destination_congestion' => $dest['congestion_level'] ?? 'Low',
        'destination_name'       => $dest['port_name'],
        'origin_congestion'      => $origin['congestion_level'] ?? 'Low',
        'origin_name'            => $origin['port_name'],
    ]);

    // 8. Operational notes (plain-language summary)
    $result['notes'] = build_operational_notes($rec, $origin, $dest);
    $result['recommendation_text'] = 'Recommended based on configured business rules: ' . lcfirst($reco['reason']) . '.';
    return $result;
}

/** Short operational notes for the recommended vessel. */
function build_operational_notes(array $rec, array $origin, array $dest): array
{
    $notes = [];
    $state = fn(string $label) => array_values(array_filter($rec['checks'], fn($c) => $c['label'] === $label))[0] ?? null;

    foreach (['Draft (destination)', 'Draft (origin)'] as $label) {
        $c = $state($label);
        if ($c && $c['state'] === 'warn') {
            $notes[] = $c['text'];
        }
    }
    $draftOk = $state('Draft (destination)')['state'] === 'pass' && $state('Draft (origin)')['state'] === 'pass';
    if ($draftOk) {
        array_unshift($notes, 'Draft compatible at origin and destination');
    }
    $notes[] = 'LOA and beam compatible at origin and destination';
    $notes[] = $state('Cargo capacity')['text'];
    $notes[] = 'Destination congestion: ' . ($dest['congestion_level'] ?? 'Unknown')
        . ' (' . (int) ($dest['waiting_hours'] ?? 0) . ' h sample waiting time)';
    $notes[] = 'Origin congestion: ' . ($origin['congestion_level'] ?? 'Unknown')
        . ' (' . (int) ($origin['waiting_hours'] ?? 0) . ' h sample waiting time)';
    return $notes;
}

/** Save the request and its recommendation in one transaction. Returns the request id. */
function save_analysis(PDO $pdo, int $userId, array $a): int
{
    $pdo->beginTransaction();
    try {
        $in = $a['input'];
        $stmt = $pdo->prepare(
            'INSERT INTO procurement_requests
                (user_id, origin_port_id, destination_port_id, cargo_type, cargo_quantity, contract_duration, preferred_vessel)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $in['origin_port_id'], $in['destination_port_id'], $in['cargo_type'],
            $in['cargo_quantity'], $in['contract_duration'], $in['preferred_vessel']]);
        $requestId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO recommendations
                (request_id, recommended_vessel, estimated_rate, estimated_cost, risk_level, market_guidance,
                 recommendation_text, risk_reasons, operational_notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $requestId,
            $a['recommended']['vessel_type'] ?? null,
            $a['rate'],
            $a['cost'],
            $a['risk']['level'],
            $a['guidance']['status'],
            $a['recommendation_text'],
            implode('|', $a['risk']['reasons']),
            implode('|', $a['notes']),
        ]);
        $pdo->commit();
        return $requestId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// =====================================================================
// Requests (history / details)
// =====================================================================

const REQUEST_SELECT = 'SELECT r.id, r.user_id, r.origin_port_id, r.destination_port_id, r.cargo_type,
        r.cargo_quantity, r.contract_duration, r.preferred_vessel, r.created_at,
        o.port_name AS origin_name, o.country AS origin_country,
        d.port_name AS destination_name, d.country AS destination_country,
        rc.recommended_vessel, rc.estimated_rate, rc.estimated_cost, rc.risk_level, rc.market_guidance,
        rc.recommendation_text, rc.risk_reasons, rc.operational_notes
    FROM procurement_requests r
    JOIN ports o ON o.id = r.origin_port_id
    JOIN ports d ON d.id = r.destination_port_id
    LEFT JOIN recommendations rc ON rc.request_id = r.id';

function fetch_request(PDO $pdo, int $id): ?array
{
    $uid = scope_user_id();
    $stmt = $pdo->prepare(REQUEST_SELECT . ' WHERE r.id = ? AND (? IS NULL OR r.user_id = ?)');
    $stmt->execute([$id, $uid, $uid]);
    return $stmt->fetch() ?: null;
}

/** History list with optional search + filters. */
function list_requests(PDO $pdo, array $f = [], ?int $limit = null): array
{
    $uid = scope_user_id();
    $where = ['(? IS NULL OR r.user_id = ?)'];
    $params = [$uid, $uid];

    if (!empty($f['q'])) {
        $where[] = '(o.port_name LIKE ? OR d.port_name LIKE ? OR r.cargo_type LIKE ? OR CAST(r.id AS CHAR) = ? OR rc.recommended_vessel LIKE ?)';
        $like = '%' . $f['q'] . '%';
        $code = ltrim(preg_replace('/^FP-/i', '', $f['q']), '0');
        array_push($params, $like, $like, $like, $code, $like);
    }
    if (!empty($f['cargo']) && in_array($f['cargo'], CARGO_TYPES, true)) {
        $where[] = 'r.cargo_type = ?';
        $params[] = $f['cargo'];
    }
    if (!empty($f['risk']) && in_array($f['risk'], ['Low', 'Medium', 'High'], true)) {
        $where[] = 'rc.risk_level = ?';
        $params[] = $f['risk'];
    }
    if (!empty($f['vessel']) && in_array($f['vessel'], VESSEL_TYPES, true)) {
        $where[] = 'rc.recommended_vessel = ?';
        $params[] = $f['vessel'];
    }

    $sql = REQUEST_SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY r.created_at DESC, r.id DESC';
    if ($limit !== null) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// =====================================================================
// Dashboard + analytics (all numbers come from MySQL)
// =====================================================================

function dashboard_stats(PDO $pdo): array
{
    $uid = scope_user_id();
    $scope = [$uid, $uid];

    $one = function (string $sql, array $params = []) use ($pdo) {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    };

    return [
        'requests'     => (int) $one('SELECT COUNT(*) FROM procurement_requests r WHERE (? IS NULL OR r.user_id = ?)', $scope),
        'ports'        => (int) $one('SELECT COUNT(*) FROM ports'),
        'vessel_types' => (int) $one('SELECT COUNT(*) FROM vessels'),
        'avg_rate'     => (float) $one('SELECT AVG(freight_rate) FROM freight_rates WHERE rate_date = (SELECT MAX(rate_date) FROM freight_rates)'),
        'high_risk_routes' => (int) $one(
            "SELECT COUNT(*) FROM (SELECT DISTINCT r.origin_port_id, r.destination_port_id
               FROM procurement_requests r JOIN recommendations rc ON rc.request_id = r.id
              WHERE rc.risk_level = 'High' AND (? IS NULL OR r.user_id = ?)) t", $scope),
        'vessel_matches' => (int) $one(
            'SELECT COUNT(*) FROM procurement_requests r JOIN recommendations rc ON rc.request_id = r.id
              WHERE rc.recommended_vessel IS NOT NULL AND (? IS NULL OR r.user_id = ?)', $scope),
    ];
}

/** Latest request per route with its recommendation (Route / Market overview table). */
function market_overview(PDO $pdo, int $limit = 6): array
{
    $uid = scope_user_id();
    $stmt = $pdo->prepare(
        'SELECT r.id, o.port_name AS origin_name, d.port_name AS destination_name, r.cargo_type,
                rc.recommended_vessel, rc.estimated_rate, rc.risk_level, rc.market_guidance
           FROM procurement_requests r
           JOIN ports o ON o.id = r.origin_port_id
           JOIN ports d ON d.id = r.destination_port_id
           JOIN recommendations rc ON rc.request_id = r.id
          WHERE r.id IN (SELECT MAX(id) FROM procurement_requests
                          WHERE (? IS NULL OR user_id = ?)
                          GROUP BY origin_port_id, destination_port_id)
          ORDER BY r.created_at DESC LIMIT ' . (int) $limit
    );
    $stmt->execute([$uid, $uid]);
    return $stmt->fetchAll();
}

/** Datasets for every Chart.js chart (served by api/analytics.php). */
function analytics_data(PDO $pdo): array
{
    $uid = scope_user_id();
    $scope = [$uid, $uid];
    $data = [];

    // Freight rate trend: monthly average per vessel type
    $rows = $pdo->query(
        "SELECT DATE_FORMAT(rate_date, '%Y-%m-01') AS month, vessel_type, ROUND(AVG(freight_rate), 0) AS avg_rate
           FROM freight_rates GROUP BY month, vessel_type ORDER BY month, vessel_type"
    )->fetchAll();
    $months = array_values(array_unique(array_column($rows, 'month')));
    $series = [];
    foreach ($rows as $r) {
        $series[$r['vessel_type']][$r['month']] = (float) $r['avg_rate'];
    }
    $datasets = [];
    foreach (VESSEL_TYPES as $type) {
        if (isset($series[$type])) {
            $datasets[] = ['label' => $type, 'data' => array_map(fn($m) => $series[$type][$m] ?? null, $months)];
        }
    }
    $data['trend'] = ['labels' => array_map(fn($m) => date('M Y', strtotime($m)), $months), 'datasets' => $datasets];

    // Vessel type distribution (recommended vessels)
    $stmt = $pdo->prepare(
        'SELECT rc.recommended_vessel AS label, COUNT(*) AS total
           FROM recommendations rc JOIN procurement_requests r ON r.id = rc.request_id
          WHERE rc.recommended_vessel IS NOT NULL AND (? IS NULL OR r.user_id = ?)
          GROUP BY rc.recommended_vessel ORDER BY FIELD(rc.recommended_vessel, "Handysize","Supramax","Panamax","Capesize")'
    );
    $stmt->execute($scope);
    $data['vessel_distribution'] = pairs_to_chart($stmt->fetchAll());

    // Risk distribution (always Low / Medium / High, even when a count is 0)
    $stmt = $pdo->prepare(
        'SELECT rc.risk_level AS label, COUNT(*) AS total
           FROM recommendations rc JOIN procurement_requests r ON r.id = rc.request_id
          WHERE (? IS NULL OR r.user_id = ?) GROUP BY rc.risk_level'
    );
    $stmt->execute($scope);
    $counts = array_column($stmt->fetchAll(), 'total', 'label');
    $data['risk_distribution'] = ['labels' => ['Low', 'Medium', 'High'],
        'data' => [(int) ($counts['Low'] ?? 0), (int) ($counts['Medium'] ?? 0), (int) ($counts['High'] ?? 0)]];

    // Route comparison: latest-month Coal / Panamax reference rate, average per origin port
    $rows = $pdo->query(
        "SELECT o.port_name AS label, ROUND(AVG(fr.freight_rate), 0) AS total
           FROM freight_rates fr JOIN ports o ON o.id = fr.origin_port_id
          WHERE fr.rate_date = (SELECT MAX(rate_date) FROM freight_rates)
            AND fr.vessel_type = 'Panamax' AND fr.cargo_type = 'Coal'
          GROUP BY o.id, o.port_name ORDER BY total DESC"
    )->fetchAll();
    $data['route_comparison'] = pairs_to_chart($rows);

    // Cargo distribution: requested volume in MT
    $stmt = $pdo->prepare(
        'SELECT r.cargo_type AS label, SUM(r.cargo_quantity) AS total FROM procurement_requests r
          WHERE (? IS NULL OR r.user_id = ?) GROUP BY r.cargo_type ORDER BY total DESC'
    );
    $stmt->execute($scope);
    $data['cargo_distribution'] = pairs_to_chart($stmt->fetchAll());

    // Port handling comparison (MT/day)
    $rows = $pdo->query('SELECT port_name AS label, handling_rate AS total, port_role AS role FROM ports ORDER BY handling_rate DESC')->fetchAll();
    $data['port_handling'] = array_merge(pairs_to_chart($rows), ['roles' => array_column($rows, 'role')]);

    // Sample waiting hours by port
    $rows = $pdo->query(
        'SELECT p.port_name AS label, pc.waiting_hours AS total, pc.congestion_level AS level
           FROM port_conditions pc JOIN ports p ON p.id = pc.port_id ORDER BY pc.waiting_hours DESC'
    )->fetchAll();
    $data['congestion'] = array_merge(pairs_to_chart($rows), ['levels' => array_column($rows, 'level')]);

    return $data;
}

function pairs_to_chart(array $rows): array
{
    return ['labels' => array_column($rows, 'label'), 'data' => array_map('floatval', array_column($rows, 'total'))];
}

// =====================================================================
// Alerts - generated from the data using business rules
// =====================================================================

/** Returns a list of ['type' => danger|warning|success, 'title' => ..., 'detail' => ...]. */
function build_alerts(PDO $pdo): array
{
    $alerts = [];

    // Rule 1: high congestion ports (sample data)
    foreach (fetch_ports($pdo) as $p) {
        if (($p['congestion_level'] ?? '') === 'High') {
            $alerts[] = ['type' => 'danger', 'icon' => 'bi-exclamation-triangle-fill',
                'title' => 'High congestion in ' . $p['port_name'],
                'detail' => 'Sample waiting time ' . (int) $p['waiting_hours'] . ' h (' . $p['port_role'] . ' port). Sample operational data.'];
        }
    }

    // Rule 2: port draft limitation versus the standard Panamax draft
    $panamax = $pdo->query("SELECT draft FROM vessels WHERE vessel_type = 'Panamax'")->fetchColumn();
    if ($panamax !== false) {
        foreach (fetch_ports($pdo, 'Destination') as $p) {
            if ((float) $p['max_draft'] < (float) $panamax) {
                $alerts[] = ['type' => 'warning', 'icon' => 'bi-exclamation-triangle',
                    'title' => 'Port draft limitation detected: ' . $p['port_name'],
                    'detail' => 'Maximum draft ' . fmt_num((float) $p['max_draft'], 1) . ' m is below the Panamax sample draft of '
                        . fmt_num((float) $panamax, 1) . ' m.'];
            }
        }
    }

    // Rule 3: recent analyses (last 8 requests)
    foreach (list_requests($pdo, [], 8) as $r) {
        $code = request_code((int) $r['id']);
        $route = $r['origin_name'] . ' to ' . $r['destination_name'];
        if ($r['recommended_vessel'] === null) {
            $alerts[] = ['type' => 'danger', 'icon' => 'bi-x-octagon-fill', 'title' => "No compatible vessel for $code",
                'detail' => $route . ' - ' . $r['cargo_type'], 'request_id' => (int) $r['id']];
            continue;
        }
        if ($r['market_guidance'] === 'Higher Reference Level') {
            $alerts[] = ['type' => 'warning', 'icon' => 'bi-graph-up-arrow', 'title' => "Freight rate above recent reference average ($code)",
                'detail' => $route . ' - ' . $r['recommended_vessel'], 'request_id' => (int) $r['id']];
        }
        if ($r['risk_level'] === 'High') {
            $alerts[] = ['type' => 'danger', 'icon' => 'bi-shield-exclamation', 'title' => "High risk level for $code",
                'detail' => $route . ' - ' . $r['cargo_type'], 'request_id' => (int) $r['id']];
        }
        if ($r['risk_level'] !== 'High') {
            $alerts[] = ['type' => 'success', 'icon' => 'bi-check-circle-fill', 'title' => "Suitable vessel identified for $code",
                'detail' => $route . ' - ' . $r['recommended_vessel'], 'request_id' => (int) $r['id']];
        }
    }
    return $alerts;
}

// =====================================================================
// Charter Requests Workflow
// =====================================================================

function charter_code(int $id): string
{
    return sprintf('CR-%04d', $id);
}

function charter_status_badge(string $status): string
{
    return match ($status) {
        'Pending Review'   => '<span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Pending Review</span>',
        'Under Evaluation' => '<span class="badge bg-info text-dark"><i class="bi bi-search me-1"></i>Under Evaluation</span>',
        'Quoted'           => '<span class="badge bg-primary"><i class="bi bi-tag me-1"></i>Quoted</span>',
        'Approved'         => '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Approved</span>',
        'Declined'         => '<span class="badge bg-secondary"><i class="bi bi-x-circle me-1"></i>Declined</span>',
        default            => '<span class="badge bg-secondary">' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . '</span>',
    };
}

function save_charter_request(PDO $pdo, int $userId, array $in): int
{
    $stmt = $pdo->prepare(
        'INSERT INTO charter_requests 
            (user_id, origin_port_id, destination_port_id, cargo_type, cargo_quantity, preferred_vessel, departure_period, contract_type, voyages_count, target_rate, remarks, status, analysis_id)
         VALUES 
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending Review", ?)'
    );
    $stmt->execute([
        $userId,
        (int) $in['origin_port_id'],
        (int) $in['destination_port_id'],
        $in['cargo_type'],
        (float) $in['cargo_quantity'],
        !empty($in['preferred_vessel']) ? $in['preferred_vessel'] : 'Any',
        $in['departure_period'],
        $in['contract_type'],
        (int) ($in['voyages_count'] ?? 1),
        isset($in['target_rate']) && $in['target_rate'] !== '' ? (float) $in['target_rate'] : null,
        trim((string) ($in['remarks'] ?? '')),
        !empty($in['analysis_id']) ? (int) $in['analysis_id'] : null,
    ]);
    return (int) $pdo->lastInsertId();
}

function list_charter_requests(PDO $pdo, ?int $userId = null): array
{
    $uid = $userId ?? scope_user_id();
    $sql = 'SELECT cr.*, 
                   o.port_name AS origin_name, o.country AS origin_country,
                   d.port_name AS destination_name, d.country AS destination_country,
                   u.name AS user_name
            FROM charter_requests cr
            JOIN ports o ON o.id = cr.origin_port_id
            JOIN ports d ON d.id = cr.destination_port_id
            JOIN users u ON u.id = cr.user_id
            WHERE (? IS NULL OR cr.user_id = ?)
            ORDER BY cr.created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$uid, $uid]);
    return $stmt->fetchAll();
}

function fetch_charter_request(PDO $pdo, int $id, ?int $userId = null): ?array
{
    $uid = $userId ?? scope_user_id();
    $sql = 'SELECT cr.*, 
                   o.port_name AS origin_name, o.country AS origin_country, o.max_draft AS origin_max_draft, o.max_loa AS origin_max_loa, o.max_beam AS origin_max_beam,
                   d.port_name AS destination_name, d.country AS destination_country, d.max_draft AS dest_max_draft, d.max_loa AS dest_max_loa, d.max_beam AS dest_max_beam,
                   u.name AS user_name, u.email AS user_email
            FROM charter_requests cr
            JOIN ports o ON o.id = cr.origin_port_id
            JOIN ports d ON d.id = cr.destination_port_id
            JOIN users u ON u.id = cr.user_id
            WHERE cr.id = ? AND (? IS NULL OR cr.user_id = ?)';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id, $uid, $uid]);
    $row = $stmt->fetch();
    return $row ?: null;
}
