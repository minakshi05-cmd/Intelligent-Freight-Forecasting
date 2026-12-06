<?php
/**
 * Central database connection helper (PDO + MySQL).
 *
 * Credentials are NEVER stored in code. They are read from:
 *   1. real environment variables (used by Docker), then
 *   2. a local ".env" file in the project root (used with XAMPP).
 *
 * Variables: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
 * Optional : DB_RETRIES (seconds to wait for the database to start, Docker)
 */
declare(strict_types=1);

/** Read a simple KEY=VALUE .env file (comments with # are ignored). */
function load_env_file(string $path): array
{
    $values = [];
    if (!is_readable($path)) {
        return $values;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim(trim($value), "\"'");
    }
    return $values;
}

/** Environment variable first, then .env file, then default. */
function env_value(string $key, ?string $default = null): ?string
{
    static $fileValues = null;
    $fromEnv = getenv($key);
    if ($fromEnv !== false && $fromEnv !== '') {
        return $fromEnv;
    }
    if ($fileValues === null) {
        $fileValues = load_env_file(__DIR__ . '/../.env');
    }
    return $fileValues[$key] ?? $default;
}

/** Show a friendly message (HTML page or JSON) instead of raw errors. */
function database_unavailable(): void
{
    http_response_code(503);
    if (defined('FP_API')) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'The database is currently unavailable.']);
        exit;
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>FreightPro - Database unavailable</title>'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f4f7fa;color:#1f2d3d;display:flex;'
        . 'align-items:center;justify-content:center;min-height:100vh;margin:0}'
        . '.box{background:#fff;border-radius:12px;padding:2rem 2.5rem;max-width:520px;'
        . 'box-shadow:0 4px 24px rgba(11,37,69,.12)}h1{font-size:1.3rem;margin-top:0;color:#0b2545}'
        . 'li{margin:.3rem 0}</style></head><body><div class="box">'
        . '<h1>FreightPro cannot reach its database</h1>'
        . '<p>Please check the following and refresh this page:</p><ul>'
        . '<li>The MySQL service is running</li>'
        . '<li>The <code>freightpro</code> database was created from <code>database/schema.sql</code> and <code>database/seed.sql</code></li>'
        . '<li>The values in your local <code>.env</code> file (host, port, user, password) are correct</li></ul>'
        . '</div></body></html>';
    exit;
}

/** Return the shared PDO connection (created once per request). */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env_value('DB_HOST', '127.0.0.1');
    $port = env_value('DB_PORT', '3306');
    $name = env_value('DB_NAME', 'freightpro');
    $user = env_value('DB_USER', '');
    $pass = env_value('DB_PASSWORD', '');
    $retries = max(1, (int) env_value('DB_RETRIES', '1'));

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 5,
    ];

    for ($attempt = 1; $attempt <= $retries; $attempt++) {
        try {
            $pdo = new PDO($dsn, (string) $user, (string) $pass, $options);
            return $pdo;
        } catch (PDOException $e) {
            // Log only the error code/message text (never the password) for developers.
            error_log('FreightPro DB connection failed (attempt ' . $attempt . '): ' . $e->getMessage());
            if ($attempt < $retries) {
                sleep(1); // Docker: MySQL may still be starting
            }
        }
    }
    database_unavailable();
    exit; // unreachable, keeps static analysers happy
}
