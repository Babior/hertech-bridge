<?php
// impact.php: platform totals for adult members. Group figures only.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$impact = get_platform_impact();
$cards = [
    [(string) $impact['completed_activities'], 'Activities completed'],
    [(string) $impact['schools_reached'], 'Schools reached'],
    [(string) $impact['participant_attendances'], 'Participant attendances'],
    [(string) $impact['girls_attendances'], 'Girls\' attendances'],
    [impact_hours($impact['verified_minutes']), 'Verified volunteer hours'],
    [(string) $impact['active_volunteers'], 'Contributing volunteers'],
    [(string) $impact['repeat_schools'], 'Schools that came back'],
];
$before = $impact['baseline_interest_pct'];
$after = $impact['followup_interest_pct'];

$page_title = 'Impact';
$active_nav = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Our impact</h1>
        <p class="muted">Totals across every completed activity. The data shown is demonstration data.</p>
    </div>
</div>

<div class="stat-grid impact-totals">
<?php foreach ($cards as $card) : ?>
    <div class="card stat-card">
        <div class="stat-number"><?php echo e($card[0]); ?></div>
        <div><?php echo e($card[1]); ?></div>
    </div>
<?php endforeach; ?>
</div>

<section class="card" aria-labelledby="interest-heading">
    <h2 id="interest-heading">&ldquo;I would consider studying technology in the future&rdquo;</h2>
<?php if ($before === null || $after === null) : ?>
    <div class="empty-state">A comparison appears once an activity has at least 5 answers before and 5 answers three months after.</div>
<?php else : ?>
<?php foreach ([['Before', $before, $impact['baseline_count']], ['Three months after', $after, $impact['followup_count']]] as $bar) : ?>
    <div class="impact-bar-row">
        <span><?php echo e($bar[0]); ?> <span class="muted small-text">(<?php echo e((string) $bar[2]); ?> answers)</span></span>
        <strong><?php echo e((string) $bar[1]); ?>%</strong>
        <progress max="100" value="<?php echo e((string) $bar[1]); ?>"><?php echo e((string) $bar[1]); ?>%</progress>
    </div>
<?php endforeach; ?>
    <p>Change: <strong><?php echo e(sprintf('%+.1f', $after - $before)); ?> percentage points</strong> who agree or strongly agree.</p>
    <p class="muted small-text">This compares two groups of anonymous answers. It does not follow individual pupils and does not prove what caused the change.</p>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
