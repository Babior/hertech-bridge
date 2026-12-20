<?php
// POST: application_id, decision (attended | no_show)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$application_id = impact_post_id('application_id');
$decision = clean_text($_POST['decision'] ?? '');

$found = identity_query('SELECT opportunity_id FROM applications WHERE id = ?', [$application_id])->fetch();
if (!$found) {
    show_error_page(404, 'This application is not available.');
}
$opportunity_id = (int) $found['opportunity_id'];

db()->beginTransaction();
$opportunity = impact_lock_owned_opportunity($opportunity_id, (int) $user['id']);
$application = identity_query('SELECT status FROM applications WHERE id = ? FOR UPDATE', [$application_id])->fetch();

if (!in_array($decision, ['attended', 'no_show'], true) || $opportunity['status'] !== 'closed'
    || !opp_has_ended($opportunity) || $application['status'] !== 'accepted') {
    db()->rollBack();
    flash('error', 'Attendance can only be recorded for accepted volunteers after a closed activity has ended.');
} else {
    identity_query('UPDATE applications SET status = ? WHERE id = ?', [$decision, $application_id]);
    db()->commit();
    flash('success', 'Attendance saved.');
}
redirect('manage-impact.php?id=' . $opportunity_id);
