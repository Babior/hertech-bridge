<?php
// activity.php: a member's own applications and hours.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$impact = get_user_impact($viewer_id);
$rows = identity_query(
    'SELECT a.id, a.status, a.hours_status, a.claimed_minutes, a.verified_minutes,
            p.id AS opportunity_id, p.title, p.starts_at, p.ends_at, p.status AS opportunity_status,
            o.name AS organization_name
     FROM applications a
     JOIN opportunities p ON p.id = a.opportunity_id
     JOIN organizations o ON o.id = p.organization_id
     WHERE a.user_id = ?
     ORDER BY p.starts_at DESC, a.id DESC LIMIT 50',
    [$viewer_id]
)->fetchAll();

$page_title = 'My activity';
$active_nav = 'activity';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>My activity</h1>
        <p class="muted">Your applications and volunteer hours.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo e(url('discover.php')); ?>">Find opportunities</a>
</div>

<div class="stat-grid">
    <div class="card stat-card">
        <div class="stat-number"><?php echo e(impact_hours($impact['verified_minutes'])); ?></div>
        <div>Verified hours</div>
    </div>
    <div class="card stat-card">
        <div class="stat-number"><?php echo e((string) $impact['completed_activities']); ?></div>
        <div>Completed activities</div>
    </div>
</div>

<?php if (!$rows) : ?>
<div class="empty-state">You have not applied for anything yet.</div>
<?php endif; ?>

<?php foreach ($rows as $row) : ?>
<?php
    $upcoming = !opp_has_started($row) && $row['opportunity_status'] !== 'cancelled';
    $can_claim = $row['status'] === 'attended' && $row['opportunity_status'] === 'completed'
        && in_array($row['hours_status'], ['none', 'rejected'], true);
    $opportunity = get_opportunity((int) $row['opportunity_id']);
    $can_open = $opportunity !== null && can_view_opportunity($viewer, $opportunity);
?>
<article class="card impact-item">
    <div class="impact-item-head">
        <div>
<?php if ($can_open) : ?>
            <h2><a href="<?php echo e(url('opportunity.php?id=' . (int) $row['opportunity_id'])); ?>"><?php echo e($row['title']); ?></a></h2>
<?php else : ?>
            <h2><?php echo e($row['title']); ?></h2>
<?php endif; ?>
            <p class="muted small-text"><?php echo e($row['organization_name']); ?> &middot; <?php echo e(opp_format_when($row)); ?></p>
        </div>
        <?php echo opp_status_badge($row['status']); ?>
    </div>
<?php if ($row['hours_status'] === 'verified') : ?>
    <p><?php echo e(impact_hours((int) $row['verified_minutes'])); ?> hours verified.</p>
<?php elseif ($row['hours_status'] === 'submitted') : ?>
    <p>You claimed <?php echo e((string) (int) $row['claimed_minutes']); ?> minutes. Waiting for the organiser to check.</p>
<?php elseif ($row['hours_status'] === 'rejected') : ?>
    <p>Your last claim was not approved. You can send it again.</p>
<?php endif; ?>
<?php if ($can_claim) : ?>
    <form class="impact-inline-form" method="post" action="<?php echo e(url('actions/impact/claim-hours.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="application_id" value="<?php echo e((string) (int) $row['id']); ?>">
        <label for="minutes-<?php echo (int) $row['id']; ?>">Minutes you volunteered</label>
        <input type="number" id="minutes-<?php echo (int) $row['id']; ?>" name="claimed_minutes" min="1" max="<?php echo impact_duration_minutes($row); ?>" value="<?php echo impact_duration_minutes($row); ?>" required>
        <button type="submit" class="btn btn-primary">Claim hours</button>
    </form>
<?php endif; ?>
<?php if ($upcoming && in_array($row['status'], ['pending', 'accepted'], true)) : ?>
    <form method="post" action="<?php echo e(url('actions/opportunities/withdraw.php')); ?>" data-confirm="Withdraw your application?">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="application_id" value="<?php echo e((string) (int) $row['id']); ?>">
        <button type="submit" class="btn btn-danger">Withdraw</button>
    </form>
<?php endif; ?>
</article>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
