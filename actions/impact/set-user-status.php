<?php
// POST: user_id, status (active | suspended)
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$admin = require_role(['admin', 'super_admin']);
$admin_id = (int) $admin['id'];
$user_id = impact_post_id('user_id');
$status = clean_text($_POST['status'] ?? '');

db()->beginTransaction();
// Lock the super admin rows first, so two changes at once cannot remove the last one
$supers = identity_query("SELECT id FROM users WHERE role = 'super_admin' AND status = 'active' FOR UPDATE")->fetchAll();
$target = identity_query('SELECT role, status FROM users WHERE id = ? FOR UPDATE', [$user_id])->fetch();
if (!$target) {
    db()->rollBack();
    show_error_page(404, 'This account is not available.');
}

$error = null;
if (!in_array($status, ['active', 'suspended'], true)) {
    $error = 'Unknown status.';
} elseif ($user_id === $admin_id) {
    $error = 'You cannot change your own account.';
} elseif ($admin['role'] !== 'super_admin' && $target['role'] !== 'member') {
    $error = 'Only a super admin can change a staff account.';
} elseif ($status === 'suspended' && $target['role'] === 'super_admin' && count($supers) <= 1) {
    $error = 'The last super admin cannot be suspended.';
}

if ($error !== null) {
    db()->rollBack();
    flash('error', $error);
} else {
    identity_query('UPDATE users SET status = ? WHERE id = ?', [$status, $user_id]);
    audit_log($admin_id, 'user_' . $status, 'user', $user_id);
    db()->commit();
    flash('success', $status === 'suspended' ? 'Account suspended.' : 'Account restored.');
}
redirect('admin.php');
