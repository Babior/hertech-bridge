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
// Visitors see the next one first; the owner sees the newest first
$sql .= ' ORDER BY p.starts_at ' . ($is_owner ? 'DESC' : 'ASC') . ', p.id LIMIT 50';
$opportunities = identity_query($sql, [$organization_id])->fetchAll();

// What this organisation has achieved so far (group totals only)
$results = identity_query(
    "SELECT COUNT(*) AS completed, COALESCE(SUM(actual_participants), 0) AS people, COALESCE(SUM(actual_girls), 0) AS girls
     FROM opportunities WHERE organization_id = ? AND status = 'completed'",
    [$organization_id]
)->fetch();
$minutes = (int) identity_query(
    "SELECT COALESCE(SUM(a.verified_minutes), 0)
     FROM applications a JOIN opportunities p ON p.id = a.opportunity_id
     WHERE p.organization_id = ? AND p.status = 'completed' AND a.status = 'attended' AND a.hours_status = 'verified'",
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
<a class="back-link" href="<?php echo e(url('organizations.php')); ?>"><?php echo icon('back', 'icon icon-sm'); ?>Organisations</a>

<section class="card org-header">
    <div class="org-cover"><?php echo cover_art((int) $organization['id']); ?></div>
    <div class="org-head">
        <?php echo avatar($organization['name'], 'avatar-xl avatar-square'); ?>
        <div class="org-head-text">
            <h1><?php echo e($organization['name']); ?><?php echo $organization['status'] === 'verified' ? verified_mark() : ''; ?></h1>
            <p class="muted"><?php echo e(OPP_ORG_TYPES[$organization['type']]); ?> &middot; <?php echo e($organization['location']); ?> &middot; <?php echo e($followers . ($followers === 1 ? ' follower' : ' followers')); ?></p>
<?php if ($organization['status'] !== 'verified') : ?>
            <p><?php echo opp_status_badge($organization['status']); ?></p>
<?php endif; ?>
        </div>
        <div class="org-head-actions">
<?php if (!$is_owner && $organization['status'] === 'verified') : ?>
            <?php print_follow_button('organization', (int) $organization['id'], $is_following, $organization['name']); ?>
<?php endif; ?>
<?php if ($is_owner && $organization['status'] !== 'suspended') : ?>
            <a class="btn btn-secondary" href="<?php echo e(url('organization-edit.php?id=' . (int) $organization['id'])); ?>"><?php echo icon('edit'); ?>Edit page</a>
<?php endif; ?>
<?php if ($is_owner && $organization['status'] === 'verified') : ?>
            <a class="btn btn-primary" href="<?php echo e(url('opportunity-edit.php?organization_id=' . (int) $organization['id'])); ?>"><?php echo icon('plus'); ?>New activity</a>
<?php endif; ?>
        </div>
    </div>
<?php if ($is_owner && $organization['status'] === 'pending') : ?>
    <p class="alert org-note">A platform admin needs to verify this page before you can publish activities.</p>
<?php elseif ($is_owner && $organization['status'] === 'rejected') : ?>
    <p class="alert alert-error org-note">This request was not approved. Edit the page and save it to send it again.</p>
<?php elseif ($is_owner && $organization['status'] === 'suspended') : ?>
    <p class="alert alert-error org-note">This page is suspended and cannot be edited.</p>
<?php endif; ?>
</section>

<div class="split">
    <section aria-labelledby="activities-heading">
        <div class="section-title"><h2 id="activities-heading"><?php echo $is_owner ? 'Your activities' : 'Upcoming activities'; ?></h2></div>
<?php if (!$opportunities) : ?>
        <?php echo empty_state('calendar', 'No activities to show yet', $is_owner ? 'Use "New activity" when you are ready.' : 'Follow this organisation to hear about the next one.'); ?>
<?php endif; ?>
        <div class="opp-list">
<?php foreach ($opportunities as $opportunity) : ?>
<?php opp_print_card($opportunity, null, $is_owner); ?>
<?php endforeach; ?>
        </div>
    </section>

    <aside aria-label="About this organisation">
        <section class="card" aria-labelledby="about-heading">
            <div class="card-head"><h2 id="about-heading">About</h2></div>
            <p class="bio-text"><?php echo e($organization['description']); ?></p>
            <div class="row">
                <?php echo avatar($organization['owner_name'], 'avatar-sm'); ?>
                <p class="small-text muted">Run by <a href="<?php echo e(url('profile.php?id=' . (int) $organization['owner_user_id'])); ?>"><?php echo e($organization['owner_name']); ?></a></p>
            </div>
        </section>

        <section class="card" aria-labelledby="results-heading">
            <div class="card-head"><h2 id="results-heading">Results so far</h2></div>
            <dl class="figure-list">
                <div><dt>Activities completed</dt><dd><?php echo (int) $results['completed']; ?></dd></div>
                <div><dt>Verified volunteer hours</dt><dd><?php echo e(impact_hours($minutes)); ?></dd></div>
                <div><dt>Attendances</dt><dd><?php echo (int) $results['people']; ?></dd></div>
                <div><dt>Of whom girls</dt><dd><?php echo (int) $results['girls']; ?></dd></div>
            </dl>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
