<?php
/** JSON endpoint feeding every Chart.js chart. Requires login. */
declare(strict_types=1);
define('FP_API', true);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/data.php';

require_login();
try {
    json_response(['ok' => true, 'data' => analytics_data(db())]);
} catch (Throwable $e) {
    error_log('FreightPro analytics error: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Could not load analytics data.'], 500);
}
