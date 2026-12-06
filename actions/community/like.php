<?php
/**
 * actions/community/like.php - Like or unlike a post (owner: Precious)
 * POST fields: csrf_token, post_id, intent (like|unlike)
 * Idempotent: post_likes has PRIMARY KEY (post_id, user_id), so liking twice
 * still leaves exactly one row. Unlike only deletes YOUR row.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user    = require_adult();           // youth cannot react
$user_id = (int) $user['id'];

$post_id = community_int_input($_POST, 'post_id');
$intent  = community_text_input($_POST, 'intent');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Post not found.');
}
if (!in_array($intent, ['like', 'unlike'], true)) {
    flash('error', 'Invalid action.');
    redirect('post.php?id=' . $post_id);
}

$post = community_get_post($post_id);
if ($post === null || !can_view_post($user, $post)) {
    community_abort(404, 'Post not found.');   // pending, removed, blocked author... all look the same
}

if ($intent === 'like') {
    $stmt = db()->prepare(
        'INSERT INTO post_likes (post_id, user_id) VALUES (:post_id, :user_id)
         ON DUPLICATE KEY UPDATE post_id = post_id'   // second like = no change
    );
} else {
    $stmt = db()->prepare('DELETE FROM post_likes WHERE post_id = :post_id AND user_id = :user_id');
}
$stmt->execute([':post_id' => $post_id, ':user_id' => $user_id]);

redirect('post.php?id=' . $post_id);
