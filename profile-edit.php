<?php
// profile-edit.php: edit your own profile (adults only).
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();

// If the last save failed, show what the person typed. Otherwise show the saved values.
$old = old_input_values();
$field = function (string $name) use ($old, $viewer): string {
    return (string) ($old[$name] ?? $viewer[$name] ?? '');
};

$page_title = 'Edit profile';
$active_nav = 'profile';

require __DIR__ . '/includes/header.php';
?>

<div class="medium"><a class="back-link" href="<?php echo e(url('profile.php')); ?>"><?php echo icon('back', 'icon icon-sm'); ?>Your profile</a></div>
<section class="card medium">
    <h1>Edit profile</h1>
    <p class="muted">Other adult members can see this information. Your email address and birth date are never shown.</p>

    <form method="post" action="<?php echo e(url('actions/identity/update-profile.php')); ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

        <div class="form-group">
            <label for="full_name">Full name</label>
            <input type="text" id="full_name" name="full_name" maxlength="100" required value="<?php echo e($field('full_name')); ?>">
        </div>

        <div class="form-group">
            <label for="headline">Headline</label>
            <input type="text" id="headline" name="headline" maxlength="120" value="<?php echo e($field('headline')); ?>">
            <p class="form-hint">For example: Software engineer and mentor. Up to 120 characters.</p>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="affiliation">Affiliation</label>
                <input type="text" id="affiliation" name="affiliation" maxlength="120" value="<?php echo e($field('affiliation')); ?>">
                <p class="form-hint">Your school, university or workplace.</p>
            </div>

            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" maxlength="100" value="<?php echo e($field('location')); ?>">
                <p class="form-hint">City or region only, for example Accra. Please do not add a street address.</p>
            </div>
        </div>

        <div class="form-group">
            <label for="skills">Skills</label>
            <input type="text" id="skills" name="skills" maxlength="255" value="<?php echo e($field('skills')); ?>">
            <p class="form-hint">Separate skills with commas, for example: Python, Teaching, Public speaking.</p>
        </div>

        <div class="form-group">
            <label for="bio">Bio</label>
            <textarea id="bio" name="bio" maxlength="1000" data-autogrow><?php echo e($field('bio')); ?></textarea>
            <small class="char-count" data-count-for="bio"></small>
            <p class="form-hint">Up to 1000 characters. Plain text only.</p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save profile</button>
            <a class="btn btn-secondary" href="<?php echo e(url('profile.php')); ?>">Cancel</a>
        </div>
    </form>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
