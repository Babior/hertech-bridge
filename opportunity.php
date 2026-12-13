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
$left = opp_spots_left($opportunity);
$capacity = max(1, (int) $opportunity['capacity']);
$owner_name = (string) identity_query('SELECT full_name FROM users WHERE id = ?', [(int) $opportunity['owner_user_id']])->fetchColumn();

// Other upcoming activities by the same organisation that this viewer may open
$more = array_slice(array_values(array_filter(
    opp_search($viewer_id, '', '', 50),
    fn(array $o): bool => (int) $o['organization_id'] === (int) $opportunity['organization_id'] && (int) $o['id'] !== $opportunity_id
)), 0, 2);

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
<a class="back-link" href="<?php echo e(url('discover.php')); ?>"><?php echo icon('back', 'icon icon-sm'); ?>Discover</a>

<div class="split">
    <div class="stack">
        <article class="card opp-hero">
            <div class="opp-hero-art"><?php echo category_art($opportunity['category'], (int) $opportunity['id']); ?></div>
            <div class="opp-hero-body">
                <p class="row">
                    <span class="badge badge-quiet"><?php echo e(OPP_CATEGORIES[$opportunity['category']]); ?></span>
                    <?php echo opp_status_badge($status); ?>
<?php if ((int) $opportunity['child_facing'] === 1) : ?>
                    <span class="badge badge-teal">Works with children</span>
<?php endif; ?>
                </p>
                <h1><?php echo e($opportunity['title']); ?></h1>
                <p class="row">
                    <?php echo avatar($opportunity['organization_name'], 'avatar-sm avatar-square'); ?>
                    <a href="<?php echo e(url('organization.php?id=' . (int) $opportunity['organization_id'])); ?>"><strong><?php echo e($opportunity['organization_name']); ?></strong></a><?php echo $opportunity['organization_status'] === 'verified' ? verified_mark() : ''; ?>
                </p>
                <h2>About this activity</h2>
                <p class="bio-text"><?php echo e($opportunity['description']); ?></p>
<?php if ((int) $opportunity['child_facing'] === 1) : ?>
                <div class="opp-safety">
                    <?php echo icon('shield'); ?>
                    <p>Volunteers will be with children. Real work with children needs background checks and supervision arranged outside this site.</p>
                </div>
<?php endif; ?>
            </div>
        </article>

<?php if ($can_manage) : ?>
        <section class="card opp-tools" aria-labelledby="owner-heading">
            <div class="card-head"><h2 id="owner-heading">Organiser tools</h2></div>
            <div class="row">
<?php if (in_array($status, ['draft', 'open'], true) && !$started) : ?>
                <a class="btn btn-secondary" href="<?php echo e(url('opportunity-edit.php?id=' . $opportunity_id)); ?>"><?php echo icon('edit'); ?>Edit</a>
<?php endif; ?>
<?php if ($status === 'draft' && !$started) : ?>
<?php opportunity_decision_button($opportunity_id, 'publish', 'Publish', 'btn-primary', 'Publish this activity so members can apply?'); ?>
<?php endif; ?>
<?php if ($status !== 'draft') : ?>
                <a class="btn btn-primary" href="<?php echo e(url('manage-applications.php?id=' . $opportunity_id)); ?>"><?php echo icon('users'); ?>Applications</a>
                <a class="btn btn-secondary" href="<?php echo e(url('manage-impact.php?id=' . $opportunity_id)); ?>"><?php echo icon('clipboard'); ?>Attendance, hours and surveys</a>
<?php endif; ?>
<?php if ($status === 'open') : ?>
<?php opportunity_decision_button($opportunity_id, 'close', 'Close applications', 'btn-secondary', 'Close applications? Waiting applications will be rejected.'); ?>
<?php endif; ?>
<?php if (in_array($status, ['draft', 'open', 'closed'], true)) : ?>
<?php opportunity_decision_button($opportunity_id, 'cancel', 'Cancel activity', 'btn-danger', 'Cancel this activity? This cannot be undone.'); ?>
<?php endif; ?>
            </div>
        </section>
<?php endif; ?>

<?php if ($more) : ?>
        <section aria-labelledby="more-heading">
            <div class="section-title"><h2 id="more-heading">More from this organisation</h2></div>
            <div class="opp-list">
<?php foreach ($more as $other) : ?>
<?php opp_print_card($other); ?>
<?php endforeach; ?>
            </div>
        </section>
<?php endif; ?>
    </div>

    <aside class="sticky-side" aria-label="Details and application">
        <section class="card opp-apply">
            <dl class="opp-facts">
                <div><?php echo icon('calendar'); ?><dt>When</dt><dd><?php echo e(opp_format_when($opportunity)); ?></dd></div>
                <div><?php echo icon('pin'); ?><dt>Where</dt><dd><?php echo e(opp_place($opportunity)); ?></dd></div>
                <div><?php echo icon('users'); ?><dt>Volunteer places</dt><dd><?php echo e((string) $left); ?> of <?php echo e((string) (int) $opportunity['capacity']); ?> left
                    <progress class="meter" max="<?php echo $capacity; ?>" value="<?php echo $capacity - $left; ?>" aria-label="Volunteer places filled"></progress></dd></div>
            </dl>

<?php if ($is_owner) : ?>
            <p class="small-text muted">You organise this activity.</p>
<?php elseif ($application !== null && in_array($application['status'], ['pending', 'accepted'], true)) : ?>
            <p class="opp-apply-state"><span>Your application</span> <?php echo opp_status_badge($application['status']); ?></p>
<?php if (!$started && $status !== 'cancelled' && $status !== 'completed') : ?>
            <form method="post" action="<?php echo e(url('actions/opportunities/withdraw.php')); ?>" data-confirm="Withdraw your application?">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="application_id" value="<?php echo e((string) (int) $application['id']); ?>">
                <button type="submit" class="btn btn-danger">Withdraw</button>
            </form>
<?php endif; ?>
<?php elseif ($application !== null && $application['status'] !== 'withdrawn') : ?>
            <p class="opp-apply-state"><span>Your application</span> <?php echo opp_status_badge($application['status']); ?></p>
            <p><a class="btn btn-secondary btn-block" href="<?php echo e(url('activity.php')); ?>">See your activity</a></p>
<?php elseif ($status === 'open' && !$started && $left > 0) : ?>
            <form method="post" action="<?php echo e(url('actions/opportunities/apply.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="opportunity_id" value="<?php echo e((string) $opportunity_id); ?>">
                <button type="submit" class="btn btn-accent btn-lg">Apply to volunteer</button>
            </form>
            <p class="small-text muted">The organiser sees your name and profile, then accepts or declines.</p>
<?php elseif ($status === 'open' && !$started) : ?>
            <p class="muted">All volunteer places are filled.</p>
<?php endif; ?>

<?php if ($status !== 'cancelled' && !opp_has_ended($opportunity)) : ?>
            <p><a class="btn btn-ghost btn-block" href="<?php echo e(url('calendar.php?id=' . $opportunity_id)); ?>"><?php echo icon('calendar'); ?>Add to my calendar</a></p>
<?php endif; ?>
        </section>

        <section class="card" aria-labelledby="organiser-heading">
            <div class="card-head"><h2 id="organiser-heading">Organiser</h2></div>
            <div class="row">
                <?php echo avatar($owner_name); ?>
                <a href="<?php echo e(url('profile.php?id=' . (int) $opportunity['owner_user_id'])); ?>"><strong><?php echo e($owner_name); ?></strong></a>
            </div>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
