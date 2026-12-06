<?php
/**
 * FreightPro business-rule engine (pure functions - no database access).
 *
 * Everything here is deterministic and rule-based. There is NO machine
 * learning and NO random choice, so every result can be explained.
 *
 * Rule summary
 * ------------
 * Vessel compatibility (per vessel type, checked at origin AND destination):
 *   draft <= port max draft, LOA <= port max LOA, beam <= port max beam,
 *   vessel capacity >= cargo quantity.
 *   - Not Suitable : any physical limit is exceeded.
 *   - Conditional  : fits physically, but needs >1 voyage, OR the draft margin
 *                    is below 0.5 m, OR vessel utilisation is below 40%.
 *   - Suitable     : everything passes.
 *
 * Recommendation:
 *   1. keep only the preferred vessel type (if the user chose one),
 *   2. use the "Suitable" options, or "Conditional" ones if none are Suitable,
 *   3. pick the lowest reference freight rate (tie-break: fewer voyages,
 *      then smaller vessel).
 *
 * Market guidance: latest stored rate vs the average of the 6 months before it.
 *   <= -5% Favorable Reference Level | >= +5% Higher Reference Level | else Near.
 *
 * Risk (points): destination congestion Moderate +1 / High +2, origin congestion
 *   High +1, Conditional vessel +1, <=1 compatible vessel type +1, rate above
 *   reference average +1, rate swing over 15% in 6 months +1.
 *   0 = LOW, 1-2 = MEDIUM, 3+ = HIGH. No compatible vessel = HIGH.
 */
declare(strict_types=1);

const TIGHT_DRAFT_MARGIN_M     = 0.5;   // below this draft margin a vessel is "Conditional"
const LOW_UTILISATION_PERCENT  = 40.0;  // below this utilisation a vessel is "Conditional"
const GUIDANCE_THRESHOLD_PCT   = 5.0;   // +/- band for "Near Reference Average"
const RATE_SPREAD_LIMIT_PCT    = 15.0;  // rate swing that counts as a risk factor
const GUIDANCE_AVERAGE_MONTHS  = 6;     // size of the "recent average" window

/** Number text used inside explanations. */
function fmt_num(float $value, int $decimals = 0): string
{
    return number_format($value, $decimals);
}

/** Compare one vessel with one port's limits. Returns a list of checks. */
function check_port_limits(array $vessel, array $port, string $role): array
{
    $where  = $role === 'destination' ? 'destination' : 'origin';
    $name   = $port['port_name'];
    $limits = [
        ['Draft', (float) $vessel['draft'], (float) $port['max_draft']],
        ['LOA',   (float) $vessel['loa'],   (float) $port['max_loa']],
        ['Beam',  (float) $vessel['beam'],  (float) $port['max_beam']],
    ];

    $checks = [];
    foreach ($limits as [$label, $vesselRaw, $limitRaw]) {
        $vesselValue = fmt_num($vesselRaw, 1);
        $portLimit = fmt_num($limitRaw, 1);
        if ($vesselRaw > $limitRaw) {
            $checks[] = [
                'label' => "$label ($where)", 'state' => 'fail', 'key' => strtolower($label) . "_$where",
                'text'  => "$label exceeds $where port limit ({$vesselValue} m > {$portLimit} m at $name)",
            ];
        } elseif ($label === 'Draft' && round($limitRaw - $vesselRaw, 1) < TIGHT_DRAFT_MARGIN_M) {
            $margin = fmt_num($limitRaw - $vesselRaw, 1);
            $checks[] = [
                'label' => "$label ($where)", 'state' => 'warn', 'key' => "draft_$where",
                'text'  => "Draft margin is tight at $where port ({$margin} m spare at $name)",
            ];
        } else {
            $checks[] = [
                'label' => "$label ($where)", 'state' => 'pass', 'key' => strtolower($label) . "_$where",
                'text'  => "$label compatible with $where port ({$vesselValue} m <= {$portLimit} m)",
            ];
        }
    }
    return $checks;
}

/**
 * Evaluate one vessel type for a route and cargo quantity.
 * Returns status (Suitable / Conditional / Not Suitable) plus the reasons.
 */
