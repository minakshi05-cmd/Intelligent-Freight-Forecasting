<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $error = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (attempt_login($email, $password) === null) {
        $error = 'Invalid email or password.';   // same message for both cases on purpose
    } else {
        set_flash('success', 'Welcome back, ' . current_user()['name'] . '.');
        redirect('index.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | FreightPro</title>
    <meta name="description" content="Sign in to FreightPro - Intelligent Freight Chartering &amp; Cargo Procurement.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="fp-login-body">
<main class="fp-login-card">
    <div class="brand">
        <div class="fp-brand-icon"><i class="bi bi-compass"></i></div>
        <h1>FreightPro</h1>
        <p class="sub">Intelligent Freight Chartering &amp; Cargo Procurement</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= h($email) ?>" placeholder="you@company.com" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-fp w-100">Sign in</button>
    </form>
    <p class="text-center text-muted small mt-4 mb-0">FreightPro &copy; <?= date('Y') ?></p>
</main>
</body>
</html>
