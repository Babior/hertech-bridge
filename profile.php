<?php
// profile.php?id=...  Shows one profile. No id means your own profile.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_login();

// Which profile? Missing id = me. A bad id is treated like a profile that does not exist.
if (!isset($_GET['id'])) {
    $profile_id = (int) $viewer['id'];
} else {
    $profile_id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($profile_id === false) {
        show_error_page(404, 'That profile is not available.');
    }
}

$profile = get_profile_user((int) $profile_id);

// One check covers: missing user, suspended user, youth, and blocked pairs
if ($profile === null || !can_view_profile($viewer, $profile)) {
    show_error_page(404, 'That profile is not available.');
}

$is_own_profile = (int) $profile['id'] === (int) $viewer['id'];
$is_youth_view = $profile['account_type'] === 'youth';   // only possible for a youth looking at themself

$page_title = $is_own_profile ? 'Your profile' : $profile['full_name'];
$active_nav = $is_own_profile ? 'profile' : 'network';

$skills = [];
$impact = null;
$is_following = false;
$organizations = [];
$posts = [];
if (!$is_youth_view) {
    $skills = split_skills($profile['skills']);
    $impact = get_profile_impact((int) $profile['id']);
    if (!$is_own_profile) {
        $is_following = is_following_user((int) $viewer['id'], (int) $profile['id']);
    }
    // Verified organisations run by this person
    $organizations = identity_query(
        "SELECT id, name, type, location FROM organizations WHERE owner_user_id = ? AND status = 'verified' ORDER BY name, id",
        [(int) $profile['id']]
    )->fetchAll();
    // Their recent updates, taken from the feed this viewer is allowed to see
    if (function_exists('community_get_feed_posts')) {
        $posts = array_slice(array_values(array_filter(
            community_get_feed_posts($viewer),
            fn(array $p): bool => (int) $p['author_user_id'] === (int) $profile['id']
        )), 0, 3);
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($is_youth_view) : ?>
<section class="card narrow error-page">
    <?php echo avatar($profile['full_name'], 'avatar-lg'); ?>
    <h1><?php echo e($profile['full_name']); ?></h1>
    <p class="muted">Protected account</p>
    <p class="muted">This account can read the curated feed and report posts. It has no public profile details.</p>
</section>
<?php else : ?>
<section class="card profile-card">
    <div class="org-cover"><?php echo cover_art((int) $profile['id']); ?></div>
    <div class="org-head">
        <?php echo avatar($profile['full_name'], 'avatar-xl'); ?>
        <div class="org-head-text">
            <h1><?php echo e($profile['full_name']); ?></h1>
<?php if ($profile['headline'] !== '') : ?>
            <p><?php echo e($profile['headline']); ?></p>
<?php endif; ?>
            <p class="muted small-text"><?php echo e(implode(' · ', array_filter([$profile['affiliation'], $profile['location']]))); ?></p>
        </div>
        <div class="org-head-actions">
<?php if ($is_own_profile) : ?>
            <a class="btn btn-primary" href="<?php echo e(url('profile-edit.php')); ?>"><?php echo icon('edit'); ?>Edit profile</a>
<?php else : ?>
<?php print_follow_button('user', (int) $profile['id'], $is_following, $profile['full_name']); ?>
<?php print_block_button((int) $profile['id'], false, $profile['full_name']); ?>
<?php endif; ?>
        </div>
    </div>
</section>

<div class="split">
    <div>
        <section class="card" aria-labelledby="about-heading">
            <div class="card-head"><h2 id="about-heading">About</h2></div>
<?php if ($profile['bio'] !== null && $profile['bio'] !== '') : ?>
            <p class="bio-text"><?php echo e($profile['bio']); ?></p>
<?php else : ?>
            <p class="muted"><?php echo $is_own_profile ? 'You have not written a bio yet.' : 'This member has not written a bio yet.'; ?></p>
<?php endif; ?>
        </section>

        <section class="card" aria-labelledby="skills-heading">
            <div class="card-head"><h2 id="skills-heading">Skills</h2></div>
<?php if ($skills) : ?>
            <ul class="chip-list">
<?php foreach ($skills as $skill) : ?>
                <li><a class="chip" href="<?php echo e(url('network.php?q=' . rawurlencode($skill))); ?>"><?php echo e($skill); ?></a></li>
<?php endforeach; ?>
            </ul>
<?php else : ?>
            <p class="muted"><?php echo $is_own_profile ? 'You have not added any skills yet.' : 'No skills listed.'; ?></p>
<?php endif; ?>
        </section>

<?php if ($posts) : ?>
        <section class="card" aria-labelledby="posts-heading">
            <div class="card-head"><h2 id="posts-heading">Recent updates</h2></div>
            <ul class="person-list">
<?php foreach ($posts as $post) : ?>
                <li class="person-row">
                    <div class="person-info">
                        <p class="bio-text"><?php echo e(mb_strimwidth($post['body'], 0, 220, '…', 'UTF-8')); ?></p>
                        <a class="small-text" href="<?php echo e(url('post.php?id=' . (int) $post['id'])); ?>"><?php echo e(time_ago($post['created_at'])); ?> &middot; <?php echo (int) $post['like_count']; ?> likes &middot; <?php echo (int) $post['comment_count']; ?> comments</a>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>
    </div>

    <aside aria-label="Volunteering">
        <section class="card" aria-labelledby="impact-heading">
            <div class="card-head"><h2 id="impact-heading">Volunteer impact</h2>
<?php if ($is_own_profile) : ?>
                <a href="<?php echo e(url('record.php')); ?>">View record</a>
<?php endif; ?>
            </div>
<?php if ($impact !== null) : ?>
<?php [$goal_hours, $goal_percent] = hours_milestone((int) ($impact['verified_minutes'] ?? 0)); ?>
            <dl class="figure-list">
                <div><dt>Verified hours</dt><dd><?php echo e(impact_hours((int) ($impact['verified_minutes'] ?? 0))); ?></dd></div>
                <div><dt>Completed activities</dt><dd><?php echo (int) ($impact['completed_activities'] ?? 0); ?></dd></div>
            </dl>
            <p class="small-text muted">Next milestone: <?php echo $goal_hours; ?> hours</p>
            <progress class="meter meter-accent" max="100" value="<?php echo $goal_percent; ?>" aria-label="Progress to the next milestone"></progress>
<?php else : ?>
            <p class="muted">Volunteer impact is not available yet.</p>
<?php endif; ?>
        </section>

<?php if ($organizations) : ?>
        <section class="card" aria-labelledby="runs-heading">
            <div class="card-head"><h2 id="runs-heading"><?php echo $is_own_profile ? 'Your organisations' : 'Runs'; ?></h2></div>
            <ul class="person-list">
<?php foreach ($organizations as $organization) : ?>
                <li class="person-row">
                    <?php echo avatar($organization['name'], 'avatar-sm avatar-square'); ?>
                    <div class="person-info">
                        <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a><?php echo verified_mark(); ?>
                        <div class="muted small-text"><?php echo e($organization['location']); ?></div>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>

<?php if (!$is_own_profile) : ?>
        <details class="card report-member">
            <summary>Report this member</summary>
            <form method="post" action="<?php echo e(url('actions/community/report.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="target_type" value="user">
                <input type="hidden" name="target_id" value="<?php echo e((string) (int) $profile['id']); ?>">
                <div class="form-group">
                    <label for="report-reason">Reason</label>
                    <select id="report-reason" name="reason" required>
                        <option value="harassment">Harassment</option>
                        <option value="unsafe_contact">Unsafe contact</option>
                        <option value="privacy">Privacy</option>
                        <option value="spam">Spam</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="report-details">Details (optional)</label>
                    <textarea id="report-details" name="details" maxlength="500"></textarea>
                </div>
                <button type="submit" class="btn btn-secondary">Send report</button>
            </form>
        </details>
<?php endif; ?>
    </aside>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
