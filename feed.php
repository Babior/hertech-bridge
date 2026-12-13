<?php
/**
 * feed.php - Community feed (owner: Precious)
 * GET only. Members only: adults get the full 3-column feed,
 * protected youth accounts get the curated text-only centre column.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$viewer   = require_login();                       // no public access
$is_youth = $viewer['account_type'] === 'youth';
$viewer_id = (int) $viewer['id'];

if ($is_youth) {
    $posts = community_get_youth_feed_posts($viewer);
} else {
    $posts         = community_get_feed_posts($viewer);
    $my_orgs       = community_get_postable_organizations($viewer_id);
    $my_unpublished = community_get_own_unpublished_posts($viewer_id);

    // Integrations: only used if the other module has been merged.
    $opportunities = null;
    if (function_exists('get_open_opportunities')) {
        $opportunities = get_open_opportunities(5);
        if (function_exists('can_view_opportunity')) {
            $opportunities = array_values(array_filter($opportunities,
                fn(array $o) => can_view_opportunity($viewer, $o)));
        }
    }
    $my_impact       = function_exists('get_user_impact') ? get_user_impact($viewer_id) : null;
    $platform_impact = function_exists('get_platform_impact') ? get_platform_impact() : null;
}

$page_title = 'Feed';
$active_nav = 'home';
require __DIR__ . '/includes/header.php';

/** Report form used under each post (youth and adults). */
function feed_report_form(int $post_id): void
{ ?>
    <details class="feed-report">
        <summary>Report this post</summary>
        <form method="post" action="<?= e(url('actions/community/report.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="target_type" value="post">
            <input type="hidden" name="target_id" value="<?= e((string) $post_id) ?>">
            <div class="form-group">
                <label for="reason-<?= e((string) $post_id) ?>">Reason</label>
                <select id="reason-<?= e((string) $post_id) ?>" name="reason" required>
                    <option value="harassment">Harassment</option>
                    <option value="unsafe_contact">Unsafe contact</option>
                    <option value="privacy">Privacy</option>
                    <option value="spam">Spam</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="details-<?= e((string) $post_id) ?>">Details (optional)</label>
                <textarea id="details-<?= e((string) $post_id) ?>" name="details" maxlength="500" rows="2"></textarea>
            </div>
            <button type="submit" class="btn btn-secondary">Send report</button>
        </form>
    </details>
<?php }
?>

<?php if ($is_youth): ?>
<!-- ================= YOUTH: curated centre column only ================= -->
<div class="feed-layout feed-layout--single">
    <section class="feed-main" aria-labelledby="feed-heading">
        <h1 id="feed-heading">Updates from verified organisations</h1>
        <?php if (!$posts): ?>
            <div class="card feed-empty"><p>No updates yet. Check back soon.</p></div>
        <?php endif; ?>
        <?php foreach ($posts as $post): ?>
            <article class="card feed-post">
                <header class="feed-post-head">
                    <span class="feed-avatar" aria-hidden="true"><?= e(community_initials($post['organization_name'])) ?></span>
                    <div>
                        <strong><?= e($post['organization_name']) ?></strong>
                        <div class="feed-meta"><?= e(community_format_date($post['created_at'])) ?></div>
                    </div>
                </header>
                <p class="feed-body"><?= nl2br(e($post['body'])) ?></p>
                <?php feed_report_form((int) $post['id']); ?>
            </article>
        <?php endforeach; ?>
    </section>
</div>

