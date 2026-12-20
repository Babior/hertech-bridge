<?php
// POST: application_id
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$application_id = (int) filter_var($_POST['application_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);

$found = identity_query('SELECT opportunity_id FROM applications WHERE id = ? AND user_id = ?', [$application_id, (int) $user['id']])->fetch();
if (!$found) {
    show_error_page(404, 'This application is not available.');
}

$pdo = db();
$pdo->beginTransaction();
$opportunity = opp_lock_opportunity((int) $found['opportunity_id']);
$application = identity_query('SELECT status FROM applications WHERE id = ? FOR UPDATE', [$application_id])->fetch();

if (!in_array($application['status'], ['pending', 'accepted'], true) || opp_has_started($opportunity)
    || in_array($opportunity['status'], ['completed', 'cancelled'], true)) {
    $pdo->rollBack();
    flash('error', 'This application can no longer be withdrawn.');
} else {
    identity_query("UPDATE applications SET status = 'withdrawn' WHERE id = ?", [$application_id]);
    $pdo->commit();
    flash('success', 'Your application was withdrawn.');
}
redirect('activity.php');
