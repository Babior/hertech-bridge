<?php
/**
 * post.php?id=… - Single post detail (owner: Precious)
 *
 * Two separate ways in:
 *   1. NORMAL view   -> can_view_post() passes (published + visible). Likes/comments allowed for adults.
 *   2. PREVIEW view  -> community_can_preview_post() passes (author or staff looking at a
 *                       pending/rejected/removed post). Read-only: no engagement at all.
 * Anything else is a 404, so a guessed ID does not even reveal that the post exists.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$viewer    = require_login();
$viewer_id = (int) $viewer['id'];
$is_youth  = $viewer['account_type'] === 'youth';

$post_id = community_int_input($_GET, 'id');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Post not found.');
}

$post = community_get_post($post_id);
if ($post === null) {
    community_abort(404, 'Post not found.');
}

$normal_view = can_view_post($viewer, $post);
$preview     = !$normal_view && community_can_preview_post($viewer, $post);
if (!$normal_view && !$preview) {
    community_abort(404, 'Post not found.');
}

$is_author = (int) $post['author_user_id'] === $viewer_id;
$can_engage = $normal_view && !$is_youth;          // youth never like/comment
$can_edit   = $is_author && !$is_youth && in_array($post['status'], ['published', 'pending'], true);
$show_image = $post['image_key'] !== null && !$is_youth;

if ($can_engage) {
    $comments = community_get_comments($post_id, $viewer_id);
    $likes    = community_get_like_summary($post_id, $viewer_id);
}

$page_title = 'Post';
$active_nav = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="feed-layout feed-layout--single">
<section class="feed-main">
    <p><a href="<?= e(url('feed.php')) ?>">← Back to feed</a></p>

    <?php if ($preview): ?>
        <div class="alert feed-preview-note" role="status">
            Preview only. This post is <strong><?= e($post['status']) ?></strong> and is not visible in the feed.
            It cannot be liked, commented on or reported.
        </div>
    <?php endif; ?>

    <article class="card feed-post">
        <header class="feed-post-head">
            <?php if ($is_youth): ?>
                <span class="feed-avatar" aria-hidden="true"><?= e(community_initials($post['organization_name'] ?? '')) ?></span>
                <div>
                    <strong><?= e($post['organization_name'] ?? '') ?></strong>
                    <div class="feed-meta"><?= e(community_format_date($post['created_at'])) ?></div>
                </div>
            <?php else: ?>
                <span class="feed-avatar" aria-hidden="true"><?= e(community_initials($post['author_name'])) ?></span>
                <div>
                    <a href="<?= e(url('profile.php?id=' . (int) $post['author_user_id'])) ?>"><strong><?= e($post['author_name']) ?></strong></a>
                    <?php if ($post['organization_id'] !== null): ?>
                        for <a href="<?= e(url('organization.php?id=' . (int) $post['organization_id'])) ?>"><?= e($post['organization_name']) ?></a>
                    <?php endif; ?>
                    <div class="feed-meta">
                        <?= e(community_format_date($post['created_at'])) ?>
                        <span class="badge feed-badge feed-badge--<?= e($post['status']) ?>"><?= e($post['status']) ?></span>
                        <?php if ($post['audience'] === 'youth_safe'): ?><span class="badge">youth-safe</span><?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </header>

        <p class="feed-body"><?= nl2br(e($post['body'])) ?></p>

        <?php if ($show_image): ?>
            <img class="feed-image" src="<?= e(url('image.php?post_id=' . $post_id)) ?>" alt="Image attached to this post">
        <?php endif; ?>

        <?php if ($can_engage): ?>
            <div class="feed-actions">
                <form method="post" action="<?= e(url('actions/community/like.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="post_id" value="<?= e((string) $post_id) ?>">
                    <input type="hidden" name="intent" value="<?= $likes['liked_by_me'] ? 'unlike' : 'like' ?>">
                    <button type="submit" class="btn btn-secondary" aria-pressed="<?= $likes['liked_by_me'] ? 'true' : 'false' ?>">
                        <?= $likes['liked_by_me'] ? 'Unlike' : 'Like' ?> (<?= e((string) $likes['like_count']) ?>)
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($is_author && !$is_youth && $post['status'] !== 'removed'): ?>
            <div class="feed-owner-tools">
                <?php if ($can_edit): ?>
                    <details class="feed-edit">
                        <summary>Edit post</summary>
                        <form method="post" action="<?= e(url('actions/community/save-post.php')) ?>" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="post_id" value="<?= e((string) $post_id) ?>">
                            <input type="hidden" name="organization_id" value="<?= e((string) (int) ($post['organization_id'] ?? 0)) ?>">
                            <div class="form-group">
                                <label for="edit-body">Post</label>
                                <textarea id="edit-body" name="body" rows="4" maxlength="2000" required><?= e($post['body']) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label for="edit-audience">Audience</label>
                                <select id="edit-audience" name="audience">
                                    <option value="adult" <?= $post['audience'] === 'adult' ? 'selected' : '' ?>>Adult members</option>
                                    <?php if ($post['organization_id'] !== null): ?>
                                        <option value="youth_safe" <?= $post['audience'] === 'youth_safe' ? 'selected' : '' ?>>Youth-safe (text only, reviewed)</option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="edit-image">Replace image (optional)</label>
                                <input type="hidden" name="MAX_FILE_SIZE" value="<?= e((string) COMMUNITY_IMAGE_MAX_BYTES) ?>">
                                <input id="edit-image" type="file" name="image" accept="image/jpeg,image/png">
                                <small class="feed-meta">Editing a post with an image, or a youth-safe post, sends it back for review.</small>
                            </div>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </form>
                    </details>
                <?php endif; ?>
                <form method="post" action="<?= e(url('actions/community/remove-post.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="post_id" value="<?= e((string) $post_id) ?>">
                    <button type="submit" class="btn btn-secondary feed-danger">Remove post</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if ($normal_view && !$is_author): ?>
            <details class="feed-report">
                <summary>Report this post</summary>
                <form method="post" action="<?= e(url('actions/community/report.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="target_type" value="post">
                    <input type="hidden" name="target_id" value="<?= e((string) $post_id) ?>">
                    <div class="form-group">
                        <label for="post-reason">Reason</label>
                        <select id="post-reason" name="reason" required>
                            <option value="harassment">Harassment</option>
                            <option value="unsafe_contact">Unsafe contact</option>
                            <option value="privacy">Privacy</option>
                            <option value="spam">Spam</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="post-details">Details (optional)</label>
                        <textarea id="post-details" name="details" maxlength="500" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary">Send report</button>
                </form>
            </details>
        <?php endif; ?>
    </article>

    <?php if ($can_engage): ?>
        <section class="card feed-comments" aria-labelledby="comments-heading">
            <h2 id="comments-heading">Comments (<?= e((string) count($comments)) ?>)</h2>

            <form method="post" action="<?= e(url('actions/community/comment.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="post_id" value="<?= e((string) $post_id) ?>">
                <div class="form-group">
                    <label for="comment-body">Add a comment</label>
                    <textarea id="comment-body" name="body" rows="2" maxlength="1000" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Comment</button>
            </form>

            <?php if (!$comments): ?>
                <p class="feed-meta">No comments yet.</p>
            <?php endif; ?>
            <ul class="feed-comment-list">
                <?php foreach ($comments as $comment): $cid = (int) $comment['id']; ?>
                    <li class="feed-comment">
                        <a href="<?= e(url('profile.php?id=' . (int) $comment['author_user_id'])) ?>"><strong><?= e($comment['author_name']) ?></strong></a>
                        <span class="feed-meta"><?= e(community_format_date($comment['created_at'])) ?></span>
                        <p><?= nl2br(e($comment['body'])) ?></p>
                        <?php if ((int) $comment['author_user_id'] === $viewer_id): ?>
                            <form method="post" action="<?= e(url('actions/community/remove-comment.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="comment_id" value="<?= e((string) $cid) ?>">
                                <button type="submit" class="btn btn-secondary feed-danger">Remove my comment</button>
                            </form>
                        <?php else: ?>
                            <details class="feed-report">
                                <summary>Report comment</summary>
                                <form method="post" action="<?= e(url('actions/community/report.php')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="target_type" value="comment">
                                    <input type="hidden" name="target_id" value="<?= e((string) $cid) ?>">
                                    <div class="form-group">
                                        <label for="c-reason-<?= e((string) $cid) ?>">Reason</label>
                                        <select id="c-reason-<?= e((string) $cid) ?>" name="reason" required>
                                            <option value="harassment">Harassment</option>
                                            <option value="unsafe_contact">Unsafe contact</option>
                                            <option value="privacy">Privacy</option>
                                            <option value="spam">Spam</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="c-details-<?= e((string) $cid) ?>">Details (optional)</label>
                                        <textarea id="c-details-<?= e((string) $cid) ?>" name="details" maxlength="500" rows="2"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-secondary">Send report</button>
                                </form>
                            </details>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