<?php else: ?>
<!-- ================= ADULT: 3-column feed ================= -->
<div class="feed-layout">

    <!-- Left: profile summary -->
    <aside class="feed-side feed-side--left" aria-label="Your profile">
        <div class="card feed-profile">
            <span class="feed-avatar feed-avatar--large" aria-hidden="true"><?= e(community_initials($viewer['full_name'])) ?></span>
            <h2 class="feed-profile-name"><a href="<?= e(url('profile.php')) ?>"><?= e($viewer['full_name']) ?></a></h2>
            <?php if (($viewer['headline'] ?? '') !== ''): ?>
                <p class="feed-meta"><?= e($viewer['headline']) ?></p>
            <?php endif; ?>
            <?php if ($my_impact !== null): ?>
                <p class="feed-impact-line">
                    <strong><?= e((string) round(((int) $my_impact['verified_minutes']) / 60, 1)) ?></strong> verified hours ·
                    <strong><?= e((string) (int) $my_impact['completed_activities']) ?></strong> activities
                </p>
            <?php else: ?>
                <p class="feed-meta">Impact summary not available yet.</p>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Centre: composer + posts -->
    <section class="feed-main" aria-labelledby="feed-heading">
        <h1 id="feed-heading" class="feed-title">Community feed</h1>

        <div class="card feed-composer">
            <h2>Share an update</h2>
            <form method="post" action="<?= e(url('actions/community/save-post.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="post_id" value="0">
                <div class="form-group">
                    <label for="post-body">Post</label>
                    <textarea id="post-body" name="body" rows="3" maxlength="2000" required></textarea>
                </div>
                <div class="feed-composer-row">
                    <div class="form-group">
                        <label for="post-org">Post as</label>
                        <select id="post-org" name="organization_id">
                            <option value="0">Myself</option>
                            <?php foreach ($my_orgs as $org): ?>
                                <option value="<?= e((string) $org['id']) ?>"><?= e($org['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="post-audience">Audience</label>
                        <select id="post-audience" name="audience">
                            <option value="adult">Adult members</option>
                            <?php if ($my_orgs): ?>
                                <option value="youth_safe">Youth-safe (organisation text only, reviewed)</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="post-image">Image (optional, JPG or PNG, max 2 MB)</label>
                    <input type="hidden" name="MAX_FILE_SIZE" value="<?= e((string) COMMUNITY_IMAGE_MAX_BYTES) ?>">
                    <input id="post-image" type="file" name="image" accept="image/jpeg,image/png">
                    <small class="feed-meta">Posts with images or youth-safe posts are checked by a moderator first. No photos of real children.</small>
                </div>
                <button type="submit" class="btn btn-primary">Post</button>
            </form>
        </div>

        <?php if ($my_unpublished): ?>
            <div class="card feed-review-list">
                <h2>Your posts in review</h2>
                <ul>
                    <?php foreach ($my_unpublished as $item): ?>
                        <li>
                            <span class="badge feed-badge feed-badge--<?= e($item['status']) ?>"><?= e($item['status']) ?></span>
                            <a href="<?= e(url('post.php?id=' . (int) $item['id'])) ?>">
                                <?= e(function_exists('mb_strimwidth') ? mb_strimwidth($item['body'], 0, 80, '…', 'UTF-8') : substr($item['body'], 0, 80)) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$posts): ?>
            <div class="card feed-empty"><p>No posts yet. Be the first to share an update.</p></div>
        <?php endif; ?>

        <?php foreach ($posts as $post): $pid = (int) $post['id']; ?>
            <article class="card feed-post">
                <header class="feed-post-head">
                    <span class="feed-avatar" aria-hidden="true"><?= e(community_initials($post['author_name'])) ?></span>
                    <div>
                        <a href="<?= e(url('profile.php?id=' . (int) $post['author_user_id'])) ?>"><strong><?= e($post['author_name']) ?></strong></a>
                        <?php if ($post['organization_id'] !== null): ?>
                            for <a href="<?= e(url('organization.php?id=' . (int) $post['organization_id'])) ?>"><?= e($post['organization_name']) ?></a>
                        <?php endif; ?>
                        <div class="feed-meta">
                            <?= e(community_format_date($post['created_at'])) ?>
                            <?php if ($post['audience'] === 'youth_safe'): ?><span class="badge">youth-safe</span><?php endif; ?>
                        </div>
                    </div>
                </header>

                <p class="feed-body"><?= nl2br(e($post['body'])) ?></p>

                <?php if ($post['image_key'] !== null): ?>
                    <img class="feed-image" src="<?= e(url('image.php?post_id=' . $pid)) ?>" alt="Image attached to this post" loading="lazy">
                <?php endif; ?>

                <div class="feed-actions">
                    <form method="post" action="<?= e(url('actions/community/like.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="post_id" value="<?= e((string) $pid) ?>">
                        <?php if ($post['liked_by_me']): ?>
                            <input type="hidden" name="intent" value="unlike">
                            <button type="submit" class="btn btn-secondary" aria-pressed="true">Unlike (<?= e((string) (int) $post['like_count']) ?>)</button>
                        <?php else: ?>
                            <input type="hidden" name="intent" value="like">
                            <button type="submit" class="btn btn-secondary" aria-pressed="false">Like (<?= e((string) (int) $post['like_count']) ?>)</button>
                        <?php endif; ?>
                    </form>
                    <a class="btn btn-secondary" href="<?= e(url('post.php?id=' . $pid)) ?>">Comments (<?= e((string) (int) $post['comment_count']) ?>)</a>
                </div>
                <?php feed_report_form($pid); ?>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- Right: opportunities + platform impact -->
    <aside class="feed-side feed-side--right" aria-label="Opportunities and impact">
        <div class="card feed-opps">
            <h2>Open opportunities</h2>
            <?php if ($opportunities === null): ?>
                <p class="feed-meta">Opportunities will appear here once that module is connected.</p>
            <?php elseif (!$opportunities): ?>
                <p class="feed-meta">No open opportunities right now.</p>
            <?php else: ?>
                <ul class="feed-opps-list">
                    <?php foreach ($opportunities as $opp): ?>
                        <li>
                            <a href="<?= e(url('opportunity.php?id=' . (int) $opp['id'])) ?>"><?= e($opp['title']) ?></a>
                            <div class="feed-meta"><?= e(community_format_date($opp['starts_at'])) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?= e(url('discover.php')) ?>">See all</a>
            <?php endif; ?>
        </div>

        <div class="card feed-impact">
            <h2>Platform impact</h2>
            <?php if ($platform_impact === null): ?>
                <p class="feed-meta">Impact totals will appear here once that module is connected.</p>
            <?php else: ?>
                <p><strong><?= e((string) (int) $platform_impact['completed_activities']) ?></strong> completed activities</p>
                <p><strong><?= e((string) round(((int) $platform_impact['verified_minutes']) / 60, 1)) ?></strong> verified volunteer hours</p>
                <a href="<?= e(url('impact.php')) ?>">View impact</a>
            <?php endif; ?>
        </div>
    </aside>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
