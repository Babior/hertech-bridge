<?php
/**
 * moderation.php - Staff moderation queue (owner: Precious)
 * Only moderator / admin / super_admin (exact roles, no hierarchy guessing).
 * Shows: pending posts to approve/reject/remove, and open or escalated reports.
 * Report details are private and only shown here. Reporter identity is never shown.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$staff = require_role(COMMUNITY_STAFF_ROLES);

$pending_posts = db()->query(
    'SELECT p.id, p.body, p.image_key, p.audience, p.created_at, p.organization_id,
            a.full_name AS author_name, a.status AS author_status,
            o.name AS organization_name, o.status AS organization_status
     FROM posts p
     JOIN users a ON a.id = p.author_user_id
     LEFT JOIN organizations o ON o.id = p.organization_id
     WHERE p.status = \'pending\'
     ORDER BY p.created_at DESC, p.id DESC
     LIMIT ' . COMMUNITY_LIST_LIMIT
)->fetchAll();

// Polymorphic target: each LEFT JOIN only matches its own fixed target_type.
$reports = db()->query(
    'SELECT r.id, r.target_type, r.target_id, r.reason, r.details, r.status, r.created_at,
            p.body AS post_body, p.status AS post_status,
            c.body AS comment_body, c.status AS comment_status, c.post_id AS comment_post_id,
            u.full_name AS user_name
     FROM reports r
     LEFT JOIN posts p    ON r.target_type = \'post\'    AND p.id = r.target_id
     LEFT JOIN comments c ON r.target_type = \'comment\' AND c.id = r.target_id
     LEFT JOIN users u    ON r.target_type = \'user\'    AND u.id = r.target_id
     WHERE r.status IN (\'open\', \'escalated\')
     ORDER BY r.created_at DESC, r.id DESC
     LIMIT ' . COMMUNITY_LIST_LIMIT
)->fetchAll();

function moderation_excerpt(?string $text): string
{
    $text = (string) $text;
    return function_exists('mb_strimwidth') ? mb_strimwidth($text, 0, 160, '…', 'UTF-8') : substr($text, 0, 160);
}

$page_title = 'Moderation';
$active_nav = 'admin';
require __DIR__ . '/includes/header.php';
?>
<div class="feed-layout feed-layout--single feed-moderation">
<section class="feed-main">
    <div>
        <h1>Moderation queue</h1>
        <p class="muted">Posts waiting for review and reports from members. Reporters are never named.</p>
    </div>

    <!-- ================= Pending posts ================= -->
    <section class="card" aria-labelledby="pending-heading">
        <h2 id="pending-heading">Pending posts (<?= e((string) count($pending_posts)) ?>)</h2>
        <?php if (!$pending_posts): ?>
            <p class="feed-meta">Nothing waiting for review.</p>
        <?php endif; ?>
        <?php foreach ($pending_posts as $item): $pid = (int) $item['id']; ?>
            <article class="feed-mod-item">
                <p>
                    <strong><?= e($item['author_name']) ?></strong>
                    <?php if ($item['organization_id'] !== null): ?>
                        for <?= e($item['organization_name']) ?>
                        <span class="badge"><?= e($item['organization_status']) ?></span>
                    <?php endif; ?>
                    <?php if ($item['author_status'] !== 'active'): ?><span class="badge feed-badge--removed">author suspended</span><?php endif; ?>
                    <span class="badge"><?= $item['audience'] === 'youth_safe' ? 'Youth-safe' : 'Adult members' ?></span>
                    <span class="feed-meta"><?= e(community_format_date($item['created_at'])) ?></span>
                </p>
                <p class="feed-body"><?= nl2br(e($item['body'])) ?></p>
                <?php if ($item['image_key'] !== null): ?>
                    <img class="feed-image feed-image--thumb" src="<?= e(url('image.php?post_id=' . $pid)) ?>" alt="Image waiting for review">
                <?php endif; ?>
                <div class="feed-actions">
                    <?php foreach (['approve' => 'Approve', 'reject' => 'Reject', 'remove' => 'Remove'] as $decision => $label): ?>
                        <form method="post" action="<?= e(url('actions/community/moderate-post.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="post_id" value="<?= e((string) $pid) ?>">
                            <input type="hidden" name="decision" value="<?= e($decision) ?>">
                            <button type="submit" class="btn <?= $decision === 'approve' ? 'btn-primary' : 'btn-secondary' ?>"><?= e($label) ?><span class="visually-hidden"> post <?= e((string) $pid) ?></span></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- ================= Reports ================= -->
    <section class="card" aria-labelledby="reports-heading">
        <h2 id="reports-heading">Open and escalated reports (<?= e((string) count($reports)) ?>)</h2>
        <?php if (!$reports): ?>
            <p class="feed-meta">No reports to review.</p>
        <?php else: ?>
        <div class="feed-table-wrap">
        <table class="feed-table">
            <thead>
                <tr><th scope="col">Report</th><th scope="col">Target</th><th scope="col">Reason / details</th><th scope="col">Status</th><th scope="col">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($reports as $r): $rid = (int) $r['id']; ?>
                <tr>
                    <td>#<?= e((string) $rid) ?><br><span class="feed-meta"><?= e(community_format_date($r['created_at'])) ?></span></td>
                    <td>
                        <?php if ($r['target_type'] === 'post'): ?>
                            Post <a href="<?= e(url('post.php?id=' . (int) $r['target_id'])) ?>">#<?= e((string) (int) $r['target_id']) ?></a>
                            <span class="badge"><?= e((string) $r['post_status']) ?></span><br><?= e(moderation_excerpt($r['post_body'])) ?>
                        <?php elseif ($r['target_type'] === 'comment'): ?>
                            Comment #<?= e((string) (int) $r['target_id']) ?>
                            <span class="badge"><?= e((string) $r['comment_status']) ?></span>
                            <?php if ($r['comment_post_id'] !== null): ?>
                                on <a href="<?= e(url('post.php?id=' . (int) $r['comment_post_id'])) ?>">post #<?= e((string) (int) $r['comment_post_id']) ?></a>
                            <?php endif; ?>
                            <br><?= e(moderation_excerpt($r['comment_body'])) ?>
                        <?php else: ?>
                            User #<?= e((string) (int) $r['target_id']) ?>: <?= e((string) $r['user_name']) ?>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e($r['reason']) ?></span><br><?= nl2br(e($r['details'])) ?></td>
                    <td><span class="badge"><?= e($r['status']) ?></span></td>
                    <td class="feed-actions">
                        <?php
                        // Which decisions are allowed for this report? (same rules as resolve-report.php)
                        $options = [];
                        if ($r['target_type'] === 'user') {
                            if ($r['status'] === 'open') {
                                $options = ['escalate' => 'Escalate to admin', 'dismiss' => 'Dismiss'];
                            }
                        } else {
                            $options = ['remove_content' => 'Remove content', 'dismiss' => 'Dismiss'];
                            if ($r['status'] === 'open') {
                                $options['escalate'] = 'Escalate';
                            }
                        }
                        ?>
                        <?php if (!$options): ?>
                            <span class="feed-meta">With admin for account review</span>
                        <?php endif; ?>
                        <?php foreach ($options as $decision => $label): ?>
                            <form method="post" action="<?= e(url('actions/community/resolve-report.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="report_id" value="<?= e((string) $rid) ?>">
                                <input type="hidden" name="decision" value="<?= e($decision) ?>">
                                <button type="submit" class="btn btn-secondary"><?= e($label) ?> (report <?= e((string) $rid) ?>)</button>
                            </form>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
    </section>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