function evaluate_vessel(array $vessel, array $origin, array $destination, float $quantity): array
{
    $checks = array_merge(
        check_port_limits($vessel, $destination, 'destination'),
        check_port_limits($vessel, $origin, 'origin')
    );

    // Cargo capacity: how many voyages are needed and how full is the vessel?
    $capacity = (float) $vessel['cargo_capacity'];
    $voyages  = (int) ceil($quantity / $capacity);
    $utilisation = round($quantity / ($voyages * $capacity) * 100, 1);

    if ($voyages > 1) {
        $cargoFit = "Needs $voyages voyages";
        $cargoCheck = ['label' => 'Cargo capacity', 'state' => 'warn',
            'text' => 'Cargo exceeds single-voyage capacity (' . fmt_num($quantity) . ' MT > '
                . fmt_num($capacity) . " MT): $voyages voyages needed"];
    } elseif ($utilisation < LOW_UTILISATION_PERCENT) {
        $cargoFit = 'Low utilisation';
        $cargoCheck = ['label' => 'Cargo capacity', 'state' => 'warn',
            'text' => "Cargo capacity sufficient but vessel utilisation is low ({$utilisation}%)"];
    } else {
        $cargoFit = 'Sufficient';
        $cargoCheck = ['label' => 'Cargo capacity', 'state' => 'pass',
            'text' => 'Cargo capacity sufficient (' . fmt_num($capacity) . ' MT >= ' . fmt_num($quantity) . ' MT)'];
    }
    $checks[] = $cargoCheck;

    $hasFail = false;
    $hasWarn = $cargoCheck['state'] === 'warn';
    foreach ($checks as $c) {
        $hasFail = $hasFail || $c['state'] === 'fail';
        $hasWarn = $hasWarn || $c['state'] === 'warn';
    }
    $portFit = 'Compatible';
    foreach ($checks as $c) {
        if ($c['label'] === 'Cargo capacity') {
            continue;
        }
        if ($c['state'] === 'fail') {
            $portFit = 'Incompatible';
            break;
        }
        if ($c['state'] === 'warn') {
            $portFit = 'Marginal';
        }
    }

    $status = $hasFail ? 'Not Suitable' : ($hasWarn ? 'Conditional' : 'Suitable');

    return [
        'vessel_type'  => $vessel['vessel_type'],
        'capacity'     => (int) $vessel['cargo_capacity'],
        'loa'          => (float) $vessel['loa'],
        'beam'         => (float) $vessel['beam'],
        'draft'        => (float) $vessel['draft'],
        'status'       => $status,
        'port_fit'     => $portFit,
        'cargo_fit'    => $cargoFit,
        'voyages'      => $voyages,
        'utilisation'  => $utilisation,
        'checks'       => $checks,
        'fail_reasons' => array_values(array_map(fn($c) => $c['text'], array_filter($checks, fn($c) => $c['state'] === 'fail'))),
        'warn_reasons' => array_values(array_map(fn($c) => $c['text'], array_filter($checks, fn($c) => $c['state'] === 'warn'))),
    ];
}

/**
 * Pick the recommended vessel using the documented rules.
 * $latestRates maps vessel type => latest reference rate (float|null).
 * Returns null when no vessel is compatible with the preference.
 */
function select_recommendation(array $evaluations, array $latestRates, string $preferred = 'Any'): ?array
{
    // Step 1: respect the user's preferred vessel type.
    $candidates = array_values(array_filter(
        $evaluations,
        fn($e) => $preferred === 'Any' || $e['vessel_type'] === $preferred
    ));

    // Step 2: Suitable options first, Conditional only if nothing is Suitable.
    $pool = array_values(array_filter($candidates, fn($e) => $e['status'] === 'Suitable'));
    $poolName = 'Suitable';
    if (!$pool) {
        $pool = array_values(array_filter($candidates, fn($e) => $e['status'] === 'Conditional'));
        $poolName = 'Conditional';
    }
    if (!$pool) {
        return null;
    }

    // Step 3: lowest reference rate wins; ties -> fewer voyages -> smaller vessel.
    usort($pool, function ($a, $b) use ($latestRates) {
        $rateA = $latestRates[$a['vessel_type']] ?? PHP_FLOAT_MAX;
        $rateB = $latestRates[$b['vessel_type']] ?? PHP_FLOAT_MAX;
        return [$rateA, $a['voyages'], $a['capacity']] <=> [$rateB, $b['voyages'], $b['capacity']];
    });
    $chosen = $pool[0];
    $rate = $latestRates[$chosen['vessel_type']] ?? null;

    $count = count($pool);
    $why = $count === 1
        ? "{$chosen['vessel_type']} is the only $poolName option"
        : "{$chosen['vessel_type']} has the lowest reference freight rate"
          . ($rate !== null ? ' (INR ' . fmt_num($rate) . '/MT)' : '') . " among $count $poolName options";
    if ($preferred !== 'Any') {
        $why = "Matches the preferred vessel type; " . lcfirst($why);
    }

    return ['evaluation' => $chosen, 'pool' => $poolName, 'pool_count' => $count, 'reason' => $why];
}

