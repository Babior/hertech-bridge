<?php
// admin.php: verify organisations, manage accounts and close escalated account reports.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_role(['admin', 'super_admin']);
$viewer_id = (int) $viewer['id'];
$is_super = $viewer['role'] === 'super_admin';
$query = mb_substr(clean_text($_GET['q'] ?? ''), 0, 100);

$organizations = identity_query(
    "SELECT o.id, o.name, o.type, o.location, o.status, u.full_name AS owner_name
     FROM organizations o JOIN users u ON u.id = o.owner_user_id
     ORDER BY FIELD(o.status, 'pending', 'verified', 'suspended', 'rejected'), o.created_at DESC, o.id DESC LIMIT 50"
)->fetchAll();

$sql = 'SELECT id, full_name, email, role, status, account_type FROM users';
$params = [];
if ($query !== '') {
    $sql .= " WHERE full_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!'";
    $params = [search_pattern($query), search_pattern($query)];
}
$users = identity_query($sql . ' ORDER BY created_at DESC, id DESC LIMIT 50', $params)->fetchAll();

$reports = identity_query(
    "SELECT r.id, r.reason, r.details, r.created_at, u.id AS user_id, u.full_name
     FROM reports r JOIN users u ON u.id = r.target_id
     WHERE r.target_type = 'user' AND r.status = 'escalated'
     ORDER BY r.created_at DESC, r.id DESC LIMIT 50"
)->fetchAll();

$counts = identity_query(
    "SELECT (SELECT COUNT(*) FROM users WHERE status = 'active') AS members,
            (SELECT COUNT(*) FROM organizations WHERE status = 'pending') AS pending,
            (SELECT COUNT(*) FROM reports WHERE status IN ('open', 'escalated')) AS reports"
)->fetch();

$page_title = 'Admin';
$active_nav = 'admin';
require __DIR__ . '/includes/header.php';

// One small POST form with a single button
function admin_button(string $action, array $fields, string $label, string $class, string $context): void
{
    ?>
    <form method="post" action="<?php echo e(url('actions/impact/' . $action)); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
<?php foreach ($fields as $name => $value) : ?>
        <input type="hidden" name="<?php echo e($name); ?>" value="<?php echo e((string) $value); ?>">
<?php endforeach; ?>
        <button type="submit" class="btn <?php echo e($class); ?>"><?php echo e($label); ?><span class="visually-hidden"> <?php echo e($context); ?></span></button>
    </form>
    <?php
}
?>
<div class="page-head">
    <div>
        <h1>Administration</h1>
        <p class="muted">Every decision here is written to the audit log.</p>
    </div>
</div>

<div class="stat-grid">
    <div class="card stat-card"><div class="stat-number"><?php echo e((string) $counts['members']); ?></div><div>Active accounts</div></div>
    <div class="card stat-card"><div class="stat-number"><?php echo e((string) $counts['pending']); ?></div><div>Organisations waiting</div></div>
    <div class="card stat-card"><div class="stat-number"><?php echo e((string) $counts['reports']); ?></div><div>Reports to handle</div></div>
</div>

<section class="card" aria-labelledby="orgs-heading">
    <h2 id="orgs-heading">Organisations</h2>
<?php if (!$organizations) : ?>
    <div class="empty-state">No organisations yet.</div>
<?php endif; ?>
    <ul class="person-list">
<?php foreach ($organizations as $organization) : ?>
        <li class="person-row">
            <div class="person-info">
                <strong><?php echo e($organization['name']); ?></strong>
                <div class="muted small-text"><?php echo e(OPP_ORG_TYPES[$organization['type']]); ?> &middot; <?php echo e($organization['location']); ?> &middot; owner <?php echo e($organization['owner_name']); ?></div>
            </div>
            <?php echo opp_status_badge($organization['status']); ?>
            <div class="person-actions">
<?php
    $choices = [
        'pending'   => [['verify', 'Verify', 'btn-primary'], ['reject', 'Reject', 'btn-danger']],
        'verified'  => [['suspend', 'Suspend', 'btn-danger']],
        'suspended' => [['restore', 'Restore', 'btn-secondary']],
        'rejected'  => [],
    ][$organization['status']];
    foreach ($choices as [$decision, $label, $class]) {
        admin_button('review-organization.php', ['organization_id' => (int) $organization['id'], 'decision' => $decision], $label, $class, $organization['name']);
    }
?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
</section>

<section class="card" aria-labelledby="reports-heading">
    <h2 id="reports-heading">Escalated account reports</h2>
<?php if (!$reports) : ?>
    <div class="empty-state">Nothing has been escalated.</div>
<?php endif; ?>
    <ul class="person-list">
<?php foreach ($reports as $report) : ?>
        <li class="person-row">
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $report['user_id'])); ?>"><?php echo e($report['full_name']); ?></a>
                <div class="muted small-text"><?php echo e(ucfirst(str_replace('_', ' ', $report['reason']))); ?> &middot; <?php echo e(format_display_date($report['created_at'])); ?></div>
                <div class="small-text"><?php echo e($report['details']); ?></div>
            </div>
            <div class="person-actions">
<?php
    admin_button('resolve-account-report.php', ['report_id' => (int) $report['id'], 'decision' => 'resolve'], 'Mark resolved', 'btn-primary', $report['full_name']);
    admin_button('resolve-account-report.php', ['report_id' => (int) $report['id'], 'decision' => 'dismiss'], 'Dismiss', 'btn-secondary', $report['full_name']);
?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
</section>

<section class="card" aria-labelledby="users-heading">
    <h2 id="users-heading">Accounts</h2>
    <form class="search-form" method="get" action="<?php echo e(url('admin.php')); ?>" role="search">
        <div class="form-group">
            <label for="q">Search name or email</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
    <ul class="person-list">
<?php foreach ($users as $user) : ?>
<?php
    $user_id = (int) $user['id'];
    $can_change_status = $user_id !== $viewer_id && ($is_super || $user['role'] === 'member');
?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($user['full_name'])); ?></span>
            <div class="person-info">
                <strong><?php echo e($user['full_name']); ?></strong>
                <div class="muted small-text"><?php echo e($user['email']); ?> &middot; <?php echo e(str_replace('_', ' ', $user['role'])); ?> &middot; <?php echo e($user['account_type']); ?></div>
            </div>
            <?php echo opp_status_badge($user['status']); ?>
            <div class="person-actions">
<?php
    if ($can_change_status) {
        $to = $user['status'] === 'active' ? 'suspended' : 'active';
        admin_button('set-user-status.php', ['user_id' => $user_id, 'status' => $to],
            $to === 'suspended' ? 'Suspend' : 'Restore', $to === 'suspended' ? 'btn-danger' : 'btn-secondary', $user['full_name']);
    }
?>
<?php if ($is_super && $user_id !== $viewer_id && $user['account_type'] === 'adult' && $user['status'] === 'active') : ?>
                <form class="impact-inline-form" method="post" action="<?php echo e(url('actions/impact/set-user-role.php')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="user_id" value="<?php echo e((string) $user_id); ?>">
                    <label class="visually-hidden" for="role-<?php echo $user_id; ?>">Role for <?php echo e($user['full_name']); ?></label>
                    <select id="role-<?php echo $user_id; ?>" name="role">
<?php foreach (['member', 'moderator', 'admin', 'super_admin'] as $role) : ?>
                        <option value="<?php echo e($role); ?>"<?php echo $user['role'] === $role ? ' selected' : ''; ?>><?php echo e(ucfirst(str_replace('_', ' ', $role))); ?></option>
<?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-secondary">Set role</button>
                </form>
<?php endif; ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
