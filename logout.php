<?php
// logout.php: POST only. A normal link (GET) must never log anybody out.
require_once __DIR__ . '/includes/bootstrap.php';

require_post();
verify_csrf();

// Empty the session, remove the cookie and destroy the session on the server
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 3600,
        'path'     => $cookie['path'],
        'domain'   => $cookie['domain'],
        'secure'   => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'],
    ]);
}
session_destroy();

// Start a fresh session just to carry the "logged out" message to the login page
session_start();
flash('success', 'You have been logged out.');
redirect('login.php');
