<?php
// POST: opportunity_id, decision (publish | close | cancel)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$opportunity_id = (int) filter_var($_POST['opportunity_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'default' => 0]]);
$decision = clean_text($_POST['decision'] ?? '');

$pdo = db();
$pdo->beginTransaction();
$opportunity = opp_lock_opportunity($opportunity_id);
if ($opportunity === null || !can_manage_organization((int) $user['id'], (int) $opportunity['organization_id'])) {
    $pdo->rollBack();
    show_error_page(404, 'This activity is not available.');
}

$status = $opportunity['status'];
$error = null;
if ($decision === 'publish') {
    if ($status !== 'draft' || opp_has_started($opportunity)) {
        $error = 'Only a draft that starts in the future can be published.';
    } else {
        identity_query("UPDATE opportunities SET status = 'open' WHERE id = ?", [$opportunity_id]);
    }
} elseif ($decision === 'close') {
    if ($status !== 'open') {
        $error = 'Only an open activity can be closed.';
    } else {
        identity_query("UPDATE opportunities SET status = 'closed' WHERE id = ?", [$opportunity_id]);
        identity_query("UPDATE applications SET status = 'rejected' WHERE opportunity_id = ? AND status = 'pending'", [$opportunity_id]);
    }
} elseif ($decision === 'cancel') {
    $attended = (bool) identity_query(
        "SELECT 1 FROM applications WHERE opportunity_id = ? AND status IN ('attended', 'no_show') LIMIT 1",
        [$opportunity_id]
    )->fetchColumn();
    if (!in_array($status, ['draft', 'open', 'closed'], true) || $attended) {
        $error = 'This activity can no longer be cancelled.';
    } else {
        identity_query("UPDATE opportunities SET status = 'cancelled' WHERE id = ?", [$opportunity_id]);
        identity_query("UPDATE applications SET status = 'rejected' WHERE opportunity_id = ? AND status IN ('pending', 'accepted')", [$opportunity_id]);
    }
} else {
    $error = 'Unknown action.';
}

if ($error !== null) {
    $pdo->rollBack();
    flash('error', $error);
} else {
    audit_log((int) $user['id'], 'activity_' . $decision, 'opportunity', $opportunity_id);
    $pdo->commit();
    $done = ['publish' => 'published', 'close' => 'closed to new applications', 'cancel' => 'cancelled'];
    flash('success', 'The activity is now ' . $done[$decision] . '.');
}
redirect('opportunity.php?id=' . $opportunity_id);