/**
 * Rule-based market guidance.
 * $history = reference rates, NEWEST FIRST. The first value is the current rate.
 */
function market_guidance(array $history): array
{
    if (!$history) {
        return ['status' => 'Not Available', 'current' => null, 'average' => null, 'difference_pct' => null,
                'text' => 'No freight reference data is stored for this route.'];
    }
    $current = (float) $history[0];
    $prior = array_slice($history, 1, GUIDANCE_AVERAGE_MONTHS);
    if (!$prior) {
        return ['status' => 'Insufficient History', 'current' => $current, 'average' => null, 'difference_pct' => null,
                'text' => 'Not enough stored history to compare with a recent average.'];
    }
    $average = array_sum($prior) / count($prior);
    $diff = ($current - $average) / $average * 100;

    if ($diff <= -GUIDANCE_THRESHOLD_PCT) {
        $status = 'Favorable Reference Level';
        $text = 'Current reference rate is below the recent average.';
    } elseif ($diff >= GUIDANCE_THRESHOLD_PCT) {
        $status = 'Higher Reference Level';
        $text = 'Current reference rate is above the recent average.';
    } else {
        $status = 'Near Reference Average';
        $text = 'Current reference rate is close to the recent average.';
    }
    return ['status' => $status, 'current' => $current, 'average' => $average,
            'difference_pct' => round($diff, 1), 'text' => $text];
}

/** Swing between highest and lowest of the last 6 stored rates, in % of their average. */
function rate_spread_percent(array $history): float
{
    $window = array_slice($history, 0, 6);
    if (count($window) < 2) {
        return 0.0;
    }
    $avg = array_sum($window) / count($window);
    return round((max($window) - min($window)) / $avg * 100, 1);
}

/**
 * Rule-based risk level with human-readable reasons.
 * $ctx keys: has_vessel, vessel_status, compatible_count, guidance_status,
 *            destination_congestion, origin_congestion, destination_name,
 *            origin_name, rate_spread_pct, voyages
 */
function assess_risk(array $ctx): array
{
    if (empty($ctx['has_vessel'])) {
        return ['level' => 'High', 'points' => 99,
                'reasons' => ['No compatible vessel found for this route, cargo and preference']];
    }

    $points = 0;
    $reasons = [];

    if (($ctx['vessel_status'] ?? '') === 'Conditional') {
        $points++;
        $reasons[] = 'Recommended vessel is Conditional (' . ($ctx['conditional_reason'] ?? 'see compatibility checks') . ')';
    }
    if (($ctx['compatible_count'] ?? 0) <= 1) {
        $points++;
        $reasons[] = 'Limited compatible vessel options';
    }
    if (($ctx['guidance_status'] ?? '') === 'Higher Reference Level') {
        $points++;
        $reasons[] = 'Freight rate above recent reference average';
    }
    if (($ctx['rate_spread_pct'] ?? 0) > RATE_SPREAD_LIMIT_PCT) {
        $points++;
        $reasons[] = 'Freight rate varied by ' . $ctx['rate_spread_pct'] . '% over recent months';
    }
    $dest = $ctx['destination_congestion'] ?? 'Low';
    if ($dest === 'High') {
        $points += 2;
        $reasons[] = 'High congestion at destination (' . ($ctx['destination_name'] ?? 'port') . ')';
    } elseif ($dest === 'Moderate') {
        $points += 1;
        $reasons[] = 'Moderate congestion at destination (' . ($ctx['destination_name'] ?? 'port') . ')';
    }
    if (($ctx['origin_congestion'] ?? 'Low') === 'High') {
        $points++;
        $reasons[] = 'High congestion at origin (' . ($ctx['origin_name'] ?? 'port') . ')';
    }

    $level = $points >= 3 ? 'High' : ($points >= 1 ? 'Medium' : 'Low');
    if (!$reasons) {
        $reasons[] = 'No operational concerns found in the sample data';
    }
    return ['level' => $level, 'points' => $points, 'reasons' => $reasons];
}
