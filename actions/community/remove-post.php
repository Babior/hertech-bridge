<?php
/**
 * actions/community/remove-post.php - Author soft-removes own post (owner: Precious)
 * POST fields: csrf_token, post_id
 * "Soft remove" = status becomes 'removed'. The row (and any private image)
 * stays for the audit trail; it simply disappears from every normal view.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();

$post_id = community_int_input($_POST, 'post_id');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Post not found.');
}

// The WHERE clause itself enforces ownership: you can only change YOUR row.
$stmt = db()->prepare(
    'UPDATE posts SET status = \'removed\'
     WHERE id = :id AND author_user_id = :author AND status <> \'removed\''
);
$stmt->execute([':id' => $post_id, ':author' => (int) $user['id']]);

if ($stmt->rowCount() === 0) {
    community_abort(404, 'Post not found.');   // not yours, or already removed
}

flash('success', 'Your post was removed.');
redirect('feed.php');
