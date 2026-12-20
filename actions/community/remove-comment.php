<?php
/**
 * actions/community/remove-comment.php - Author soft-removes own comment (owner: Precious)
 * POST fields: csrf_token, comment_id
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();

$comment_id = community_int_input($_POST, 'comment_id');
if ($comment_id === null || $comment_id <= 0) {
    community_abort(404, 'Comment not found.');
}

$comment = community_get_comment($comment_id);
if ($comment === null || (int) $comment['author_user_id'] !== (int) $user['id'] || $comment['status'] !== 'published') {
    community_abort(404, 'Comment not found.');   // only YOUR published comment
}

$stmt = db()->prepare(
    'UPDATE comments SET status = \'removed\' WHERE id = :id AND author_user_id = :author AND status = \'published\''
);
$stmt->execute([':id' => $comment_id, ':author' => (int) $user['id']]);

flash('success', 'Your comment was removed.');
redirect('post.php?id=' . (int) $comment['post_id']);
