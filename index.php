<?php
// index.php: public landing page. No member posts or member names are shown here.
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Connect with purpose';
$active_nav = 'home';

$visitor = current_user();

// Impact totals come from Jamal's helper. Until his module is merged we say so honestly.
$impact = null;
if (function_exists('get_platform_impact')) {
    try {
        $impact = get_platform_impact();
    } catch (Throwable $error) {
        error_log('get_platform_impact failed: ' . $error->getMessage());
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="card hero">
    <h1>Connect with purpose</h1>
    <p>HerTech Bridge is a professional network for volunteers. Build a profile, find people and organizations that share your goals, and give your time where it helps most. We start with STEM outreach for girls, in support of UN Sustainable Development Goals 5 (gender equality) and 17 (partnerships).</p>
    <div class="hero-actions">
<?php if ($visitor === null) : ?>
        <a class="btn btn-primary" href="<?php echo e(url('register.php')); ?>">Create an account</a>
        <a class="btn btn-secondary" href="<?php echo e(url('login.php')); ?>">Log in</a>
<?php else : ?>
        <a class="btn btn-primary" href="<?php echo e(url('feed.php')); ?>">Go to your feed</a>
<?php endif; ?>
        <a class="btn btn-secondary" href="<?php echo e(url('policies.php')); ?>">Read our policies</a>
    </div>
</section>

<section aria-labelledby="impact-heading">
    <h2 id="impact-heading">Our impact so far</h2>
<?php if ($impact !== null) : ?>
    <div class="stat-grid">
        <div class="card stat-card">
            <div class="stat-number"><?php echo e((string) (int) ($impact['completed_activities'] ?? 0)); ?></div>
            <div>Activities completed</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number"><?php echo e((string) (int) ($impact['schools_reached'] ?? 0)); ?></div>
            <div>Schools reached</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number"><?php echo e((string) (int) ($impact['girls_attendances'] ?? 0)); ?></div>
            <div>Girls' attendances</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number"><?php echo e(number_format(((int) ($impact['verified_minutes'] ?? 0)) / 60, 1)); ?></div>
            <div>Verified volunteer hours</div>
        </div>
    </div>
    <p class="muted small-text">Attendances count each time a girl joined an activity, so one girl who joins twice is counted twice. The data shown is demonstration data.</p>
<?php else : ?>
    <div class="empty-state">Impact figures are not available yet. They will appear here once the impact module is connected.</div>
<?php endif; ?>
</section>

<section aria-labelledby="how-heading">
    <h2 id="how-heading">How it works</h2>
    <div class="card-grid">
        <div class="card">
            <h3>1. Build your profile</h3>
            <p>Register as an adult, then add your skills and what you care about.</p>
        </div>
        <div class="card">
            <h3>2. Find your people</h3>
            <p>Search for volunteers and verified organizations, and follow the ones you want to hear from.</p>
        </div>
        <div class="card">
            <h3>3. Volunteer and see the result</h3>
            <p>Apply for opportunities, and see your verified volunteer hours grow on your profile.</p>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
