<?php
// POST: organization_id, decision (verify | reject | suspend | restore)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$admin = require_role(['admin', 'super_admin']);
$organization_id = impact_post_id('organization_id');
$decision = clean_text($_POST['decision'] ?? '');

// Which status each decision may start from, and where it leads
$moves = [
    'verify'  => ['pending', 'verified'],
    'reject'  => ['pending', 'rejected'],
    'suspend' => ['verified', 'suspended'],
    'restore' => ['suspended', 'verified'],
];

db()->beginTransaction();
$organization = identity_query('SELECT status FROM organizations WHERE id = ? FOR UPDATE', [$organization_id])->fetch();
if (!$organization) {
    db()->rollBack();
    show_error_page(404, 'This organisation is not available.');
}
if (!isset($moves[$decision]) || $organization['status'] !== $moves[$decision][0]) {
    db()->rollBack();
    flash('error', 'That decision is not possible for this organisation now.');
} else {
    identity_query('UPDATE organizations SET status = ? WHERE id = ?', [$moves[$decision][1], $organization_id]);
    audit_log((int) $admin['id'], 'organization_' . $decision, 'organization', $organization_id);
    db()->commit();
    flash('success', 'Organisation is now ' . $moves[$decision][1] . '.');
}
redirect('admin.php');
