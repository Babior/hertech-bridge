<?php
// actions/identity/login.php
// POST fields: email, password, csrf_token
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();

if (current_user() !== null) {
    redirect('feed.php');
}

// ---- Throttle: at most 5 failed attempts in 15 minutes (kept in the session, demo only) ----
$window_seconds = 15 * 60;
$max_failures = 5;
$now = time();

$failures = [];
foreach (($_SESSION['login_failures'] ?? []) as $when) {
    if (is_int($when) && $now - $when < $window_seconds) {
        $failures[] = $when;
    }
}
$_SESSION['login_failures'] = $failures;

if (count($failures) >= $max_failures) {
    flash('error', 'Too many failed log in attempts. Please wait 15 minutes and try again.');
    redirect('login.php');
}

// ---- Check the email and password ----
$email = strtolower(clean_text($_POST['email'] ?? ''));
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

$user = ($email !== '' && strlen($email) <= 254) ? find_user_for_login($email) : null;

// If the email is unknown we still run password_verify on a dummy hash,
// so a wrong email and a wrong password take about the same time.
$dummy_hash = '$2y$12$NKTUtppPeNYC557dK.EqOusOwUDIzJULdNiER6.BgeaA.mr6mIP0O';
$hash = $user !== null ? $user['password_hash'] : $dummy_hash;
$password_ok = password_verify($password, $hash);

if ($user === null || !$password_ok) {
    $_SESSION['login_failures'][] = $now;
    flash_error_with_input('Invalid email or password.', ['email' => $email]);
    redirect('login.php');
}

// Right password, but the account is suspended
if ($user['status'] !== 'active') {
    flash('error', 'This account has been suspended. Please contact the HerTech Bridge team.');
    redirect('login.php');
}

// ---- Success: new session id and new CSRF token, then remember only the user id ----
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['user_id'] = (int) $user['id'];
unset($_SESSION['login_failures']);

flash('success', 'Welcome back!');
redirect('feed.php');
