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
    $posts          = community_get_feed_posts($viewer);
    $my_orgs        = community_get_postable_organizations($viewer_id);
    $my_unpublished = community_get_own_unpublished_posts($viewer_id);

    // Integrations: only used if the other module has been merged.
    $opportunities = null;
    if (function_exists('get_open_opportunities')) {
        $opportunities = get_open_opportunities(20);
        if (function_exists('can_view_opportunity')) {
            $opportunities = array_values(array_filter($opportunities,
                fn(array $o) => can_view_opportunity($viewer, $o)));
        }
        $opportunities = array_slice($opportunities, 0, 3);
    }
    $my_impact       = function_exists('get_user_impact') ? get_user_impact($viewer_id) : null;
    $platform_impact = function_exists('get_platform_impact') ? get_platform_impact() : null;

    // Headlines shown under each author's name
    $headlines = [];
    $author_ids = array_values(array_unique(array_map(fn(array $p) => (int) $p['author_user_id'], $posts)));
    if ($author_ids) {
        $marks = implode(',', array_fill(0, count($author_ids), '?'));
        foreach (identity_query("SELECT id, headline FROM users WHERE id IN ($marks)", $author_ids) as $row) {
            $headlines[(int) $row['id']] = $row['headline'];
        }
    }

    // The next activity this person signed up for
    $next = identity_query(
        "SELECT a.status, p.id, p.title, p.starts_at, o.name AS organization_name
         FROM applications a
         JOIN opportunities p ON p.id = a.opportunity_id
         JOIN organizations o ON o.id = p.organization_id
         WHERE a.user_id = ? AND a.status IN ('accepted', 'pending')
           AND p.starts_at > UTC_TIMESTAMP() AND p.status <> 'cancelled'
         ORDER BY p.starts_at LIMIT 1",
        [$viewer_id]
    )->fetch();

    // For organisers: people and hours waiting for a decision
    $to_do = [];
    if ($my_orgs) {
        $to_do = identity_query(
            "SELECT p.id, p.title,
                    SUM(a.status = 'pending') AS waiting_people,
                    SUM(a.hours_status = 'submitted') AS waiting_hours
             FROM opportunities p
             JOIN organizations o ON o.id = p.organization_id
             JOIN applications a ON a.opportunity_id = p.id
             WHERE o.owner_user_id = ? AND o.status = 'verified' AND p.status <> 'cancelled'
             GROUP BY p.id, p.title
             HAVING waiting_people > 0 OR waiting_hours > 0
             ORDER BY p.id LIMIT 4",
            [$viewer_id]
        )->fetchAll();
    }

    $following = (int) identity_query(
        'SELECT (SELECT COUNT(*) FROM follows WHERE follower_id = ?) + (SELECT COUNT(*) FROM organization_follows WHERE user_id = ?)',
        [$viewer_id, $viewer_id]
    )->fetchColumn();
    $suggestions = array_slice(array_values(array_filter(
        search_people($viewer_id, '', 30),
        fn(array $p) => !$p['is_following']
    )), 0, 3);

    $hour = (int) date('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $first_name = explode(' ', trim($viewer['full_name']))[0];
}

$page_title = 'Feed';
$active_nav = 'home';
require __DIR__ . '/includes/header.php';

/** Report form used under each post (youth and adults). */
function feed_report_form(int $post_id): void
{ ?>
    <details class="feed-report">
        <summary><?= icon('flag', 'icon icon-sm') ?>Report this post</summary>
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
            <button type="submit" class="btn btn-secondary btn-sm">Send report</button>
        </form>
    </details>
<?php }
?>

