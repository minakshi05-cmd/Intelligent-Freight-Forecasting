<?php
/**
 * Lightweight tests for the FreightPro rules engine (no database, no framework).
 * Run:  php tests/run_tests.php      (exit code 1 when any test fails)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/engine.php';

$passed = 0;
$failed = 0;
function check(string $name, bool $condition): void
{
    global $passed, $failed;
    if ($condition) { $passed++; echo "  PASS  $name\n"; }
    else            { $failed++; echo "  FAIL  $name\n"; }
}

$vessels = [
    'Handysize' => ['vessel_type' => 'Handysize', 'cargo_capacity' => 35000,  'loa' => 180.0, 'beam' => 28.0, 'draft' => 10.0],
    'Supramax'  => ['vessel_type' => 'Supramax',  'cargo_capacity' => 55000,  'loa' => 190.0, 'beam' => 32.0, 'draft' => 12.5],
    'Panamax'   => ['vessel_type' => 'Panamax',   'cargo_capacity' => 75000,  'loa' => 225.0, 'beam' => 32.3, 'draft' => 14.0],
    'Capesize'  => ['vessel_type' => 'Capesize',  'cargo_capacity' => 170000, 'loa' => 290.0, 'beam' => 45.0, 'draft' => 18.0],
];
$bigPort   = ['port_name' => 'Big Port',   'max_loa' => 340.0, 'max_beam' => 60.0, 'max_draft' => 19.0];
$smallPort = ['port_name' => 'Small Port', 'max_loa' => 190.0, 'max_beam' => 32.0, 'max_draft' => 11.0];

echo "Vessel compatibility\n";
$e = evaluate_vessel($vessels['Panamax'], $bigPort, $bigPort, 70000);
check('Panamax fits big ports with 70,000 MT -> Suitable', $e['status'] === 'Suitable' && $e['voyages'] === 1);

$e = evaluate_vessel($vessels['Capesize'], $bigPort, $smallPort, 150000);
check('Capesize exceeds small destination port -> Not Suitable', $e['status'] === 'Not Suitable' && count($e['fail_reasons']) >= 1);

$e = evaluate_vessel($vessels['Panamax'], $bigPort, $bigPort, 150000);
check('150,000 MT on a Panamax needs 2 voyages -> Conditional', $e['status'] === 'Conditional' && $e['voyages'] === 2);

$e = evaluate_vessel($vessels['Capesize'], $bigPort, $bigPort, 20000);
check('20,000 MT on a Capesize is low utilisation -> Conditional', $e['status'] === 'Conditional' && $e['cargo_fit'] === 'Low utilisation');

$tight = ['port_name' => 'Tight', 'max_loa' => 340.0, 'max_beam' => 60.0, 'max_draft' => 14.3];
$e = evaluate_vessel($vessels['Panamax'], $bigPort, $tight, 70000);
check('Draft margin below 0.5 m -> Conditional', $e['status'] === 'Conditional' && $e['port_fit'] === 'Marginal');

echo "Recommendation\n";
$evals = [];
foreach ($vessels as $v) { $evals[] = evaluate_vessel($v, $bigPort, $bigPort, 60000); }
$rates = ['Handysize' => 2000.0, 'Supramax' => 1800.0, 'Panamax' => 1500.0, 'Capesize' => 1200.0];
$r = select_recommendation($evals, $rates, 'Any');
check('Cheapest Suitable vessel is chosen (Panamax; Capesize is only Conditional)', $r !== null && $r['evaluation']['vessel_type'] === 'Panamax');

$r = select_recommendation($evals, $rates, 'Supramax');
check('Preferred vessel type is respected', $r !== null && $r['evaluation']['vessel_type'] === 'Supramax');

$evals = [];
foreach ($vessels as $v) { $evals[] = evaluate_vessel($v, $smallPort, $smallPort, 20000); }
$r = select_recommendation($evals, $rates, 'Capesize');
check('No compatible vessel for preference -> null', $r === null);

echo "Market guidance\n";
$g = market_guidance([1000, 1200, 1200, 1200, 1200, 1200, 1200]);
check('Current well below average -> Favorable', $g['status'] === 'Favorable Reference Level');
$g = market_guidance([1400, 1200, 1200, 1200, 1200, 1200, 1200]);
check('Current well above average -> Higher', $g['status'] === 'Higher Reference Level');
$g = market_guidance([1210, 1200, 1200, 1200, 1200, 1200, 1200]);
check('Within +/-5% -> Near Reference Average', $g['status'] === 'Near Reference Average');
check('No history -> Not Available', market_guidance([])['status'] === 'Not Available');

echo "Risk\n";
check('No vessel -> High', assess_risk(['has_vessel' => false])['level'] === 'High');
$base = ['has_vessel' => true, 'vessel_status' => 'Suitable', 'compatible_count' => 4, 'guidance_status' => 'Near Reference Average',
         'destination_congestion' => 'Low', 'origin_congestion' => 'Low', 'rate_spread_pct' => 5];
check('Clean request -> Low', assess_risk($base)['level'] === 'Low');
check('Moderate destination congestion -> Medium', assess_risk(array_merge($base, ['destination_congestion' => 'Moderate']))['level'] === 'Medium');
check('High congestion + higher rate -> High', assess_risk(array_merge($base, ['destination_congestion' => 'High', 'guidance_status' => 'Higher Reference Level']))['level'] === 'High');

echo "Helpers\n";
require_once __DIR__ . '/../includes/functions.php';
check('Indian number format', format_indian(62500000) === '6,25,00,000' && format_indian(1250) === '1,250');
check('Crore format', inr_crore(62500000) === '₹6.25 Cr');

echo "\n$passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);
