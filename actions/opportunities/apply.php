<?php
// POST: opportunity_id
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];
$opportunity_id = (int) filter_var($_POST['opportunity_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);

$pdo = db();
$pdo->beginTransaction();
$opportunity = opp_lock_opportunity($opportunity_id);
if ($opportunity === null || !can_view_opportunity($user, $opportunity)) {
    $pdo->rollBack();
    show_error_page(404, 'This activity is not available.');
}

$application = opp_get_application($opportunity_id, $user_id);
$error = null;
if ((int) $opportunity['owner_user_id'] === $user_id) {
    $error = 'You cannot apply to your own activity.';
} elseif ($opportunity['status'] !== 'open' || opp_has_started($opportunity)) {
    $error = 'Applications are closed for this activity.';
} elseif (opp_spots_left($opportunity) < 1) {
    $error = 'All volunteer places are filled.';
} elseif ($application !== null && $application['status'] !== 'withdrawn') {
    $error = 'You have already applied.';
}

if ($error !== null) {
    $pdo->rollBack();
    flash('error', $error);
} else {
    if ($application === null) {
        identity_query("INSERT INTO applications (opportunity_id, user_id, status) VALUES (?, ?, 'pending')", [$opportunity_id, $user_id]);
    } else {
        identity_query("UPDATE applications SET status = 'pending' WHERE id = ?", [(int) $application['id']]);
    }
    $pdo->commit();
    flash('success', 'Application sent. The organiser will decide.');
}
redirect('opportunity.php?id=' . $opportunity_id);