<?php if ($is_youth): ?>
<!-- ================= YOUTH: curated centre column only ================= -->
<div class="feed-layout feed-layout--single">
    <section class="feed-main" aria-labelledby="feed-heading">
        <div>
            <h1 id="feed-heading">Updates from verified organisations</h1>
            <p class="muted">Short notes from organisations we have checked. If something worries you, report it.</p>
        </div>
        <?php if (!$posts): ?>
            <?= empty_state('message', 'No updates yet', 'Check back soon.') ?>
        <?php endif; ?>
        <?php foreach ($posts as $post): ?>
            <article class="card feed-post">
                <header class="feed-post-head">
                    <?= avatar($post['organization_name'], 'avatar-square') ?>
                    <div class="feed-post-who">
                        <strong><?= e($post['organization_name']) ?></strong><?= verified_mark() ?>
                        <div class="feed-meta" title="<?= e(community_format_date($post['created_at'])) ?>"><?= e(time_ago($post['created_at'])) ?></div>
                    </div>
                </header>
                <p class="feed-body"><?= nl2br(e($post['body'])) ?></p>
                <div class="feed-post-foot"><?php feed_report_form((int) $post['id']); ?></div>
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
            <div class="feed-profile-cover"><?= cover_art($viewer_id) ?></div>
            <div class="feed-profile-body">
                <?= avatar($viewer['full_name'], 'avatar-lg') ?>
                <h2 class="feed-profile-name"><a href="<?= e(url('profile.php')) ?>"><?= e($viewer['full_name']) ?></a></h2>
                <p class="feed-meta"><?= e(($viewer['headline'] ?? '') !== '' ? $viewer['headline'] : 'Add a headline to your profile') ?></p>
                <?php if ($my_impact !== null): ?>
                    <?php [$goal_hours, $goal_percent] = hours_milestone((int) $my_impact['verified_minutes']); ?>
                    <div class="feed-figures">
                        <div><strong><?= e(impact_hours((int) $my_impact['verified_minutes'])) ?></strong><span>hours</span></div>
                        <div><strong><?= e((string) (int) $my_impact['completed_activities']) ?></strong><span>activities</span></div>
                        <div><strong><?= e((string) $following) ?></strong><span>following</span></div>
                    </div>
                    <div class="feed-goal">
                        <progress class="meter meter-accent" max="100" value="<?= (int) $goal_percent ?>" aria-label="Progress to your next milestone"></progress>
                        Next milestone: <?= (int) $goal_hours ?> verified hours
                    </div>
                <?php endif; ?>
                <ul class="feed-links">
                    <li><a href="<?= e(url('record.php')) ?>"><?= icon('award') ?>Volunteer record</a></li>
                    <li><a href="<?= e(url('activity.php')) ?>"><?= icon('calendar') ?>My activity</a></li>
                    <li><a href="<?= e(url('organizations.php')) ?>"><?= icon('building') ?>Organisations</a></li>
                </ul>
            </div>
        </div>
        <div class="card feed-tip">
            <?= icon('shield') ?>
            <p>Arrange visits through the organiser, never one to one with a child. Report anything that worries you.</p>
        </div>
    </aside>

    <!-- Centre: composer + posts -->
    <section class="feed-main" aria-labelledby="feed-heading">
        <div class="feed-greeting">
            <h1 id="feed-heading"><?= e($greeting . ', ' . $first_name) ?></h1>
            <p>Here is what your community is doing.</p>
        </div>

        <div class="card feed-composer">
            <h2>Share an update</h2>
            <form method="post" action="<?= e(url('actions/community/save-post.php')) ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="post_id" value="0">
                <div class="feed-composer-top">
                    <?= avatar($viewer['full_name']) ?>
                    <label class="visually-hidden" for="post-body">Your update</label>
                    <textarea id="post-body" name="body" rows="2" maxlength="2000" required data-autogrow placeholder="Share an update with the community"></textarea>
                </div>
                <small class="char-count" data-count-for="post-body"></small>
                <img id="post-preview" class="feed-preview" alt="Preview of the picture you chose">
                <div class="feed-composer-options">
                    <label class="visually-hidden" for="post-org">Post as</label>
                    <select id="post-org" name="organization_id">
                        <option value="0">As myself</option>
                        <?php foreach ($my_orgs as $org): ?>
                            <option value="<?= e((string) $org['id']) ?>">As <?= e($org['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="visually-hidden" for="post-audience">Audience</label>
                    <select id="post-audience" name="audience">
                        <option value="adult">For adult members</option>
                        <?php if ($my_orgs): ?>
                            <option value="youth_safe">Youth-safe (organisation text only, reviewed)</option>
                        <?php endif; ?>
                    </select>
                    <label class="feed-file">
                        <?= icon('image', 'icon icon-sm') ?>Photo
                        <input type="hidden" name="MAX_FILE_SIZE" value="<?= e((string) COMMUNITY_IMAGE_MAX_BYTES) ?>">
                        <input type="file" name="image" accept="image/jpeg,image/png" data-preview="post-preview">
                    </label>
                    <button type="submit" class="btn btn-primary">Post</button>
                </div>
                <p class="feed-composer-note feed-meta">JPG or PNG up to 2 MB. Posts with pictures, and youth-safe posts, are checked by a moderator first. No photos of real children.</p>
            </form>
        </div>

        <?php if ($my_unpublished): ?>
            <div class="card feed-review-list">
                <div class="card-head"><h2>Your posts in review</h2></div>
                <ul>
                    <?php foreach ($my_unpublished as $item): ?>
                        <li>
                            <span class="badge feed-badge feed-badge--<?= e($item['status']) ?>"><?= e($item['status']) ?></span>
                            <a href="<?= e(url('post.php?id=' . (int) $item['id'])) ?>"><?= e(mb_strimwidth($item['body'], 0, 80, '…', 'UTF-8')) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$posts): ?>
            <?= empty_state('message', 'No posts yet', 'Be the first to share an update.') ?>
        <?php endif; ?>

        <?php foreach ($posts as $post): $pid = (int) $post['id']; ?>
            <article class="card feed-post">
                <header class="feed-post-head">
                    <?= avatar($post['author_name']) ?>
                    <div class="feed-post-who">
                        <a href="<?= e(url('profile.php?id=' . (int) $post['author_user_id'])) ?>"><?= e($post['author_name']) ?></a>
                        <?php if ($post['organization_id'] !== null): ?>
                            <span class="feed-org">for <a href="<?= e(url('organization.php?id=' . (int) $post['organization_id'])) ?>"><?= e($post['organization_name']) ?></a><?= verified_mark() ?></span>
                        <?php endif; ?>
                        <div class="feed-meta">
                            <?= e($headlines[(int) $post['author_user_id']] ?? '') ?>
                            <?= ($headlines[(int) $post['author_user_id']] ?? '') !== '' ? '·' : '' ?>
                            <span title="<?= e(community_format_date($post['created_at'])) ?>"><?= e(time_ago($post['created_at'])) ?></span>
                            <?php if ($post['audience'] === 'youth_safe'): ?><span class="badge badge-teal">youth-safe</span><?php endif; ?>
                        </div>
                    </div>
                </header>

                <p class="feed-body"><?= nl2br(e($post['body'])) ?></p>

                <?php if ($post['image_key'] !== null): ?>
                    <img class="feed-image" src="<?= e(url('image.php?post_id=' . $pid)) ?>" alt="Image attached to this post" loading="lazy">
                <?php endif; ?>

                <div class="feed-post-foot">
                    <div class="feed-actions">
                        <form method="post" action="<?= e(url('actions/community/like.php')) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="post_id" value="<?= e((string) $pid) ?>">
                            <?php if ($post['liked_by_me']): ?>
                                <input type="hidden" name="intent" value="unlike">
                                <button type="submit" class="btn btn-ghost btn-sm" aria-pressed="true"><?= icon('heart', 'icon icon-sm') ?>Unlike (<?= e((string) (int) $post['like_count']) ?>)</button>
                            <?php else: ?>
                                <input type="hidden" name="intent" value="like">
                                <button type="submit" class="btn btn-ghost btn-sm" aria-pressed="false"><?= icon('heart', 'icon icon-sm') ?>Like (<?= e((string) (int) $post['like_count']) ?>)</button>
                            <?php endif; ?>
                        </form>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('post.php?id=' . $pid)) ?>"><?= icon('message', 'icon icon-sm') ?>Comments (<?= e((string) (int) $post['comment_count']) ?>)</a>
                    </div>
                    <?php feed_report_form($pid); ?>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <!-- Right: what to do next -->
    <aside class="feed-side feed-side--right" aria-label="Opportunities and impact">
        <?php if ($to_do): ?>
        <div class="card feed-todo">
            <div class="card-head"><h2>Waiting for you</h2></div>
            <?php foreach ($to_do as $item): ?>
                <?php if ((int) $item['waiting_people'] > 0): ?>
                    <p><a href="<?= e(url('manage-applications.php?id=' . (int) $item['id'])) ?>"><?= e((string) (int) $item['waiting_people']) ?> application<?= (int) $item['waiting_people'] === 1 ? '' : 's' ?></a> to review for <?= e($item['title']) ?></p>
                <?php endif; ?>
                <?php if ((int) $item['waiting_hours'] > 0): ?>
                    <p><a href="<?= e(url('manage-impact.php?id=' . (int) $item['id'])) ?>"><?= e((string) (int) $item['waiting_hours']) ?> hour claim<?= (int) $item['waiting_hours'] === 1 ? '' : 's' ?></a> on <?= e($item['title']) ?></p>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($next): ?>
        <div class="card">
            <div class="card-head"><h2>Your next activity</h2><a href="<?= e(url('activity.php')) ?>">All</a></div>
            <?php [$day, $month] = opp_date_parts($next['starts_at']); ?>
            <ul class="feed-list">
                <li>
                    <span class="feed-date" aria-hidden="true"><strong><?= e($day) ?></strong><span><?= e($month) ?></span></span>
                    <div>
                        <a href="<?= e(url('activity.php')) ?>"><?= e($next['title']) ?></a>
                        <div class="feed-meta"><?= e($next['organization_name']) ?></div>
                        <?= opp_status_badge($next['status']) ?>
                    </div>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <div class="card feed-opps">
            <div class="card-head"><h2>Open opportunities</h2><a href="<?= e(url('discover.php')) ?>">See all</a></div>
            <?php if ($opportunities === null): ?>
                <p class="feed-meta">Opportunities will appear here once that module is connected.</p>
            <?php elseif (!$opportunities): ?>
                <p class="feed-meta">No open opportunities right now.</p>
            <?php else: ?>
                <ul class="feed-list">
                    <?php foreach ($opportunities as $opp): ?>
                        <?php [$day, $month] = opp_date_parts($opp['starts_at']); ?>
                        <li>
                            <span class="feed-date" aria-hidden="true"><strong><?= e($day) ?></strong><span><?= e($month) ?></span></span>
                            <div>
                                <a href="<?= e(url('opportunity.php?id=' . (int) $opp['id'])) ?>"><?= e($opp['title']) ?></a>
                                <div class="feed-meta"><?= e($opp['organization_name']) ?> · <?= e((string) opp_spots_left($opp)) ?> places left</div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php if ($platform_impact !== null): ?>
        <div class="card feed-impact">
            <div class="card-head"><h2>Impact so far</h2><a href="<?= e(url('impact.php')) ?>">Details</a></div>
            <dl class="figure-list">
                <div><dt>Activities</dt><dd><?= e((string) (int) $platform_impact['completed_activities']) ?></dd></div>
                <div><dt>Volunteer hours</dt><dd><?= e(impact_hours((int) $platform_impact['verified_minutes'])) ?></dd></div>
                <div><dt>Girls' attendances</dt><dd><?= e((string) (int) $platform_impact['girls_attendances']) ?></dd></div>
                <div><dt>Volunteers</dt><dd><?= e((string) (int) $platform_impact['active_volunteers']) ?></dd></div>
            </dl>
        </div>
        <?php endif; ?>

        <?php if ($suggestions): ?>
        <div class="card">
            <div class="card-head"><h2>People to follow</h2><a href="<?= e(url('network.php')) ?>">More</a></div>
            <ul class="feed-list">
                <?php foreach ($suggestions as $person): ?>
                    <li>
                        <?= avatar($person['full_name'], 'avatar-sm') ?>
                        <div>
                            <a href="<?= e(url('profile.php?id=' . (int) $person['id'])) ?>"><?= e($person['full_name']) ?></a>
                            <div class="feed-meta"><?= e($person['headline']) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
    </aside>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
