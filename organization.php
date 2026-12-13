<?php
// organization.php?id=...: one organisation page.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$organization_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$organization = $organization_id ? opp_get_organization($organization_id) : null;
if ($organization === null || !opp_can_view_organization($viewer, $organization)) {
    show_error_page(404, 'This organisation is not available.');
}
$is_owner = (int) $organization['owner_user_id'] === $viewer_id;

$sql = OPP_SELECT . ' WHERE p.organization_id = ?';
if (!$is_owner) {
    $sql .= " AND p.status = 'open' AND p.starts_at > UTC_TIMESTAMP()";
}
$sql .= ' ORDER BY p.starts_at DESC, p.id DESC LIMIT 50';
$opportunities = identity_query($sql, [$organization_id])->fetchAll();

$completed = (int) identity_query(
    "SELECT COUNT(*) FROM opportunities WHERE organization_id = ? AND status = 'completed'",
    [$organization_id]
)->fetchColumn();
$followers = (int) identity_query(
    'SELECT COUNT(*) FROM organization_follows WHERE organization_id = ?',
    [$organization_id]
)->fetchColumn();
$is_following = (bool) identity_query(
    'SELECT 1 FROM organization_follows WHERE organization_id = ? AND user_id = ?',
    [$organization_id, $viewer_id]
)->fetchColumn();

$page_title = $organization['name'];
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<section class="card">
    <div class="profile-header">
        <span class="avatar avatar-large" aria-hidden="true"><?php echo e(user_initials($organization['name'])); ?></span>
        <div>
            <h1><?php echo e($organization['name']); ?></h1>
            <p class="muted"><?php echo e(OPP_ORG_TYPES[$organization['type']]); ?> &middot; <?php echo e($organization['location']); ?></p>
            <p class="row">
                <?php echo opp_status_badge($organization['status']); ?>
                <span class="small-text muted"><?php echo e((string) $followers); ?> followers &middot; <?php echo e((string) $completed); ?> completed activities</span>
            </p>
        </div>
    </div>
    <div class="profile-actions">
<?php if (!$is_owner && $organization['status'] === 'verified') : ?>
        <?php print_follow_button('organization', (int) $organization['id'], $is_following, $organization['name']); ?>
<?php endif; ?>
<?php if ($is_owner && $organization['status'] !== 'suspended') : ?>
        <a class="btn btn-secondary" href="<?php echo e(url('organization-edit.php?id=' . (int) $organization['id'])); ?>">Edit page</a>
<?php endif; ?>
<?php if ($is_owner && $organization['status'] === 'verified') : ?>
        <a class="btn btn-primary" href="<?php echo e(url('opportunity-edit.php?organization_id=' . (int) $organization['id'])); ?>">New activity</a>
<?php endif; ?>
    </div>
<?php if ($is_owner && $organization['status'] === 'pending') : ?>
    <p class="alert">A platform admin needs to verify this page before you can publish activities.</p>
<?php elseif ($is_owner && $organization['status'] === 'rejected') : ?>
    <p class="alert alert-error">This request was not approved. Edit the page and save it to send it again.</p>
<?php elseif ($is_owner && $organization['status'] === 'suspended') : ?>
    <p class="alert alert-error">This page is suspended and cannot be edited.</p>
<?php endif; ?>
</section>

<section class="card" aria-labelledby="about-heading">
    <h2 id="about-heading">About</h2>
    <p class="bio-text"><?php echo e($organization['description']); ?></p>
    <p class="muted small-text">Run by <a href="<?php echo e(url('profile.php?id=' . (int) $organization['owner_user_id'])); ?>"><?php echo e($organization['owner_name']); ?></a></p>
</section>

<section aria-labelledby="activities-heading">
    <h2 id="activities-heading"><?php echo $is_owner ? 'Your activities' : 'Upcoming activities'; ?></h2>
<?php if (!$opportunities) : ?>
    <div class="empty-state">No activities to show yet.</div>
<?php endif; ?>
    <div class="opp-list">
<?php foreach ($opportunities as $opportunity) : ?>
<?php opp_print_card($opportunity, null, $is_owner); ?>
<?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
