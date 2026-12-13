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
if (!$is_youth_view) {
    $skills = split_skills($profile['skills']);
    $impact = get_profile_impact((int) $profile['id']);
    if (!$is_own_profile) {
        $is_following = is_following_user((int) $viewer['id'], (int) $profile['id']);
    }
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($is_youth_view) : ?>
<section class="card narrow">
    <div class="profile-header">
        <span class="avatar avatar-large" aria-hidden="true"><?php echo e(user_initials($profile['full_name'])); ?></span>
        <div>
            <h1><?php echo e($profile['full_name']); ?></h1>
            <p class="muted">Protected demo account</p>
        </div>
    </div>
    <p class="muted" style="margin-top: 16px;">This account can read the curated feed and report posts. It has no public profile details.</p>
</section>
<?php else : ?>
<section class="card">
    <div class="profile-header">
        <span class="avatar avatar-large" aria-hidden="true"><?php echo e(user_initials($profile['full_name'])); ?></span>
        <div>
            <h1><?php echo e($profile['full_name']); ?></h1>
<?php if ($profile['headline'] !== '') : ?>
            <p><?php echo e($profile['headline']); ?></p>
<?php endif; ?>
            <p class="muted">
                <?php echo e($profile['affiliation']); ?>
<?php if ($profile['affiliation'] !== '' && $profile['location'] !== '') : ?> &middot; <?php endif; ?>
                <?php echo e($profile['location']); ?>
            </p>
        </div>
    </div>

    <div class="profile-actions">
<?php if ($is_own_profile) : ?>
        <a class="btn btn-primary" href="<?php echo e(url('profile-edit.php')); ?>">Edit profile</a>
<?php else : ?>
<?php print_follow_button('user', (int) $profile['id'], $is_following, $profile['full_name']); ?>
<?php print_block_button((int) $profile['id'], false, $profile['full_name']); ?>
<?php endif; ?>
    </div>
</section>

<section class="card" aria-labelledby="impact-heading">
    <h2 id="impact-heading">Volunteer impact</h2>
<?php if ($impact !== null) : ?>
    <div class="stat-grid">
        <div class="card stat-card">
            <div class="stat-number"><?php echo e(number_format(((int) ($impact['verified_minutes'] ?? 0)) / 60, 1)); ?></div>
            <div>Verified hours</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number"><?php echo e((string) (int) ($impact['completed_activities'] ?? 0)); ?></div>
            <div>Completed activities</div>
        </div>
    </div>
<?php else : ?>
    <div class="empty-state">Volunteer impact is not available yet. It will appear here once the impact module is connected.</div>
<?php endif; ?>
</section>

<section class="card" aria-labelledby="about-heading">
    <h2 id="about-heading">About</h2>
<?php if ($profile['bio'] !== null && $profile['bio'] !== '') : ?>
    <p class="bio-text"><?php echo e($profile['bio']); ?></p>
<?php else : ?>
    <p class="muted"><?php echo $is_own_profile ? 'You have not written a bio yet.' : 'This member has not written a bio yet.'; ?></p>
<?php endif; ?>

    <h3>Skills</h3>
<?php if ($skills) : ?>
    <ul class="chip-list">
<?php foreach ($skills as $skill) : ?>
        <li><span class="badge"><?php echo e($skill); ?></span></li>
<?php endforeach; ?>
    </ul>
<?php else : ?>
    <p class="muted"><?php echo $is_own_profile ? 'You have not added any skills yet.' : 'No skills listed.'; ?></p>
<?php endif; ?>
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

<?php require __DIR__ . '/includes/footer.php'; ?>
