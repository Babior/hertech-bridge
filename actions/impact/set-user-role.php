<?php
// POST: user_id, role. Super admin only.
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$admin = require_role(['super_admin']);
$admin_id = (int) $admin['id'];
$user_id = impact_post_id('user_id');
$role = clean_text($_POST['role'] ?? '');

db()->beginTransaction();
$supers = identity_query("SELECT id FROM users WHERE role = 'super_admin' AND status = 'active' FOR UPDATE")->fetchAll();
$target = identity_query('SELECT role, status, account_type FROM users WHERE id = ? FOR UPDATE', [$user_id])->fetch();
if (!$target) {
    db()->rollBack();
    show_error_page(404, 'This account is not available.');
}

$error = null;
if (!in_array($role, ['member', 'moderator', 'admin', 'super_admin'], true)) {
    $error = 'Unknown role.';
} elseif ($user_id === $admin_id) {
    $error = 'You cannot change your own role.';
} elseif ($target['account_type'] !== 'adult' || $target['status'] !== 'active') {
    $error = 'Roles can only be given to active adult accounts.';
} elseif ($target['role'] === 'super_admin' && $role !== 'super_admin' && count($supers) <= 1) {
    $error = 'The last super admin cannot be changed.';
}

if ($error !== null) {
    db()->rollBack();
    flash('error', $error);
} else {
    identity_query('UPDATE users SET role = ? WHERE id = ?', [$role, $user_id]);
    audit_log($admin_id, 'user_role', 'user', $user_id, 'from=' . $target['role'] . ' to=' . $role);
    db()->commit();
    flash('success', 'Role updated.');
}
redirect('admin.php');
