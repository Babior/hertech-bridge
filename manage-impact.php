<?php
// manage-impact.php?id=...: the organiser records attendance, completes the activity,
// checks hour claims and creates survey codes.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$opportunity_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$opportunity = $opportunity_id ? get_opportunity($opportunity_id) : null;
if ($opportunity === null || !can_manage_organization((int) $viewer['id'], (int) $opportunity['organization_id'])) {
    show_error_page(404, 'This activity is not available.');
}
$status = $opportunity['status'];
$ended = opp_has_ended($opportunity);

$people = identity_query(
    "SELECT a.id, a.status, a.hours_status, a.claimed_minutes, a.verified_minutes, u.full_name, u.id AS user_id
     FROM applications a JOIN users u ON u.id = a.user_id
     WHERE a.opportunity_id = ? AND a.status IN ('accepted', 'attended', 'no_show')
     ORDER BY u.full_name, a.id",
    [$opportunity_id]
)->fetchAll();
$unresolved = count(array_filter($people, fn(array $p): bool => $p['status'] === 'accepted'));

$rounds = [];
foreach (identity_query(
    'SELECT r.phase, r.opens_at, r.closes_at, COUNT(s.id) AS answers
     FROM survey_rounds r LEFT JOIN survey_responses s ON s.survey_round_id = r.id
     WHERE r.opportunity_id = ? GROUP BY r.id, r.phase, r.opens_at, r.closes_at',
    [$opportunity_id]
) as $round) {
    $rounds[$round['phase']] = $round;
}
$can_create = [
    'baseline' => in_array($status, ['open', 'closed'], true) && !opp_has_started($opportunity),
    'followup' => $status === 'completed',
];

$page_title = 'Attendance and impact';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';

function impact_hidden_fields(string $name, int $id): void
{
    ?>
    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
    <input type="hidden" name="<?php echo e($name); ?>" value="<?php echo e((string) $id); ?>">
    <?php
}
?>
<div class="medium">
<a class="back-link" href="<?php echo e(url('opportunity.php?id=' . $opportunity_id)); ?>"><?php echo icon('back', 'icon icon-sm'); ?><?php echo e($opportunity['title']); ?></a>
<div class="page-head">
    <div>
        <h1>Attendance, hours and surveys</h1>
        <p class="muted"><?php echo e(opp_format_when($opportunity)); ?></p>
    </div>
    <?php echo opp_status_badge($status); ?>
</div>

<section class="card" aria-labelledby="people-heading">
    <h2 id="people-heading">Volunteers</h2>
<?php if ($status === 'open') : ?>
    <p class="form-hint">Close applications first. Attendance can be recorded after the activity ends.</p>
<?php elseif ($status === 'closed' && !$ended) : ?>
    <p class="form-hint">Attendance can be recorded after the activity ends.</p>
<?php endif; ?>
<?php if (!$people) : ?>
    <div class="empty-state">No accepted volunteers.</div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($people as $person) : ?>
        <li class="person-row">
            <?php echo avatar($person['full_name']); ?>
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $person['user_id'])); ?>"><?php echo e($person['full_name']); ?></a>
<?php if ($person['hours_status'] === 'submitted') : ?>
                <div class="small-text">Claims <?php echo e((string) (int) $person['claimed_minutes']); ?> minutes</div>
<?php elseif ($person['hours_status'] === 'verified') : ?>
                <div class="small-text muted"><?php echo e(impact_hours((int) $person['verified_minutes'])); ?> hours verified</div>
<?php endif; ?>
            </div>
            <?php echo opp_status_badge($person['status']); ?>
<?php if ($status === 'closed' && $ended && $person['status'] === 'accepted') : ?>
            <div class="person-actions">
<?php foreach (['attended' => ['Attended', 'btn-primary'], 'no_show' => ['No show', 'btn-secondary']] as $decision => $button) : ?>
                <form method="post" action="<?php echo e(url('actions/impact/mark-attendance.php')); ?>">
                    <?php impact_hidden_fields('application_id', (int) $person['id']); ?>
                    <input type="hidden" name="decision" value="<?php echo e($decision); ?>">
                    <button type="submit" class="btn <?php echo e($button[1]); ?>"><?php echo e($button[0]); ?><span class="visually-hidden">: <?php echo e($person['full_name']); ?></span></button>
                </form>
