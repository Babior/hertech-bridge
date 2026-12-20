<?php
// record.php: a printable record of your own verified volunteer hours.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$impact = get_user_impact($viewer_id);

// The same rule as the totals: attended, activity completed, hours checked by the organiser
$rows = identity_query(
    "SELECT p.title, p.starts_at, p.category, o.name AS organization_name,
            a.verified_minutes, v.full_name AS checked_by
     FROM applications a
     JOIN opportunities p ON p.id = a.opportunity_id
     JOIN organizations o ON o.id = p.organization_id
     LEFT JOIN users v ON v.id = a.verified_by
     WHERE a.user_id = ? AND a.status = 'attended' AND p.status = 'completed' AND a.hours_status = 'verified'
     ORDER BY p.starts_at DESC, a.id DESC",
    [$viewer_id]
)->fetchAll();

$page_title = 'Volunteer record';
$active_nav = 'activity';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head no-print">
    <a class="back-link" href="<?php echo e(url('activity.php')); ?>"><?php echo icon('back', 'icon icon-sm'); ?>My activity</a>
    <button type="button" class="btn btn-primary" data-print hidden><?php echo icon('printer'); ?>Print or save as PDF</button>
</div>

<article class="card record-sheet">
    <div class="record-head">
        <div>
            <span class="brand"><?php echo brand_mark(); ?><span>HerTech Bridge</span></span>
            <h1>Volunteer record</h1>
            <p><strong><?php echo e($viewer['full_name']); ?></strong><br>
                <span class="muted small-text">Issued <?php echo e(date('j F Y')); ?></span></p>
        </div>
        <div class="record-total">
            <strong><?php echo e(impact_hours($impact['verified_minutes'])); ?></strong>
            <span>verified hours</span>
            <p class="muted small-text"><?php echo (int) $impact['completed_activities']; ?> completed <?php echo (int) $impact['completed_activities'] === 1 ? 'activity' : 'activities'; ?></p>
        </div>
    </div>

<?php if (!$rows) : ?>
    <?php echo empty_state('award', 'No verified hours yet', 'Hours appear here after an organiser has checked your claim.'); ?>
<?php else : ?>
    <div class="impact-table-wrap">
        <table class="impact-table">
            <thead><tr><th scope="col">Date</th><th scope="col">Activity</th><th scope="col">Organisation</th><th scope="col">Checked by</th><th scope="col">Hours</th></tr></thead>
            <tbody>
<?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo e(date('j M Y', strtotime($row['starts_at'] . ' UTC'))); ?></td>
                    <td><?php echo e($row['title']); ?></td>
                    <td><?php echo e($row['organization_name']); ?></td>
                    <td><?php echo e($row['checked_by'] ?? ''); ?></td>
                    <td><strong><?php echo e(impact_hours((int) $row['verified_minutes'])); ?></strong></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
    <p class="record-note">Only hours checked by the organiser of each activity are listed. This record is made from the sample data in this project.</p>
</article>
<?php require __DIR__ . '/includes/footer.php'; ?>
