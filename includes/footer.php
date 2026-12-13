<?php
// includes/footer.php
// Shared bottom of every page. It closes the <main> that header.php opened.

// Only link to pages this visitor is allowed to open
if ($header_adult) {
    $footer_columns = [
        'Explore'   => [['discover.php', 'Find opportunities'], ['organizations.php', 'Organisations'], ['network.php', 'Your network'], ['impact.php', 'Impact']],
        'Take part' => [['organization-edit.php', 'Register an organisation'], ['record.php', 'Volunteer record'], ['survey.php', 'Anonymous survey'], ['about.php', 'How it works']],
    ];
} elseif ($header_user === null) {
    $footer_columns = [
        'Explore'   => [['index.php', 'Home'], ['about.php', 'How it works'], ['survey.php', 'Anonymous survey']],
        'Take part' => [['register.php', 'Join as a volunteer'], ['login.php', 'Log in']],
    ];
} else {
    $footer_columns = [
        'Explore' => [['feed.php', 'Home'], ['profile.php', 'Profile'], ['about.php', 'How it works']],
    ];
}
$footer_columns['Trust and safety'] = [
    ['policies.php#safeguarding', 'Safeguarding'], ['policies.php#privacy', 'Privacy'],
    ['policies.php#conduct', 'Community conduct'], ['policies.php#reporting', 'Report a problem'],
];
?>
</main>

<?php if (!empty($header_bottom_links)) : ?>
<nav class="bottom-nav" aria-label="Mobile">
    <ul>
<?php foreach ($header_bottom_links as [$footer_key, $footer_label, $footer_page, $footer_icon]) : ?>
        <li><a href="<?php echo e(url($footer_page)); ?>"<?php echo ($header_active !== '' ? $header_active === $footer_key : $header_script === $footer_page) ? ' aria-current="page"' : ''; ?>><?php echo icon($footer_icon); ?><span><?php echo e($footer_label); ?></span></a></li>
<?php endforeach; ?>
    </ul>
</nav>
<?php endif; ?>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-about">
            <span class="brand"><?php echo brand_mark(); ?><span>HerTech Bridge</span></span>
            <p>Volunteering that connects skilled adults with schools and community groups, starting with technology for girls.</p>
        </div>
<?php foreach ($footer_columns as $footer_title => $footer_items) : ?>
        <nav aria-label="<?php echo e($footer_title); ?>">
            <h2><?php echo e($footer_title); ?></h2>
            <ul>
<?php foreach ($footer_items as [$footer_page, $footer_label]) : ?>
                <li><a href="<?php echo e(url($footer_page)); ?>"><?php echo e($footer_label); ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>
<?php endforeach; ?>
    </div>
    <div class="footer-note">All people, organisations and figures shown are sample data. Built by Team Umodzi, Ashesi University, in support of UN Sustainable Development Goals 5 and 17.</div>
</footer>
</body>
</html>
