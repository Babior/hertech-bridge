<?php
/**
 * actions/community/save-post.php - Create or edit a post (owner: Precious)
 * POST fields: csrf_token, post_id (0 = new), body, organization_id (0 = personal),
 *              audience (adult|youth_safe), image (optional file)
 *
 * Status rule: text-only adult post -> published immediately.
 *              any image OR youth_safe -> pending (moderator must approve).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();                 // 405 if not POST
verify_csrf();                  // 403 if token missing/wrong
$user    = require_adult();     // 403 for youth; redirect to login if not signed in
$user_id = (int) $user['id'];

/* ---------- 1. Read and validate input ---------- */
$post_id         = community_int_input($_POST, 'post_id');
$organization_id = community_int_input($_POST, 'organization_id');
$body            = community_text_input($_POST, 'body');
$audience        = community_text_input($_POST, 'audience');
$image_file      = $_FILES['image'] ?? null;

if ($post_id === null || $organization_id === null) {
    community_abort(404, 'Post not found.');
}
$back = $post_id > 0 ? 'post.php?id=' . $post_id : 'feed.php';

$length = community_text_length($body);
if ($length < 1 || $length > COMMUNITY_POST_MAX) {
    flash('error', 'Post text must be between 1 and 2000 characters.');
    redirect($back);
}
if (!in_array($audience, COMMUNITY_AUDIENCES, true)) {
    flash('error', 'Please choose a valid audience.');
    redirect($back);
}

/* ---------- 2. Load existing post when editing ---------- */
$existing = null;
if ($post_id > 0) {
    $existing = community_get_post($post_id);
    if ($existing === null || (int) $existing['author_user_id'] !== $user_id) {
        community_abort(404, 'Post not found.');          // not yours = does not exist for you
    }
    if (in_array($existing['status'], ['removed', 'rejected'], true)) {
        flash('error', 'Removed or rejected posts cannot be edited. Please create a new post.');
        redirect($back);
    }
    if ((int) ($existing['organization_id'] ?? 0) !== $organization_id) {
        flash('error', 'You cannot change which organisation a post belongs to.');
        redirect($back);
    }
}

/* ---------- 3. Organisation permission (checked again on every edit) ---------- */
if ($organization_id > 0 && !can_manage_organization($user_id, $organization_id)) {
    community_abort(403, 'You can only post for a verified organisation you own.');
}

/* ---------- 4. Youth-safe rules ---------- */
$new_image_sent  = community_file_was_sent($image_file);
$keeps_old_image = $existing !== null && $existing['image_key'] !== null;
if ($audience === 'youth_safe') {
    if ($organization_id === 0) {
        flash('error', 'Youth-safe posts must be posted for your verified organisation.');
        redirect($back);
    }
    if ($new_image_sent || $keeps_old_image) {
        flash('error', 'Youth-safe posts must be text only.');
        redirect($back);
    }
}

/* ---------- 5. Image: validate and store FIRST (outside the web root) ---------- */
$new_image_key = null;
if ($new_image_sent) {
    $result = community_store_uploaded_image($image_file);
    if (!$result['ok']) {
        flash('error', $result['error']);
        redirect($back);
    }
    $new_image_key = $result['key'];
}

$final_image_key = $new_image_key ?? ($existing['image_key'] ?? null);   // keep old image unless replaced
$status = ($final_image_key !== null || $audience === 'youth_safe') ? 'pending' : 'published';
$org_value = $organization_id > 0 ? $organization_id : null;

/* ---------- 6. Database write in a transaction ---------- */
$pdo = db();
try {
    $pdo->beginTransaction();

    if ($existing === null) {
        $stmt = $pdo->prepare(
            'INSERT INTO posts (author_user_id, organization_id, body, image_key, audience, status)
             VALUES (:author, :org, :body, :image_key, :audience, :status)'
        );
        $stmt->execute([
            ':author' => $user_id, ':org' => $org_value, ':body' => $body,
            ':image_key' => $final_image_key, ':audience' => $audience, ':status' => $status,
        ]);
        $saved_id = (int) $pdo->lastInsertId();
    } else {
        // Lock the row and re-check it has not changed since we loaded it.
        $lock = $pdo->prepare('SELECT author_user_id, status FROM posts WHERE id = :id FOR UPDATE');
        $lock->execute([':id' => $post_id]);
        $row = $lock->fetch();
        if ($row === false || (int) $row['author_user_id'] !== $user_id
            || in_array($row['status'], ['removed', 'rejected'], true)) {
            throw new RuntimeException('Post changed during edit.');
        }
        $stmt = $pdo->prepare(
            'UPDATE posts SET body = :body, image_key = :image_key, audience = :audience, status = :status
             WHERE id = :id AND author_user_id = :author'
        );
        $stmt->execute([
            ':body' => $body, ':image_key' => $final_image_key, ':audience' => $audience,
            ':status' => $status, ':id' => $post_id, ':author' => $user_id,
        ]);
        $saved_id = $post_id;
    }

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    community_delete_image($new_image_key);            // do not leave an orphan file behind
    error_log('save-post failed: ' . $ex->getMessage()); // server log only, never shown to user
    flash('error', 'Your post could not be saved. Please try again.');
    redirect($back);
}

if ($status === 'pending') {
    flash('success', 'Saved. Your post will appear after a moderator approves it.');
} else {
    flash('success', $existing === null ? 'Your post is live.' : 'Your post was updated.');
}
redirect($existing === null ? 'feed.php' : 'post.php?id=' . $saved_id);
