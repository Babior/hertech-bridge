<?php
// index.php: public landing page. No member posts or member names are shown here.
require_once __DIR__ . '/includes/bootstrap.php';

$page_title = 'Teach something you know';
$active_nav = 'home';

$visitor = current_user();
$visitor_is_adult = $visitor !== null && $visitor['account_type'] === 'adult';

// Impact totals come from the impact module. If it is missing we say so honestly.
$impact = null;
if (function_exists('get_platform_impact')) {
    try {
        $impact = get_platform_impact();
    } catch (Throwable $error) {
        error_log('get_platform_impact failed: ' . $error->getMessage());
    }
}

$ways = [
    'stem'       => 'Coding, robotics, electronics.',
    'education'  => 'Lessons, projects, study skills.',
    'mentorship' => 'Your path, and honest answers about it.',
    'community'  => 'Reading clubs, libraries, local events.',
    'other'      => 'Design, writing, planning, posters.',
];

// Signed in adults see what is coming up. Visitors are never shown activity details.
$coming = $visitor_is_adult ? opp_search((int) $visitor['id'], '', '', 3) : [];
$mine = $coming ? opp_my_statuses((int) $visitor['id']) : [];

require __DIR__ . '/includes/header.php';
?>

<section class="landing-hero">
    <div>
        <h1>Teach a girl <mark>something you know.</mark></h1>
        <p class="lead">Schools and community groups post the sessions they need help with. Pick one, turn up, and the organiser signs off your hours.</p>
        <div class="hero-actions">
<?php if ($visitor === null) : ?>
            <a class="btn btn-accent btn-lg" href="<?php echo e(url('register.php')); ?>">Join as a volunteer</a>
            <a class="btn btn-secondary btn-lg" href="<?php echo e(url('about.php')); ?>">How it works</a>
<?php else : ?>
            <a class="btn btn-accent btn-lg" href="<?php echo e(url('feed.php')); ?>">Go to your feed</a>
<?php if ($visitor_is_adult) : ?>
            <a class="btn btn-secondary btn-lg" href="<?php echo e(url('discover.php')); ?>">Find a session</a>
<?php endif; ?>
<?php endif; ?>
        </div>
    </div>
<?php if ($coming) : ?>
    <div>
        <h2>Coming up</h2>
        <div class="opp-list">
<?php foreach ($coming as $opportunity) : ?>
<?php opp_print_card($opportunity, $mine[(int) $opportunity['id']] ?? null); ?>
<?php endforeach; ?>
        </div>
    </div>
<?php else : ?>
    <div><?php echo bridge_art(); ?></div>
<?php endif; ?>
</section>

<section class="band" aria-labelledby="impact-heading">
    <h2 id="impact-heading">So far</h2>
<?php if ($impact !== null) : ?>
    <div class="stat-grid">
        <?php echo stat_tile('check', (string) (int) ($impact['completed_activities'] ?? 0), 'Activities completed'); ?>
        <?php echo stat_tile('cap', (string) (int) ($impact['schools_reached'] ?? 0), 'Schools reached'); ?>
        <?php echo stat_tile('users', (string) (int) ($impact['girls_attendances'] ?? 0), "Girls' attendances"); ?>
        <?php echo stat_tile('clock', number_format(((int) ($impact['verified_minutes'] ?? 0)) / 60, 1), 'Verified volunteer hours'); ?>
    </div>
    <p class="muted small-text">Sample data from a university project. A girl who joins two activities is counted twice.</p>
<?php else : ?>
    <div class="empty-state">Impact figures are not available yet.</div>
<?php endif; ?>
</section>

<section class="band" aria-labelledby="how-heading">
    <h2 id="how-heading">How a session happens</h2>
    <ol class="timetable">
        <li><strong>The school</strong><span>posts a session: the date, the place and how many volunteers it needs.</span></li>
        <li><strong>You</strong><span>apply. The school says yes or no.</span></li>
        <li><strong>You</strong><span>turn up and teach.</span></li>
        <li><strong>The school</strong><span>confirms your hours, and they go on your volunteer record.</span></li>
    </ol>
<?php if ($visitor === null || $visitor_is_adult) : ?>
    <p>Run a school or community group? <a href="<?php echo e(url($visitor === null ? 'register.php' : 'organization-edit.php')); ?>">Register your organisation</a>. A platform admin checks it before anyone sees it.</p>
<?php endif; ?>
</section>

<section class="band" aria-labelledby="ways-heading">
    <h2 id="ways-heading">You do not have to teach code</h2>
    <div class="way-grid">
<?php foreach ($ways as $category => $text) : ?>
        <article class="way">
            <div class="way-art"><?php echo category_rule($category); ?></div>
            <h3><?php echo e(OPP_CATEGORIES[$category]); ?></h3>
            <p><?php echo e($text); ?></p>
        </article>
<?php endforeach; ?>
    </div>
</section>

<section class="band" aria-labelledby="safety-heading">
    <h2 id="safety-heading">Rules, because children are involved</h2>
    <dl class="rules">
        <div><dt>Adults only</dt><dd>Nobody under 18 can register. Protected youth accounts can only read a curated feed.</dd></div>
        <div><dt>Every organisation is checked</dt><dd>A platform admin reviews it before it can post a session.</dd></div>
        <div><dt>Hours need a witness</dt><dd>A claim counts only after the organiser of that session confirms it.</dd></div>
        <div><dt>No public member list</dt><dd>You can block or report anyone, and moderators read every report.</dd></div>
    </dl>
</section>

<section class="band" aria-labelledby="goals-heading">
    <h2 id="goals-heading">What this works towards</h2>
    <div class="goals">
        <div class="goal goal-5"><span class="goal-number">5</span><div><h3>Gender equality</h3><p>More girls meeting technology, with adults who encourage them.</p></div></div>
        <div class="goal goal-17"><span class="goal-number">17</span><div><h3>Partnerships for the goals</h3><p>Schools, volunteers and community groups working together.</p></div></div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
