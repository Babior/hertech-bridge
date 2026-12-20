<?php
// audit.php: read-only history of important decisions. Super admin only.
require_once __DIR__ . '/includes/bootstrap.php';

require_role(['super_admin']);
$rows = identity_query(
    'SELECT a.action, a.target_type, a.target_id, a.details, a.created_at, u.full_name
     FROM audit_logs a JOIN users u ON u.id = a.actor_user_id
     ORDER BY a.created_at DESC, a.id DESC LIMIT 50'
)->fetchAll();

$page_title = 'Audit log';
$active_nav = 'admin';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Audit log</h1>
        <p class="muted">The 50 most recent entries. Nothing here can be edited.</p>
    </div>
</div>
<section class="card">
<?php if (!$rows) : ?>
    <div class="empty-state">No decisions have been recorded yet.</div>
<?php else : ?>
    <div class="impact-table-wrap">
        <table class="impact-table">
            <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Target</th><th scope="col">Details</th></tr></thead>
            <tbody>
<?php foreach ($rows as $row) : ?>
                <tr>
                    <td><?php echo e(format_display_date($row['created_at'])); ?></td>
                    <td><?php echo e($row['full_name']); ?></td>
                    <td><?php echo e(str_replace('_', ' ', $row['action'])); ?></td>
                    <td><?php echo e($row['target_type'] . ' ' . $row['target_id']); ?></td>
                    <td><?php echo e($row['details']); ?></td>
                </tr>
<?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