<?php endforeach; ?>
            </div>
<?php endif; ?>
<?php if ($status === 'completed' && $person['hours_status'] === 'submitted') : ?>
            <form class="impact-inline-form" method="post" action="<?php echo e(url('actions/impact/verify-hours.php')); ?>">
                <?php impact_hidden_fields('application_id', (int) $person['id']); ?>
                <label for="verified-<?php echo (int) $person['id']; ?>">Minutes</label>
                <input type="number" id="verified-<?php echo (int) $person['id']; ?>" name="verified_minutes" min="1" max="<?php echo (int) $person['claimed_minutes']; ?>" value="<?php echo (int) $person['claimed_minutes']; ?>">
                <button type="submit" class="btn btn-primary" name="decision" value="verify">Verify</button>
                <button type="submit" class="btn btn-danger" name="decision" value="reject">Reject</button>
            </form>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>

<?php if ($status === 'closed' && $ended) : ?>
<section class="card" aria-labelledby="complete-heading">
    <h2 id="complete-heading">Complete the activity</h2>
<?php if ($unresolved > 0) : ?>
    <p class="muted">Mark every accepted volunteer as attended or no show first. <?php echo e((string) $unresolved); ?> still to mark.</p>
<?php else : ?>
    <p class="form-hint">Count the people the activity reached. This can only be recorded once.</p>
    <form method="post" action="<?php echo e(url('actions/impact/complete-opportunity.php')); ?>" data-confirm="Complete this activity? The numbers cannot be changed later.">
        <?php impact_hidden_fields('opportunity_id', $opportunity_id); ?>
        <div class="form-row">
            <div class="form-group">
                <label for="actual_participants">People who took part</label>
                <input type="number" id="actual_participants" name="actual_participants" min="0" max="100000" required>
            </div>
            <div class="form-group">
                <label for="actual_girls">Of whom girls</label>
                <input type="number" id="actual_girls" name="actual_girls" min="0" max="100000" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Complete activity</button>
    </form>
<?php endif; ?>
</section>
<?php elseif ($status === 'completed') : ?>
<section class="card" aria-labelledby="done-heading">
    <h2 id="done-heading">Recorded results</h2>
    <p><?php echo e((string) (int) $opportunity['actual_participants']); ?> people took part, including <?php echo e((string) (int) $opportunity['actual_girls']); ?> girls.</p>
</section>
<?php endif; ?>

<section class="card" aria-labelledby="survey-heading">
    <h2 id="survey-heading">Anonymous surveys</h2>
    <p class="form-hint">The code is shown only once. Give it to the teacher, who shares it with the class. Answers are never linked to a name.</p>
    <ul class="person-list">
<?php foreach (['baseline' => 'Before the activity', 'followup' => 'Three months after'] as $phase => $label) : ?>
        <li class="person-row">
            <div class="person-info">
                <strong><?php echo e($label); ?></strong>
<?php if (isset($rounds[$phase])) : ?>
                <div class="muted small-text">Open <?php echo e(format_display_date($rounds[$phase]['opens_at'])); ?> to <?php echo e(format_display_date($rounds[$phase]['closes_at'])); ?> &middot; <?php echo e((string) (int) $rounds[$phase]['answers']); ?> answers</div>
<?php elseif (!$can_create[$phase]) : ?>
                <div class="muted small-text"><?php echo $phase === 'baseline' ? 'Can be created while the activity is published and not started.' : 'Can be created after the activity is completed.'; ?></div>
<?php endif; ?>
            </div>
<?php if (!isset($rounds[$phase]) && $can_create[$phase]) : ?>
            <form method="post" action="<?php echo e(url('actions/impact/create-survey-round.php')); ?>">
                <?php impact_hidden_fields('opportunity_id', $opportunity_id); ?>
                <input type="hidden" name="phase" value="<?php echo e($phase); ?>">
                <button type="submit" class="btn btn-secondary">Create code</button>
            </form>
<?php endif; ?>
        </li>
<?php endforeach; ?>
    </ul>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
