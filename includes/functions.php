<?php
/**
 * General helpers: escaping, number formatting, flash messages, CSRF, badges.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/i18n.php';

const CARGO_TYPES      = ['Coal', 'Iron Ore', 'Limestone', 'Other Bulk Cargo'];
const CONTRACT_TYPES   = ['Spot', 'Short Term', 'Medium Term'];
const VESSEL_TYPES     = ['Handysize', 'Supramax', 'Panamax', 'Capesize'];

/** Escape text for safe HTML output. */
function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Indian digit grouping: 62500000 -> 6,25,00,000 */
function format_indian(float $number, int $decimals = 0): string
{
    $negative = $number < 0;
    $text = number_format(abs($number), $decimals, '.', '');
    [$int, $frac] = array_pad(explode('.', $text), 2, '');
    if (strlen($int) > 3) {
        $last3 = substr($int, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($int, 0, -3));
        $int = $rest . ',' . $last3;
    }
    return ($negative ? '-' : '') . $int . ($decimals > 0 ? '.' . $frac : '');
}

/** Rupee amount, e.g. inr(1250) = ₹1,250 */
function inr(?float $amount, int $decimals = 0): string
{
    return $amount === null ? 'N/A' : '₹' . format_indian($amount, $decimals);
}

/** Large rupee amount in crore, e.g. ₹6.25 Cr (used on KPI cards). */
function inr_crore(?float $amount): string
{
    return $amount === null ? 'N/A' : '₹' . number_format($amount / 10000000, 2) . ' Cr';
}

function format_mt(float $quantity): string
{
    return format_indian($quantity, 0) . ' MT';
}

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '-';
    }
    return date($withTime ? 'd M Y, H:i' : 'd M Y', strtotime($date));
}

function request_code(int $id): string
{
    return 'FP-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------- Flash messages (one-time notices stored in the session) ----------

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- CSRF protection for every POST form ----------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals($_SESSION['csrf'] ?? '', $sent);
}

// ---------- Badges (Bootstrap classes + FreightPro styles) ----------

function risk_badge(?string $level): string
{
    $map = ['Low' => 'success', 'Medium' => 'warning', 'High' => 'danger'];
    $class = $map[$level ?? ''] ?? 'secondary';
    return '<span class="badge fp-badge fp-badge-' . $class . '">' . h($level ?? 'N/A') . '</span>';
}

function congestion_badge(?string $level): string
{
    $map = ['Low' => 'success', 'Moderate' => 'warning', 'High' => 'danger'];
    $class = $map[$level ?? ''] ?? 'secondary';
    return '<span class="badge fp-badge fp-badge-' . $class . '">' . h($level ?? 'N/A') . '</span>';
}

function compat_badge(?string $status): string
{
    $map = ['Suitable' => 'success', 'Conditional' => 'warning', 'Not Suitable' => 'danger',
            'Compatible' => 'success', 'Marginal' => 'warning', 'Incompatible' => 'danger',
            'Sufficient' => 'success', 'Low utilisation' => 'warning'];
    $class = $map[$status ?? ''] ?? 'secondary';
    if (strpos((string) $status, 'voyage') !== false) {
        $class = 'warning';
    }
    return '<span class="badge fp-badge fp-badge-' . $class . '">' . h($status ?? 'N/A') . '</span>';
}

function guidance_badge(?string $status): string
{
    $map = ['Favorable Reference Level' => 'success', 'Near Reference Average' => 'info',
            'Higher Reference Level' => 'warning'];
    $class = $map[$status ?? ''] ?? 'secondary';
    return '<span class="badge fp-badge fp-badge-' . $class . '">' . h($status ?? 'N/A') . '</span>';
}

/** Split a '|' separated database text field into a clean list. */
function split_lines(?string $text): array
{
    if ($text === null || trim($text) === '') {
        return [];
    }
    return array_values(array_filter(array_map('trim', explode('|', $text)), 'strlen'));
}

/** Small tooltip icon used next to Draft / LOA / Beam headings. */
function tip(string $term): string
{
    $tips = [
        'draft' => 'Draft: maximum depth of vessel that can safely enter the port.',
        'loa'   => 'LOA (Length Overall): total length of the vessel.',
        'beam'  => 'Beam: maximum width of the vessel.',
    ];
    $text = $tips[strtolower($term)] ?? '';
    return ' <i class="bi bi-info-circle text-muted small" data-bs-toggle="tooltip" title="' . h($text) . '"></i>';
}
