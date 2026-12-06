<?php
/**
 * FreightPro — PHP ↔ ML API helper functions.
 * Provides get_ml_prediction() to call the Flask ML service.
 *
 * The ML API URL is configurable via ML_API_URL environment variable
 * or falls back to a local default for XAMPP development.
 */
declare(strict_types=1);

/** Base URL for the ML prediction API. */
function ml_api_url(): string
{
    return rtrim(getenv('ML_API_URL') ?: 'http://127.0.0.1:5001', '/');
}

/**
 * Call the ML prediction API.
 *
 * @param array $payload  Keys: origin_port, destination_port, vessel_type, cargo_type, month
 * @return array          ['ok' => bool, 'prediction' => float|null, 'model' => string, 'error' => string|null]
 */
function get_ml_prediction(array $payload): array
{
    $url = ml_api_url() . '/predict';

    // Use cURL (always available in PHP)
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_TIMEOUT        => 5,    // 5 s timeout — API must be fast
        CURLOPT_CONNECTTIMEOUT => 3,
    ]);
    $raw    = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err    = curl_error($ch);
    curl_close($ch);

    if ($err || !$raw) {
        return [
            'ok'         => false,
            'prediction' => null,
            'model'      => null,
            'error'      => 'ML API is not reachable. Start it with: python ml/src/app.py',
            'raw'        => null,
        ];
    }

    $data = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return ['ok' => false, 'prediction' => null, 'model' => null,
                'error' => 'ML API returned invalid JSON.', 'raw' => $raw];
    }

    if ($status !== 200 || isset($data['error'])) {
        $msg = $data['error'] ?? 'ML API returned an error.';
        if (isset($data['details'])) {
            $msg .= ' Details: ' . json_encode($data['details']);
        }
        return ['ok' => false, 'prediction' => null, 'model' => null, 'error' => $msg, 'raw' => $data];
    }

    return [
        'ok'                 => true,
        'prediction'         => (float) ($data['predicted_rate_inr_mt'] ?? 0),
        'model'              => $data['model_used'] ?? 'Unknown',
        'data_source'        => $data['data_source'] ?? 'UNKNOWN',
        'units'              => $data['rate_unit'] ?? 'INR/MT',
        'monthly_projection' => $data['monthly_projection'] ?? [],
        'disclaimer'         => $data['disclaimer'] ?? '',
        'error'              => null,
        'raw'                => $data,
    ];
}

/**
 * Check if the ML API is reachable.
 * Returns ['online' => bool, 'model' => string|null, 'error' => string|null]
 */
function check_ml_api_health(): array
{
    $url = ml_api_url() . '/health';
    $ch  = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 3,
        CURLOPT_CONNECTTIMEOUT => 2,
    ]);
    $raw    = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (!$raw || $status !== 200) {
        return ['online' => false, 'model' => null, 'error' => 'ML API not reachable'];
    }
    $data = json_decode($raw, true) ?? [];
    return [
        'online' => ($data['status'] ?? '') === 'ok',
        'model'  => $data['model'] ?? null,
        'error'  => ($data['status'] ?? '') !== 'ok' ? ($data['message'] ?? 'API error') : null,
    ];
}
