<?php
// opportunity.php?id=...: details of one activity, with apply or owner tools.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$opportunity_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$opportunity = $opportunity_id ? get_opportunity($opportunity_id) : null;
if ($opportunity === null || !can_view_opportunity($viewer, $opportunity)) {
    show_error_page(404, 'This activity is not available.');
}

$is_owner = (int) $opportunity['owner_user_id'] === $viewer_id;
$can_manage = $is_owner && can_manage_organization($viewer_id, (int) $opportunity['organization_id']);
$application = $is_owner ? null : opp_get_application($opportunity_id, $viewer_id);
$started = opp_has_started($opportunity);
$status = $opportunity['status'];

$page_title = $opportunity['title'];
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';

// A small form with one button, used for the owner decisions
function opportunity_decision_button(int $opportunity_id, string $decision, string $label, string $class, string $confirm): void
{
    ?>
    <form method="post" action="<?php echo e(url('actions/opportunities/change-opportunity-status.php')); ?>" data-confirm="<?php echo e($confirm); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="opportunity_id" value="<?php echo e((string) $opportunity_id); ?>">
        <input type="hidden" name="decision" value="<?php echo e($decision); ?>">
        <button type="submit" class="btn <?php echo e($class); ?>"><?php echo e($label); ?></button>
    </form>
    <?php
}
?>
<section class="card">
    <p class="row">
        <span class="badge"><?php echo e(OPP_CATEGORIES[$opportunity['category']]); ?></span>
        <?php echo opp_status_badge($status); ?>
<?php if ((int) $opportunity['child_facing'] === 1) : ?>
        <span class="badge">Works with children</span>
<?php endif; ?>
    </p>
    <h1><?php echo e($opportunity['title']); ?></h1>
    <p><a href="<?php echo e(url('organization.php?id=' . (int) $opportunity['organization_id'])); ?>"><?php echo e($opportunity['organization_name']); ?></a></p>

    <dl class="opp-facts">
        <div><dt>When</dt><dd><?php echo e(opp_format_when($opportunity)); ?></dd></div>
        <div><dt>Where</dt><dd><?php echo e(opp_place($opportunity)); ?></dd></div>
        <div><dt>Volunteer places</dt><dd><?php echo e((string) opp_spots_left($opportunity)); ?> of <?php echo e((string) (int) $opportunity['capacity']); ?> left</dd></div>
    </dl>

    <h2>About this activity</h2>
    <p class="bio-text"><?php echo e($opportunity['description']); ?></p>
<?php if ((int) $opportunity['child_facing'] === 1) : ?>
    <p class="form-hint">This is a demonstration platform. Real work with children needs checks and supervision arranged outside this site.</p>
<?php endif; ?>

<?php if (!$is_owner) : ?>
    <div class="profile-actions">
<?php if ($application !== null && in_array($application['status'], ['pending', 'accepted'], true)) : ?>
        <span>Your application: <?php echo opp_status_badge($application['status']); ?></span>
<?php if (!$started && $status !== 'cancelled' && $status !== 'completed') : ?>
        <form method="post" action="<?php echo e(url('actions/opportunities/withdraw.php')); ?>" data-confirm="Withdraw your application?">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="application_id" value="<?php echo e((string) (int) $application['id']); ?>">
            <button type="submit" class="btn btn-danger">Withdraw</button>
        </form>
<?php endif; ?>
<?php elseif ($application !== null && $application['status'] !== 'withdrawn') : ?>
        <span>Your application: <?php echo opp_status_badge($application['status']); ?></span>
        <a class="btn btn-secondary" href="<?php echo e(url('activity.php')); ?>">See your activity</a>
<?php elseif ($status === 'open' && !$started && opp_spots_left($opportunity) > 0) : ?>
        <form method="post" action="<?php echo e(url('actions/opportunities/apply.php')); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="opportunity_id" value="<?php echo e((string) $opportunity_id); ?>">
            <button type="submit" class="btn btn-primary">Apply to volunteer</button>
        </form>
<?php elseif ($status === 'open' && !$started) : ?>
        <span class="muted">All volunteer places are filled.</span>
<?php endif; ?>
    </div>
<?php endif; ?>
</section>

<?php if ($can_manage) : ?>
<section class="card" aria-labelledby="owner-heading">
    <h2 id="owner-heading">Organiser tools</h2>
    <div class="row">
<?php if (in_array($status, ['draft', 'open'], true) && !$started) : ?>
        <a class="btn btn-secondary" href="<?php echo e(url('opportunity-edit.php?id=' . $opportunity_id)); ?>">Edit</a>
<?php endif; ?>
<?php if ($status === 'draft' && !$started) : ?>
<?php opportunity_decision_button($opportunity_id, 'publish', 'Publish', 'btn-primary', 'Publish this activity so members can apply?'); ?>
<?php endif; ?>
<?php if ($status === 'open') : ?>
<?php opportunity_decision_button($opportunity_id, 'close', 'Close applications', 'btn-secondary', 'Close applications? Waiting applications will be rejected.'); ?>
<?php endif; ?>
<?php if (in_array($status, ['draft', 'open', 'closed'], true)) : ?>
<?php opportunity_decision_button($opportunity_id, 'cancel', 'Cancel activity', 'btn-danger', 'Cancel this activity? This cannot be undone.'); ?>
<?php endif; ?>
<?php if ($status !== 'draft') : ?>
        <a class="btn btn-secondary" href="<?php echo e(url('manage-applications.php?id=' . $opportunity_id)); ?>">Applications</a>
        <a class="btn btn-secondary" href="<?php echo e(url('manage-impact.php?id=' . $opportunity_id)); ?>">Attendance, hours and surveys</a>
<?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
