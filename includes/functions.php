<?php
// includes/functions.php
// The shared helper functions from the master guide, section 06.
// Ronald owns this file. Everyone else calls these functions and never redefines them.

// ---------------------------------------------------------------
// Basics
// ---------------------------------------------------------------

// Returns the one database connection that bootstrap.php made
function db(): PDO
{
    global $pdo;
    return $pdo;
}

// Makes text safe to print inside HTML. Use it on every value you echo.
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Builds a link inside the app. Pass a fixed path such as 'profile.php?id=3'
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Sends the visitor to another page of our app and stops the script
function redirect(string $path): void
{
    // Only fixed local paths are allowed (no http://, no //, no line breaks)
    if (strpos($path, '://') !== false || strpos($path, '//') === 0 || preg_match('/[\r\n]/', $path)) {
        $path = '';
    }
    header('Location: ' . url($path), true, 303);
    exit;
}

// ---------------------------------------------------------------
// Error page (extra helper, not in the master list: see README)
// ---------------------------------------------------------------

// Shows a simple page with the right status code (403, 404, 405) and stops
function show_error_page(int $status, string $message): void
{
    $titles = [403 => 'Not allowed', 404 => 'Page not found', 405 => 'Method not allowed'];
    http_response_code($status);
    if ($status === 405) {
        header('Allow: POST');
    }
    $page_title = $titles[$status] ?? 'Error';
    $active_nav = '';
    $error_message = $message;
    require __DIR__ . '/header.php';
    echo '<section class="card narrow error-page">';
    echo '<h1>' . e($page_title) . '</h1>';
    echo '<p>' . e($error_message) . '</p>';
    echo '<p><a class="btn btn-primary" href="' . e(url('index.php')) . '">Back to the home page</a></p>';
    echo '</section>';
    require __DIR__ . '/footer.php';
    exit;
}

// ---------------------------------------------------------------
// Logged-in user and guards
// ---------------------------------------------------------------

// Finds the active user for this session. It asks the database every time,
// so a suspended account is logged out on its very next request.
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    // password_hash is left out on purpose so nobody can print it by mistake
    $statement = db()->prepare(
        'SELECT id, full_name, email, birth_date, account_type, role, status, headline, bio,
                skills, affiliation, location, terms_accepted_at, created_at, updated_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $statement->execute([(int) $_SESSION['user_id']]);
    $user = $statement->fetch();

    if (!$user || $user['status'] !== 'active') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

// Returns the logged-in user, or sends a guest to the login page
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('error', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

// Adults only. A youth account gets 403.
function require_adult(): array
{
    $user = require_login();
    if ($user['account_type'] !== 'adult') {
        show_error_page(403, 'This page is only for adult members.');
    }
    return $user;
}

// Adult with one of the listed global roles. There is no "higher role" shortcut.
function require_role(array $roles): array
{
    $user = require_adult();
    if (!in_array($user['role'], $roles, true)) {
        show_error_page(403, 'You do not have permission to open this page.');
    }
    return $user;
}

// Actions only accept POST requests
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        show_error_page(405, 'This address only accepts form submissions.');
    }
}

// ---------------------------------------------------------------
// CSRF token (stops other websites from submitting our forms)
// ---------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $saved = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sent) || !is_string($saved) || $saved === '' || !hash_equals($saved, $sent)) {
        show_error_page(403, 'Your form expired or was not valid. Please go back, refresh the page and try again.');
    }
}

// ---------------------------------------------------------------
// One-time messages after a redirect
// ---------------------------------------------------------------

function flash(string $type, string $message): void
{
    if ($type !== 'success' && $type !== 'error') {
        $type = 'error';
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $message;
}

// ---------------------------------------------------------------
// Blocking and visibility
// ---------------------------------------------------------------

// True if either person has blocked the other
function is_blocked(int $a, int $b): bool
{
    if ($a === $b) {
        return false;
    }
    $statement = db()->prepare(
        'SELECT 1 FROM blocks
         WHERE (blocker_id = ? AND blocked_id = ?) OR (blocker_id = ? AND blocked_id = ?)
         LIMIT 1'
    );
    $statement->execute([$a, $b, $b, $a]);
    return (bool) $statement->fetchColumn();
}

// Can $viewer open the profile of $target? Both rows come from the users table.
function can_view_profile(array $viewer, array $target): bool
{
    if ($viewer['status'] !== 'active' || $target['status'] !== 'active') {
        return false;
    }
    // Everybody may open their own profile (a youth sees only name and initials)
    if ((int) $viewer['id'] === (int) $target['id']) {
        return true;
    }
    // Other profiles: adults only, and nobody in a block pair
    if ($viewer['account_type'] !== 'adult' || $target['account_type'] !== 'adult') {
        return false;
    }
    return !is_blocked((int) $viewer['id'], (int) $target['id']);
}

// True only for the active adult owner of a verified organization.
// Being an admin does not give this right.
function can_manage_organization(int $user_id, int $organization_id): bool
{
    $statement = db()->prepare(
        "SELECT 1
         FROM organizations o
         JOIN users u ON u.id = o.owner_user_id
         WHERE o.id = ? AND o.owner_user_id = ? AND o.status = 'verified'
           AND u.status = 'active' AND u.account_type = 'adult'
         LIMIT 1"
    );
    $statement->execute([$organization_id, $user_id]);
    return (bool) $statement->fetchColumn();
}

// ---------------------------------------------------------------
// Audit log
// ---------------------------------------------------------------

// Writes one row to audit_logs. The caller should run it inside the same
// transaction as the change it records. Never put passwords or private text in $details.
function audit_log(int $actor_id, string $action, string $target_type, int $target_id, string $details = ''): void
{
    $statement = db()->prepare(
        'INSERT INTO audit_logs (actor_user_id, action, target_type, target_id, details)
         VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $actor_id,
        mb_substr($action, 0, 50),
        mb_substr($target_type, 0, 30),
        $target_id,
        mb_substr($details, 0, 500),
    ]);
}

// ---------------------------------------------------------------
// Small display helpers (extra, see README)
// ---------------------------------------------------------------

// Two capital letters from a name, used instead of profile photos
function user_initials(?string $name): string
{
    $words = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) {
        return '?';
    }
    $first = mb_strtoupper(mb_substr($words[0], 0, 1));
    $last = count($words) > 1 ? mb_strtoupper(mb_substr($words[count($words) - 1], 0, 1)) : '';
    return $first . $last;
}

// Turns a stored UTC date such as 2026-12-06 14:30:00 into "6 Dec 2026, 14:30"
function format_display_date(?string $date_time): string
{
    if ($date_time === null || $date_time === '') {
        return '';
    }
    $date = date_create($date_time, new DateTimeZone('UTC'));
    return $date ? $date->format('j M Y, H:i') : '';
}
