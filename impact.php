<?php
// impact.php: platform totals for adult members. Group figures only.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$impact = get_platform_impact();
$cards = [
    ['check', (string) $impact['completed_activities'], 'Activities completed'],
    ['cap', (string) $impact['schools_reached'], 'Schools reached'],
    ['users', (string) $impact['participant_attendances'], 'Participant attendances'],
    ['heart', (string) $impact['girls_attendances'], 'Girls\' attendances'],
    ['clock', impact_hours($impact['verified_minutes']), 'Verified volunteer hours'],
    ['handshake', (string) $impact['active_volunteers'], 'Contributing volunteers'],
    ['building', (string) $impact['repeat_schools'], 'Schools that came back'],
];
$before = $impact['baseline_interest_pct'];
$after = $impact['followup_interest_pct'];

// Completed activities of each kind
$categories = [];
foreach (identity_query("SELECT category, COUNT(*) AS total FROM opportunities WHERE status = 'completed' GROUP BY category") as $row) {
    $categories[$row['category']] = (int) $row['total'];
}
arsort($categories);
$most = $categories ? max($categories) : 0;

// The latest finished activities, from organisations this viewer may see
$recent = identity_query(
    "SELECT p.title, p.category, p.starts_at, p.actual_participants, p.actual_girls, o.id AS organization_id, o.name AS organization_name
     FROM opportunities p
     JOIN organizations o ON o.id = p.organization_id
     JOIN users u ON u.id = o.owner_user_id
     WHERE p.status = 'completed' AND o.status = 'verified' AND u.status = 'active'
       AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = o.owner_user_id)
                                               OR (b.blocked_id = ? AND b.blocker_id = o.owner_user_id))
     ORDER BY p.starts_at DESC, p.id DESC LIMIT 5",
    [$viewer_id, $viewer_id]
)->fetchAll();

$page_title = 'Impact';
$active_nav = 'impact';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Our impact</h1>
        <p class="muted">Totals across every completed activity, from the sample data in this project.</p>
    </div>
</div>

<div class="stat-grid impact-totals">
<?php foreach ($cards as [$card_icon, $number, $label]) : ?>
    <?php echo stat_tile($card_icon, $number, $label); ?>
<?php endforeach; ?>
</div>

<div class="split">
    <div>
        <section class="card" aria-labelledby="interest-heading">
            <h2 id="interest-heading">&ldquo;I would consider studying technology in the future&rdquo;</h2>
<?php if ($before === null || $after === null) : ?>
            <?php echo empty_state('chart', 'No comparison yet', 'It appears once an activity has at least 5 answers before and 5 answers three months after.'); ?>
<?php else : ?>
<?php foreach ([['Before', $before, $impact['baseline_count']], ['Three months after', $after, $impact['followup_count']]] as $bar) : ?>
            <div class="impact-bar-row">
                <span><?php echo e($bar[0]); ?> <span class="muted small-text">(<?php echo e((string) $bar[2]); ?> answers)</span></span>
                <strong><?php echo e((string) $bar[1]); ?>%</strong>
                <progress class="meter" max="100" value="<?php echo e((string) $bar[1]); ?>" aria-label="<?php echo e($bar[0]); ?>"><?php echo e((string) $bar[1]); ?>%</progress>
            </div>
<?php endforeach; ?>
            <div class="impact-change">
                <strong><?php echo e(sprintf('%+.1f', $after - $before)); ?></strong>
                <p>percentage points who agree or strongly agree</p>
            </div>
            <p class="muted small-text">This compares two groups of anonymous answers. It does not follow individual pupils and does not prove what caused the change.</p>
<?php endif; ?>
        </section>

<?php if ($recent) : ?>
        <section class="card" aria-labelledby="recent-heading">
            <div class="card-head"><h2 id="recent-heading">Recently completed</h2></div>
            <ul class="person-list">
<?php foreach ($recent as $row) : ?>
<?php [$day, $month] = opp_date_parts($row['starts_at']); ?>
                <li class="person-row">
                    <span class="feed-date" aria-hidden="true"><strong><?php echo e($day); ?></strong><span><?php echo e($month); ?></span></span>
                    <div class="person-info">
                        <strong><?php echo e($row['title']); ?></strong>
                        <div class="muted small-text"><a href="<?php echo e(url('organization.php?id=' . (int) $row['organization_id'])); ?>"><?php echo e($row['organization_name']); ?></a> &middot; <?php echo e(OPP_CATEGORIES[$row['category']]); ?></div>
                    </div>
                    <span class="small-text"><?php echo (int) $row['actual_participants']; ?> took part, <?php echo (int) $row['actual_girls']; ?> girls</span>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>
    </div>

    <aside aria-label="More about these figures">
<?php if ($categories) : ?>
        <section class="card" aria-labelledby="kinds-heading">
            <div class="card-head"><h2 id="kinds-heading">By kind of activity</h2></div>
<?php foreach ($categories as $category => $total) : ?>
            <div class="impact-bar-row">
                <span><?php echo e(OPP_CATEGORIES[$category]); ?></span>
                <strong><?php echo $total; ?></strong>
                <progress class="meter meter-accent" max="<?php echo $most; ?>" value="<?php echo $total; ?>" aria-label="<?php echo e(OPP_CATEGORIES[$category]); ?>"></progress>
            </div>
<?php endforeach; ?>
        </section>
<?php endif; ?>
        <section class="card" aria-labelledby="count-heading">
            <div class="card-head"><h2 id="count-heading">How we count</h2></div>
            <ul class="small-text">
                <li>An attendance is one person at one activity. Someone who comes twice counts twice.</li>
                <li>Volunteer hours count only after the organiser confirms them.</li>
                <li>A school is reached once it has a completed activity.</li>
                <li>Surveys never record names.</li>
            </ul>
        </section>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
