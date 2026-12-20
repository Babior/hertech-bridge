<?php
// POST: application_id, decision (accept | reject)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$application_id = (int) filter_var($_POST['application_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);
$decision = clean_text($_POST['decision'] ?? '');

$found = identity_query('SELECT opportunity_id FROM applications WHERE id = ?', [$application_id])->fetch();
if (!$found) {
    show_error_page(404, 'This application is not available.');
}
$opportunity_id = (int) $found['opportunity_id'];

$pdo = db();
$pdo->beginTransaction();
// Lock the activity first, so two organisers' clicks cannot both take the last place
$opportunity = opp_lock_opportunity($opportunity_id);
if (!can_manage_organization((int) $user['id'], (int) $opportunity['organization_id'])) {
    $pdo->rollBack();
    show_error_page(404, 'This application is not available.');
}
$application = identity_query(
    'SELECT a.status, a.user_id, u.status AS user_status, u.account_type
     FROM applications a JOIN users u ON u.id = a.user_id WHERE a.id = ? FOR UPDATE',
    [$application_id]
)->fetch();

$error = null;
if (!in_array($decision, ['accept', 'reject'], true)) {
    $error = 'Unknown decision.';
} elseif ($application['status'] !== 'pending') {
    $error = 'This application has already been handled.';
} elseif ($opportunity['status'] !== 'open' || opp_has_started($opportunity)) {
    $error = 'Applications can only be handled while the activity is open and has not started.';
} elseif ($decision === 'accept') {
    if ($application['user_status'] !== 'active' || $application['account_type'] !== 'adult'
        || is_blocked((int) $user['id'], (int) $application['user_id'])) {
        $error = 'This member cannot be accepted.';
    } elseif (opp_spots_left($opportunity) < 1) {
        $error = 'All volunteer places are already filled.';
    }
}

if ($error !== null) {
    $pdo->rollBack();
    flash('error', $error);
} else {
    identity_query('UPDATE applications SET status = ? WHERE id = ?', [$decision === 'accept' ? 'accepted' : 'rejected', $application_id]);
    $pdo->commit();
    flash('success', $decision === 'accept' ? 'Volunteer accepted.' : 'Application rejected.');
}
redirect('manage-applications.php?id=' . $opportunity_id);
