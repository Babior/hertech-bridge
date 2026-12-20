<?php
// POST: opportunity_id, actual_participants, actual_girls
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$opportunity_id = impact_post_id('opportunity_id');
$range = ['options' => ['min_range' => 0, 'max_range' => 100000]];
$participants = filter_var($_POST['actual_participants'] ?? null, FILTER_VALIDATE_INT, $range);
$girls = filter_var($_POST['actual_girls'] ?? null, FILTER_VALIDATE_INT, $range);

db()->beginTransaction();
$opportunity = impact_lock_owned_opportunity($opportunity_id, (int) $user['id']);
$unresolved = (int) identity_query(
    "SELECT COUNT(*) FROM applications WHERE opportunity_id = ? AND status = 'accepted'",
    [$opportunity_id]
)->fetchColumn();

$error = null;
if ($opportunity['status'] !== 'closed' || !opp_has_ended($opportunity)) {
    $error = 'Only a closed activity that has ended can be completed.';
} elseif ($unresolved > 0) {
    $error = 'Record attendance for every accepted volunteer first.';
} elseif ($participants === false || $girls === false) {
    $error = 'Enter whole numbers of 0 or more.';
} elseif ($girls > $participants) {
    $error = 'The number of girls cannot be more than the number of people.';
}

if ($error !== null) {
    db()->rollBack();
    flash('error', $error);
} else {
    identity_query(
        "UPDATE opportunities SET status = 'completed', actual_participants = ?, actual_girls = ? WHERE id = ?",
        [$participants, $girls, $opportunity_id]
    );
    audit_log((int) $user['id'], 'activity_complete', 'opportunity', $opportunity_id);
    db()->commit();
    flash('success', 'Activity completed. Volunteers can now claim their hours.');
}
redirect('manage-impact.php?id=' . $opportunity_id);
