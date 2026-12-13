<?php
// POST: opportunity_id, phase (baseline | followup)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$opportunity_id = impact_post_id('opportunity_id');
$phase = clean_text($_POST['phase'] ?? '');

db()->beginTransaction();
$opportunity = impact_lock_owned_opportunity($opportunity_id, (int) $user['id']);
$exists = (bool) identity_query('SELECT 1 FROM survey_rounds WHERE opportunity_id = ? AND phase = ?', [$opportunity_id, $phase])->fetchColumn();

$window = null;
if ($phase === 'baseline' && in_array($opportunity['status'], ['open', 'closed'], true) && !opp_has_started($opportunity)) {
    $window = [gmdate('Y-m-d H:i:s'), $opportunity['starts_at']];
} elseif ($phase === 'followup' && $opportunity['status'] === 'completed') {
    $window = impact_followup_window($opportunity['ends_at']);
}

if ($window === null || $exists) {
    db()->rollBack();
    flash('error', $exists ? 'That survey already has a code.' : 'That survey cannot be created for this activity now.');
} else {
    $code = bin2hex(random_bytes(16));
    identity_query(
        'INSERT INTO survey_rounds (opportunity_id, phase, code_hash, opens_at, closes_at) VALUES (?, ?, ?, ?, ?)',
        [$opportunity_id, $phase, hash('sha256', $code), $window[0], $window[1]]
    );
    audit_log((int) $user['id'], 'survey_create', 'opportunity', $opportunity_id, 'phase=' . $phase);
    db()->commit();
    flash('success', 'Survey code (copy it now, it is shown only once): ' . $code);
}
redirect('manage-impact.php?id=' . $opportunity_id);
