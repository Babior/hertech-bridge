<?php
/**
 * actions/community/moderate-post.php - Staff decision on a post (owner: Precious)
 * POST fields: csrf_token, post_id, decision (approve|reject|remove)
 *
 * Allowed transitions:
 *   approve : pending -> published  (only if author + organisation are STILL eligible)
 *   reject  : pending -> rejected
 *   remove  : pending or published -> removed
 * The decision and its audit_log row are written in ONE transaction.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$staff = require_role(COMMUNITY_STAFF_ROLES);   // forged role in the form is useless: role comes from DB

$post_id  = community_int_input($_POST, 'post_id');
$decision = community_text_input($_POST, 'decision');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Post not found.');
}
if (!in_array($decision, ['approve', 'reject', 'remove'], true)) {
    flash('error', 'Invalid decision.');
    redirect('moderation.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $post = community_get_post($post_id, true);   // SELECT ... FOR UPDATE
    if ($post === null) {
        $pdo->rollBack();
        community_abort(404, 'Post not found.');
    }

    $from = $post['status'];
    $to   = null;
    $error = null;

    if ($decision === 'approve') {
        if ($from !== 'pending') {
            $error = 'Only pending posts can be approved.';
        } elseif ($post['author_status'] !== 'active' || $post['author_account_type'] !== 'adult') {
            $error = 'Cannot approve: the author is no longer active.';
        } elseif ($post['organization_id'] !== null
            && !can_manage_organization((int) $post['author_user_id'], (int) $post['organization_id'])) {
            $error = 'Cannot approve: the organisation is no longer verified or the author no longer owns it.';
        } elseif ($post['audience'] === 'youth_safe'
            && ($post['organization_id'] === null || $post['image_key'] !== null)) {
            $error = 'Cannot approve: youth-safe posts must be organisation text only.';
        } else {
            $to = 'published';
        }
    } elseif ($decision === 'reject') {
        if ($from === 'pending') {
            $to = 'rejected';
        } else {
            $error = 'Only pending posts can be rejected.';
        }
    } else { // remove
        if ($from === 'pending' || $from === 'published') {
            $to = 'removed';
        } else {
            $error = 'This post cannot be removed.';
        }
    }

    if ($error !== null) {
        $pdo->rollBack();
        flash('error', $error);
        redirect('moderation.php');
    }

    $stmt = $pdo->prepare('UPDATE posts SET status = :to WHERE id = :id AND status = :from');
    $stmt->execute([':to' => $to, ':id' => $post_id, ':from' => $from]);

    // Non-sensitive audit detail: only the decision code and the status change.
    audit_log((int) $staff['id'], 'post_' . $decision, 'post', $post_id, 'from=' . $from . ' to=' . $to);

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('moderate-post failed: ' . $ex->getMessage());
    flash('error', 'The decision could not be saved.');
    redirect('moderation.php');
}

flash('success', 'Post ' . $post_id . ' is now ' . $to . '.');
redirect('moderation.php');
