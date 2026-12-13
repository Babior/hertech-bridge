<?php
// login.php: login form (guests only).
require_once __DIR__ . '/includes/bootstrap.php';

if (current_user() !== null) {
    redirect('feed.php');
}

$old = old_input_values();

$page_title = 'Log in';
$active_nav = '';

require __DIR__ . '/includes/header.php';
?>

<section class="card auth">
    <div class="auth-aside">
        <?php echo bridge_art(); ?>
    </div>
    <div class="auth-main">
        <h1>Log in</h1>

        <form method="post" action="<?php echo e(url('actions/identity/login.php')); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" maxlength="254" autocomplete="email" required
                       value="<?php echo e($old['email'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" maxlength="72" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block">Log in</button>
        </form>

        <p class="muted" style="margin-top: 16px;">New here? <a href="<?php echo e(url('register.php')); ?>">Create an account</a></p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
