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

// Split into what is still to come and what has happened
$coming = [];
$history = [];
foreach ($rows as $row) {
    $upcoming = !opp_has_started($row) && $row['opportunity_status'] !== 'cancelled'
        && in_array($row['status'], ['pending', 'accepted'], true);
    if ($upcoming) {
        array_unshift($coming, $row);       // soonest first
    } else {
        $history[] = $row;
    }
}
$waiting = count(array_filter($coming, fn(array $r): bool => $r['status'] === 'pending'));
[$goal_hours, $goal_percent] = hours_milestone($impact['verified_minutes']);

$page_title = 'My activity';
$active_nav = 'activity';
require __DIR__ . '/includes/header.php';

// One application card, used in both lists
function activity_item(array $row, array $viewer, bool $upcoming): void
{
    $can_claim = $row['status'] === 'attended' && $row['opportunity_status'] === 'completed'
        && in_array($row['hours_status'], ['none', 'rejected'], true);
    $opportunity = get_opportunity((int) $row['opportunity_id']);
    $can_open = $opportunity !== null && can_view_opportunity($viewer, $opportunity);
    [$day, $month] = opp_date_parts($row['starts_at']);
    ?>
    <article class="card impact-item">
        <div class="feed-date" aria-hidden="true"><strong><?php echo e($day); ?></strong><span><?php echo e($month); ?></span></div>
        <div class="impact-item-main">
            <div class="impact-item-head">
                <div>
<?php if ($can_open) : ?>
                    <h3><a href="<?php echo e(url('opportunity.php?id=' . (int) $row['opportunity_id'])); ?>"><?php echo e($row['title']); ?></a></h3>
<?php else : ?>
                    <h3><?php echo e($row['title']); ?></h3>
<?php endif; ?>
                    <p class="muted small-text"><?php echo e($row['organization_name']); ?> &middot; <?php echo e(opp_format_when($row)); ?></p>
                </div>
                <?php echo opp_status_badge($row['status']); ?>
            </div>
<?php if ($row['hours_status'] === 'verified') : ?>
            <p class="badge badge-teal"><?php echo icon('check', 'icon icon-sm'); ?><?php echo e(impact_hours((int) $row['verified_minutes'])); ?> hours verified.</p>
<?php elseif ($row['hours_status'] === 'submitted') : ?>
            <p class="small-text">You claimed <?php echo e((string) (int) $row['claimed_minutes']); ?> minutes. Waiting for the organiser to check.</p>
<?php elseif ($row['hours_status'] === 'rejected') : ?>
            <p class="small-text">Your last claim was not approved. You can send it again.</p>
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
<?php if ($upcoming) : ?>
            <div class="impact-item-foot">
<?php if ($row['status'] === 'accepted' && $can_open) : ?>
                <a class="btn btn-secondary btn-sm" href="<?php echo e(url('calendar.php?id=' . (int) $row['opportunity_id'])); ?>"><?php echo icon('calendar', 'icon icon-sm'); ?>Add to calendar</a>
<?php endif; ?>
                <form method="post" action="<?php echo e(url('actions/opportunities/withdraw.php')); ?>" data-confirm="Withdraw your application?">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="application_id" value="<?php echo e((string) (int) $row['id']); ?>">
                    <button type="submit" class="btn btn-ghost btn-sm">Withdraw</button>
                </form>
            </div>
<?php endif; ?>
        </div>
    </article>
    <?php
}
?>
<div class="page-head">
    <div>
        <h1>My activity</h1>
        <p class="muted">Your applications and volunteer hours.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="<?php echo e(url('record.php')); ?>"><?php echo icon('award'); ?>Volunteer record</a>
        <a class="btn btn-primary" href="<?php echo e(url('discover.php')); ?>"><?php echo icon('compass'); ?>Find opportunities</a>
    </div>
</div>

<div class="stat-grid">
    <?php echo stat_tile('clock', impact_hours($impact['verified_minutes']), 'Verified hours'); ?>
    <?php echo stat_tile('check', (string) $impact['completed_activities'], 'Completed activities'); ?>
    <?php echo stat_tile('calendar', (string) (count($coming) - $waiting), 'Coming up'); ?>
    <?php echo stat_tile('message', (string) $waiting, 'Waiting for a reply'); ?>
</div>

<div class="card impact-goal">
    <div>
        <p><strong><?php echo e(impact_hours($impact['verified_minutes'])); ?> of <?php echo $goal_hours; ?> hours</strong> to your next milestone</p>
        <progress class="meter meter-accent" max="100" value="<?php echo $goal_percent; ?>" aria-label="Progress to your next milestone"></progress>
    </div>
</div>

<?php if (!$rows) : ?>
<?php echo empty_state('compass', 'You have not applied for anything yet', 'Find an activity that fits your skills and your week.', 'discover.php', 'Discover opportunities'); ?>
<?php endif; ?>

<?php if ($coming) : ?>
<section aria-labelledby="coming-heading">
    <div class="section-title"><h2 id="coming-heading">Coming up</h2></div>
<?php foreach ($coming as $row) : ?>
<?php activity_item($row, $viewer, true); ?>
<?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($history) : ?>
<section aria-labelledby="history-heading">
    <div class="section-title"><h2 id="history-heading">History</h2></div>
<?php foreach ($history as $row) : ?>
<?php activity_item($row, $viewer, false); ?>
<?php endforeach; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
