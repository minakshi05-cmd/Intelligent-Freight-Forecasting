<?php
/**
 * Session-based authentication helpers.
 * Include this file at the top of every page / endpoint.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    session_name('freightpro_session');
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user']);
}

/** Currently logged-in user (id, name, email, role) or null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Pages: send visitors to the login page. API endpoints: answer with 401 JSON. */
function require_login(): void
{
    if (is_logged_in()) {
        return;
    }
    if (defined('FP_API')) {
        json_response(['ok' => false, 'error' => 'Please log in first.'], 401);
    }
    redirect('login.php');
}

/** Check email + password; returns the user row or null. */
function attempt_login(string $email, string $password): ?array
{
    $stmt = db()->prepare('SELECT id, name, email, password, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        return null;
    }
    session_regenerate_id(true);   // prevent session fixation
    unset($user['password']);      // never keep the hash in the session
    $_SESSION['user'] = $user;
    return $user;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}
