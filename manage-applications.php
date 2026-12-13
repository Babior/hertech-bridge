<?php
// manage-applications.php?id=...: the organiser accepts or rejects applications.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$opportunity_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$opportunity = $opportunity_id ? get_opportunity($opportunity_id) : null;
if ($opportunity === null || !can_manage_organization((int) $viewer['id'], (int) $opportunity['organization_id'])) {
    show_error_page(404, 'This activity is not available.');
}

$applications = identity_query(
    "SELECT a.id, a.status, a.created_at, a.user_id, u.full_name, u.headline, u.status AS user_status
     FROM applications a JOIN users u ON u.id = a.user_id
     WHERE a.opportunity_id = ?
     ORDER BY FIELD(a.status, 'pending', 'accepted', 'attended', 'no_show', 'rejected', 'withdrawn'), a.created_at, a.id",
    [$opportunity_id]
)->fetchAll();
$open = $opportunity['status'] === 'open' && !opp_has_started($opportunity);

$page_title = 'Applications';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="medium">
<a class="back-link" href="<?php echo e(url('opportunity.php?id=' . $opportunity_id)); ?>"><?php echo icon('back', 'icon icon-sm'); ?><?php echo e($opportunity['title']); ?></a>
<div class="page-head">
    <div>
        <h1>Applications</h1>
        <p class="muted"><?php echo e((string) (int) $opportunity['accepted_count']); ?> of <?php echo e((string) (int) $opportunity['capacity']); ?> places filled.</p>
    </div>
</div>

<section class="card">
<?php if (!$applications) : ?>
    <div class="empty-state">Nobody has applied yet.</div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($applications as $application) : ?>
        <li class="person-row">
            <?php echo avatar($application['full_name']); ?>
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $application['user_id'])); ?>"><?php echo e($application['full_name']); ?></a>
                <div class="muted small-text"><?php echo e($application['headline']); ?></div>
                <div class="muted small-text">Applied <?php echo e(format_display_date($application['created_at'])); ?></div>
            </div>
            <?php echo opp_status_badge($application['status']); ?>
<?php if ($open && $application['status'] === 'pending') : ?>
            <div class="person-actions">
<?php foreach (['accept' => ['Accept', 'btn-primary btn-sm'], 'reject' => ['Reject', 'btn-danger btn-sm']] as $decision => $button) : ?>
                <form method="post" action="<?php echo e(url('actions/opportunities/review-application.php')); ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="application_id" value="<?php echo e((string) (int) $application['id']); ?>">
                    <input type="hidden" name="decision" value="<?php echo e($decision); ?>">
                    <button type="submit" class="btn <?php echo e($button[1]); ?>"><?php echo e($button[0]); ?><span class="visually-hidden"> <?php echo e($application['full_name']); ?></span></button>
                </form>
<?php endforeach; ?>
            </div>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
