<?php
/**
 * Test script for Refined Port Monitoring Map
 * Verifies rolling 7-day Indian local date window, overseas origins,
 * Indian destinations, maritime corridors, dynamic date variations,
 * and absence of technical disclaimers.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/port_monitoring_data.php';

$passed = 0;
$failed = 0;

function check(string $name, bool $cond): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] $name\n";
    } else {
        $failed++;
        echo "  [FAIL] $name\n";
    }
}

echo "=== 1. Testing Rolling 7-Calendar-Day Window (Asia/Kolkata) ===\n";
$tz = new DateTimeZone('Asia/Kolkata');
$expectedToday = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
$dates = get_monitoring_date_range();

check("get_monitoring_date_range() returns exactly 7 dates", count($dates) === 7);
$lastDate = end($dates)['date'];
check("Most recent date dynamically matches Indian local date ({$expectedToday})", $lastDate === $expectedToday);

// Check that dates are rolling calendar days
$firstDate = $dates[0]['date'];
$expectedFirst = (new DateTimeImmutable('today', $tz))->sub(new DateInterval('P6D'))->format('Y-m-d');
check("Oldest date in window matches 6 days ago ({$expectedFirst})", $firstDate === $expectedFirst);

echo "\n=== 2. Testing Overseas Origin & Indian Destination Ports ===\n";
$origins = get_overseas_origin_ports();
$destinations = get_east_coast_destination_ports();

$requiredOrigins = ['newcastle', 'port_hedland', 'richards_bay', 'samarinda', 'taboneo'];
check("All 5 required overseas origin ports present", count(array_intersect($requiredOrigins, array_keys($origins))) === 5);

$requiredDests = ['haldia', 'paradip', 'visakhapatnam', 'kamarajar', 'chennai', 'tuticorin'];
check("All required Indian destination ports present", count(array_intersect($requiredDests, array_keys($destinations))) >= 6);

// Verify coordinates
check("Newcastle coordinates valid (Australia: lat {$origins['newcastle']['lat']}, lng {$origins['newcastle']['lng']})", $origins['newcastle']['lat'] < -30 && $origins['newcastle']['lng'] > 150);
check("Port Hedland coordinates valid (Australia: lat {$origins['port_hedland']['lat']}, lng {$origins['port_hedland']['lng']})", $origins['port_hedland']['lat'] < -15 && $origins['port_hedland']['lng'] > 115);
check("Richards Bay coordinates valid (South Africa: lat {$origins['richards_bay']['lat']}, lng {$origins['richards_bay']['lng']})", $origins['richards_bay']['lat'] < -25 && $origins['richards_bay']['lng'] < 35);
check("Samarinda coordinates valid (Indonesia: lat {$origins['samarinda']['lat']}, lng {$origins['samarinda']['lng']})", abs($origins['samarinda']['lat']) < 2 && $origins['samarinda']['lng'] > 115);

echo "\n=== 3. Testing Maritime Shipping Corridors ===\n";
$corridors = get_shipping_corridors();
check("At least 6 shipping corridors defined connecting overseas to India", count($corridors) >= 6);

$hasWaypoints = true;
foreach ($corridors as $c) {
    if (empty($c['waypoints']) || count($c['waypoints']) < 3) {
        $hasWaypoints = false;
        break;
    }
}
check("All corridors have multi-point maritime navigation waypoints", $hasWaypoints);

echo "\n=== 4. Testing Meaningful Day-by-Day Date Variation ===\n";
$allData = get_all_port_monitoring_data();
check("Full 7-day dataset generated", count($allData) === 7);

$datesList = array_keys($allData);
$dayA = $allData[$datesList[0]]; // 6 days ago
$dayB = $allData[$datesList[2]]; // 4 days ago
$dayC = $allData[$datesList[6]]; // Today

// Compare waiting times between days
$waitsA = array_column($dayA['destinations'], 'waiting_hours', 'id');
$waitsB = array_column($dayB['destinations'], 'waiting_hours', 'id');
$waitsC = array_column($dayC['destinations'], 'waiting_hours', 'id');

check("Different dates produce distinctly different waiting times (Paradip Day A: {$waitsA['paradip']}h vs Day B: {$waitsB['paradip']}h vs Day C: {$waitsC['paradip']}h)", $waitsA['paradip'] !== $waitsB['paradip'] && $waitsB['paradip'] !== $waitsC['paradip']);

check("Different dates produce different coastal averages (Day A avg: {$dayA['summary']['avg_wait_hours']}h vs Day B avg: {$dayB['summary']['avg_wait_hours']}h vs Day C avg: {$dayC['summary']['avg_wait_hours']}h)", $dayA['summary']['avg_wait_hours'] !== $dayB['summary']['avg_wait_hours']);

// Test re-running produces exact same deterministic values
$recheckData = get_all_port_monitoring_data();
check("Selecting the same date reproduces identical deterministic values", $recheckData[$datesList[0]]['summary']['avg_wait_hours'] === $dayA['summary']['avg_wait_hours']);

echo "\n=== 5. Testing Absence of Technical Write-ups & Disclaimers ===\n";
$pageContent = file_get_contents(__DIR__ . '/../port_monitoring.php');

$forbiddenPhrases = [
    'Demo Data — Not Live Vessel Tracking',
    'Demonstration Prototype Notice',
    'SMLD evaluation',
    'Deterministic sample data',
    'live AIS confirmation',
    'port authority clearance',
    'academic evaluation',
];

$foundForbidden = false;
foreach ($forbiddenPhrases as $phrase) {
    if (stripos($pageContent, $phrase) !== false) {
        echo "  [FAIL] Forbidden phrase '$phrase' still present in port_monitoring.php\n";
        $foundForbidden = true;
    }
}
check("No technical disclaimers or SMLD prototype write-ups present on page", !$foundForbidden);
check("Clean heading 'East Coast Port Monitoring' used", str_contains($pageContent, 'East Coast Port Monitoring'));

echo "\n=== 6. Testing HTTP Endpoint & Live Map Rendering ===\n";
$cookieJar = tempnam(sys_get_temp_dir(), 'fp_map_cookie_test');

// Login to acquire session
$ch = curl_init('http://127.0.0.1:8000/login.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
$loginHtml = curl_exec($ch);
curl_close($ch);

preg_match('/name="csrf" value="([^"]+)"/', $loginHtml, $m);
$csrf = $m[1] ?? '';

$ch = curl_init('http://127.0.0.1:8000/login.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['csrf' => $csrf, 'email' => 'admin@freightpro.com', 'password' => 'admin123']));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieJar);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_exec($ch);
curl_close($ch);

// Request port_monitoring.php
$ch = curl_init('http://127.0.0.1:8000/port_monitoring.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieJar);
$resHtml = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

check("HTTP GET /port_monitoring.php returns HTTP 200", $httpCode === 200);
check("Page contains international origins (Newcastle, Port Hedland, Richards Bay)", str_contains($resHtml, 'Newcastle') && str_contains($resHtml, 'Port Hedland') && str_contains($resHtml, 'Richards Bay'));
check("Page contains Indian destinations (Paradip, Visakhapatnam, Chennai, Tuticorin)", str_contains($resHtml, 'Paradip') && str_contains($resHtml, 'Visakhapatnam') && str_contains($resHtml, 'Chennai') && str_contains($resHtml, 'Tuticorin'));
check("Page contains 7-Day Overview button", str_contains($resHtml, '7-Day Overview'));

if (file_exists($cookieJar)) {
    unlink($cookieJar);
}

echo "\n============================================\n";
echo "Port Monitoring Refinement Tests: $passed Passed, $failed Failed\n";
echo "============================================\n";

exit($failed > 0 ? 1 : 0);
