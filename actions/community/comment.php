<?php
/**
 * actions/community/comment.php - Add a comment (owner: Precious)
 * POST fields: csrf_token, post_id, body (plain text, 1-1000 characters)
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();              // youth cannot comment

$post_id = community_int_input($_POST, 'post_id');
$body    = community_text_input($_POST, 'body');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Post not found.');
}

$post = community_get_post($post_id);
if ($post === null || !can_view_post($user, $post)) {
    community_abort(404, 'Post not found.');
}

$length = community_text_length($body);
if ($length < 1 || $length > COMMUNITY_COMMENT_MAX) {
    flash('error', 'Comments must be between 1 and 1000 characters.');
    redirect('post.php?id=' . $post_id);
}

// Stored exactly as typed. It is escaped with e() when DISPLAYED, so <script> shows as text.
$stmt = db()->prepare('INSERT INTO comments (post_id, author_user_id, body) VALUES (:post_id, :author, :body)');
$stmt->execute([':post_id' => $post_id, ':author' => (int) $user['id'], ':body' => $body]);

flash('success', 'Comment added.');
redirect('post.php?id=' . $post_id);
