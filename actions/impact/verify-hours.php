<?php
// POST: application_id, decision (verify | reject), verified_minutes (needed for verify)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];
$application_id = impact_post_id('application_id');
$decision = clean_text($_POST['decision'] ?? '');

$found = identity_query('SELECT opportunity_id FROM applications WHERE id = ?', [$application_id])->fetch();
if (!$found) {
    show_error_page(404, 'This application is not available.');
}
$opportunity_id = (int) $found['opportunity_id'];

db()->beginTransaction();
$opportunity = impact_lock_owned_opportunity($opportunity_id, $user_id);
$application = identity_query(
    'SELECT user_id, status, hours_status, claimed_minutes FROM applications WHERE id = ? FOR UPDATE',
    [$application_id]
)->fetch();
$minutes = filter_var($_POST['verified_minutes'] ?? null, FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => (int) $application['claimed_minutes']]]);

$error = null;
if ((int) $application['user_id'] === $user_id) {
    $error = 'You cannot verify your own hours.';
} elseif ($opportunity['status'] !== 'completed' || $application['status'] !== 'attended'
    || $application['hours_status'] !== 'submitted') {
    $error = 'There is no claim waiting to be checked.';
} elseif (!in_array($decision, ['verify', 'reject'], true)) {
    $error = 'Unknown decision.';
} elseif ($decision === 'verify' && $minutes === false) {
    $error = 'Verified minutes must be between 1 and the number claimed.';
}

if ($error !== null) {
    db()->rollBack();
    flash('error', $error);
} else {
    if ($decision === 'verify') {
        identity_query(
            "UPDATE applications SET hours_status = 'verified', verified_minutes = ?, verified_by = ?, verified_at = UTC_TIMESTAMP() WHERE id = ?",
            [$minutes, $user_id, $application_id]
        );
    } else {
        identity_query(
            "UPDATE applications SET hours_status = 'rejected', verified_minutes = NULL, verified_by = NULL, verified_at = NULL WHERE id = ?",
            [$application_id]
        );
    }
    audit_log($user_id, 'hours_' . $decision, 'application', $application_id);
    db()->commit();
    flash('success', $decision === 'verify' ? 'Hours verified.' : 'Claim rejected.');
}
redirect('manage-impact.php?id=' . $opportunity_id);
