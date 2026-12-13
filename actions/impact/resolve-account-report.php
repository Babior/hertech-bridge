<?php
// POST: report_id, decision (dismiss | resolve). Only for escalated reports about an account.
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$admin = require_role(['admin', 'super_admin']);
$report_id = impact_post_id('report_id');
$decision = clean_text($_POST['decision'] ?? '');

db()->beginTransaction();
$report = identity_query('SELECT target_type, target_id, status FROM reports WHERE id = ? FOR UPDATE', [$report_id])->fetch();
if (!$report) {
    db()->rollBack();
    show_error_page(404, 'This report is not available.');
}
if (!in_array($decision, ['dismiss', 'resolve'], true) || $report['target_type'] !== 'user' || $report['status'] !== 'escalated') {
    db()->rollBack();
    flash('error', 'That report cannot be closed here.');
} else {
    identity_query(
        'UPDATE reports SET status = ?, resolved_by = ?, resolved_at = UTC_TIMESTAMP() WHERE id = ?',
        [$decision === 'dismiss' ? 'dismissed' : 'resolved', (int) $admin['id'], $report_id]
    );
    audit_log((int) $admin['id'], 'account_report_' . $decision, 'report', $report_id, 'user=' . (int) $report['target_id']);
    db()->commit();
    flash('success', 'Report closed.');
}
redirect('admin.php');
