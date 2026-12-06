<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/ml_api.php';

echo "Testing ML API Integration...\n\n";

// 1. Health check
$health = check_ml_api_health();
echo "1. Health check: " . ($health['online'] ? "PASSED (model: {$health['model']})" : "FAILED ({$health['error']})") . "\n";

// 2. Valid prediction
$payload = [
    'origin_port'      => 'Newcastle',
    'destination_port' => 'Paradip',
    'vessel_type'      => 'Panamax',
    'cargo_type'       => 'Coal',
    'month'            => 10,
];
$pred = get_ml_prediction($payload);
echo "2. Valid prediction: " . ($pred['ok'] ? "PASSED (Rate: {$pred['prediction']} {$pred['units']}, Model: {$pred['model']})" : "FAILED ({$pred['error']})") . "\n";

// 3. Invalid payload (e.g. unknown port)
$badPayload = [
    'origin_port'      => 'Atlantis',
    'destination_port' => 'Paradip',
    'vessel_type'      => 'Panamax',
    'cargo_type'       => 'Coal',
    'month'            => 10,
];
$badPred = get_ml_prediction($badPayload);
echo "3. Invalid payload rejection: " . (!$badPred['ok'] && (str_contains($badPred['error'], 'origin_port') || str_contains($badPred['error'], 'Origin port')) ? "PASSED (Error correctly returned: {$badPred['error']})" : "FAILED") . "\n";

// 4. Missing field
$missingPayload = [
    'origin_port'      => 'Newcastle',
    'destination_port' => 'Paradip',
];
$missingPred = get_ml_prediction($missingPayload);
echo "4. Missing field rejection: " . (!$missingPred['ok'] ? "PASSED (Error: {$missingPred['error']})" : "FAILED") . "\n";

// 5. ML API unavailable / down
putenv('ML_API_URL=http://127.0.0.1:59999');
$downHealth = check_ml_api_health();
$downPred = get_ml_prediction($payload);
putenv('ML_API_URL='); // reset
echo "5. API down handling: " . (!$downHealth['online'] && !$downPred['ok'] && str_contains($downPred['error'], 'not reachable') ? "PASSED (Graceful fallback: {$downPred['error']})" : "FAILED") . "\n";

echo "\nIntegration tests finished.\n";
