<?php
/**
 * FreightPro — Analytics Redirection
 * Consolidates analytics under the primary user-facing analytics page (analytics.php)
 * to avoid duplicate navigation items and ensure ordinary users see commercial freight trends
 * rather than internal ML model evaluation metrics.
 *
 * Technical ML evaluation metrics and training evidence are preserved in:
 * ml/reports/smld_technical_report.md and ml/reports/model_metrics.json.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_login();

header('Location: analytics.php', true, 302);
exit;
