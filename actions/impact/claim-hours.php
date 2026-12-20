<?php
// POST: application_id, claimed_minutes
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$application_id = impact_post_id('application_id');

$found = identity_query('SELECT opportunity_id FROM applications WHERE id = ? AND user_id = ?', [$application_id, (int) $user['id']])->fetch();
if (!$found) {
    show_error_page(404, 'This application is not available.');
}

db()->beginTransaction();
$opportunity = opp_lock_opportunity((int) $found['opportunity_id']);
$application = identity_query('SELECT status, hours_status FROM applications WHERE id = ? FOR UPDATE', [$application_id])->fetch();
$minutes = filter_var($_POST['claimed_minutes'] ?? null, FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => impact_duration_minutes($opportunity)]]);

if ($application['status'] !== 'attended' || $opportunity['status'] !== 'completed'
    || !in_array($application['hours_status'], ['none', 'rejected'], true)) {
    db()->rollBack();
    flash('error', 'Hours cannot be claimed for this activity now.');
} elseif ($minutes === false) {
    db()->rollBack();
    flash('error', 'Enter between 1 and ' . impact_duration_minutes($opportunity) . ' minutes.');
} else {
    identity_query("UPDATE applications SET claimed_minutes = ?, hours_status = 'submitted' WHERE id = ?", [$minutes, $application_id]);
    db()->commit();
    flash('success', 'Claim sent to the organiser.');
}
redirect('activity.php');
