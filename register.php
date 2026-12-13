<?php
// register.php: registration form for new adult members (guests only).
require_once __DIR__ . '/includes/bootstrap.php';

// Someone who is already logged in does not need this page
if (current_user() !== null) {
    redirect('feed.php');
}

// Read what the visitor typed last time BEFORE the header clears the flash
$old = old_input_values();

$page_title = 'Create an account';
$active_nav = '';

// The newest allowed birth date (18 years ago) helps the date picker, the server checks again
$latest_birth_date = (new DateTimeImmutable('today'))->modify('-18 years')->format('Y-m-d');

require __DIR__ . '/includes/header.php';
?>

<section class="card auth">
    <div class="auth-aside">
        <?php echo bridge_art(); ?>
    </div>
    <div class="auth-main">
        <h1>Create an account</h1>
        <p class="muted">For adults (18 and older). Your birth date is only used to check your age and is never shown.</p>

        <form method="post" action="<?php echo e(url('actions/identity/register.php')); ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

            <div class="form-group">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" maxlength="100" autocomplete="name" required
                       value="<?php echo e($old['full_name'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required
                       value="<?php echo e($old['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                <p class="form-hint">8 to 72 characters.</p>
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirm password</label>
                <input type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" autocomplete="new-password" required>
            </div>

            <div class="form-group">
                <label for="birth_date">Birth date</label>
                <input type="date" id="birth_date" name="birth_date" max="<?php echo e($latest_birth_date); ?>" autocomplete="bday" required
                       value="<?php echo e($old['birth_date'] ?? ''); ?>">
            </div>

            <div class="form-group checkbox-row">
                <input type="checkbox" id="accept_terms" name="accept_terms" value="1" required>
                <label for="accept_terms">I am at least 18 years old and I accept the <a href="<?php echo e(url('policies.php')); ?>">policies</a>.</label>
            </div>

            <button type="submit" class="btn btn-accent btn-lg btn-block">Create account</button>
        </form>

        <p class="muted" style="margin-top: 16px;">Already registered? <a href="<?php echo e(url('login.php')); ?>">Log in</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
