<?php
/**
 * Test script for Charter Request Workflow, Database Storage, User Isolation,
 * Language Settings (i18n), and User-Facing Cleanliness.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/../includes/i18n.php';

$pdo = db();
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

echo "=== 1. Testing Database & Charter Request Schema ===\n";
$stmt = $pdo->query("SHOW TABLES LIKE 'charter_requests'");
check("Table 'charter_requests' exists in MySQL database", $stmt->rowCount() > 0);

// Get first user from database
$user = $pdo->query("SELECT * FROM users LIMIT 1")->fetch();
check("Found test user in database (ID: {$user['id']}, {$user['email']})", !empty($user));

echo "\n=== 2. Testing Charter Request Submission & Storage ===\n";
$charterData = [
    'origin_port_id'      => 1, // Newcastle
    'destination_port_id' => 8, // Paradip
    'cargo_type'          => 'Coal',
    'cargo_quantity'      => 75000.0,
    'preferred_vessel'    => 'Panamax',
    'departure_period'    => 'November 2026',
    'contract_type'       => 'Spot',
    'voyages_count'       => 1,
    'target_rate'         => 1850.00,
    'remarks'             => 'Test charter inquiry with prompt laycan.',
    'analysis_id'         => null,
];

$charterId = save_charter_request($pdo, (int)$user['id'], $charterData);
check("save_charter_request() returned valid ID: $charterId", $charterId > 0);

$code = charter_code($charterId);
check("charter_code() generated proper format: $code", preg_match('/^CR-\d{4}$/', $code) === 1);

// Fetch saved request
$saved = fetch_charter_request($pdo, $charterId, (int)$user['id']);
check("fetch_charter_request() retrieved saved row", !empty($saved));
check("Status is 'Pending Review'", ($saved['status'] ?? '') === 'Pending Review');
check("Cargo type Coal is preserved", ($saved['cargo_type'] ?? '') === 'Coal');
check("Cargo quantity 75,000 MT is preserved", (float)($saved['cargo_quantity'] ?? 0) === 75000.0);
check("Preferred vessel Panamax is preserved", ($saved['preferred_vessel'] ?? '') === 'Panamax');
check("Route ports joined correctly ({$saved['origin_name']} -> {$saved['destination_name']})", !empty($saved['origin_name']) && !empty($saved['destination_name']));

echo "\n=== 3. Testing Access Isolation & User Restriction ===\n";
// Attempt to fetch with a different user ID (simulate another regular user)
$unauthorizedUserId = 99999;
$blocked = fetch_charter_request($pdo, $charterId, $unauthorizedUserId);
check("Access blocked for unauthorized user ID (returns null)", $blocked === null);

// List requests for user
$list = list_charter_requests($pdo, (int)$user['id']);
check("list_charter_requests() returns submitted request in list", count($list) >= 1 && in_array($charterId, array_column($list, 'id')));

echo "\n=== 4. Testing Settings & i18n Support ===\n";
// Set language to Hindi
set_lang('hi');
check("current_lang() returns 'hi' after set_lang('hi')", current_lang() === 'hi');
check("Translated 'nav_dashboard' to 'डैशबोर्ड'", __('nav_dashboard') === 'डैशबोर्ड');
check("Translated 'nav_requests' to 'मेरे अनुरोध'", __('nav_requests') === 'मेरे अनुरोध');
check("Translated 'nav_settings' to 'सेटिंग्स'", __('nav_settings') === 'सेटिंग्स');
check("Translated 'hdr_charter_form' to 'चार्टर मांग पत्र सबमिट करें'", __('hdr_charter_form') === 'चार्टर मांग पत्र सबमिट करें');

// Set language back to English
set_lang('en');
check("current_lang() returns 'en' after set_lang('en')", current_lang() === 'en');
check("Default 'nav_dashboard' is 'Dashboard'", __('nav_dashboard') === 'Dashboard');
check("Default 'nav_requests' is 'My Requests'", __('nav_requests') === 'My Requests');
check("Default 'nav_settings' is 'Settings'", __('nav_settings') === 'Settings');

echo "\n=== 5. Testing Absence of Technical ML Jargon on User-Facing Pages ===\n";
$userPages = ['result.php', 'analysis.php', 'index.php', 'analytics.php', 'includes/header.php'];
$forbiddenTerms = [
    'View the model metrics and evaluation',
    'Decision-support estimate based on trained SMLD regression model',
    'Root Mean Sq. Error',
    'Coefficient of Det.',
    'Feature Importance',
    'viva',
];

$jargonFound = false;
foreach ($userPages as $page) {
    $content = file_get_contents(__DIR__ . '/../' . $page);
    foreach ($forbiddenTerms as $term) {
        if (stripos($content, $term) !== false) {
            echo "  [FAIL] Forbidden term '$term' found in $page\n";
            $jargonFound = true;
        }
    }
}
check("No technical evaluation jargon or viva text on user-facing pages", !$jargonFound);

echo "\n============================================\n";
echo "Results: $passed Passed, $failed Failed\n";
echo "============================================\n";

exit($failed > 0 ? 1 : 0);
