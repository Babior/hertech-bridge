<?php
// includes/header.php
// Shared top of every page. Set $page_title and $active_nav BEFORE including this file.
// $active_nav can be: home, discover, network, activity, profile, impact, about, admin or empty.
// Variables here start with "header_" so they never overwrite a page's own variables.

$header_title = isset($page_title) && $page_title !== '' ? (string) $page_title : 'HerTech Bridge';
$header_active = isset($active_nav) ? (string) $active_nav : '';
$header_user = current_user();
$header_flash = get_flash();
$header_script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$header_adult = $header_user !== null && $header_user['account_type'] === 'adult';

// Build the navigation links for this kind of visitor: [key, label, page, icon]
$header_links = [];
$header_bottom_links = [];
$header_staff_links = [];

if ($header_user === null) {
    $header_links = [
        ['home', 'Home', 'index.php', 'home'],
        ['about', 'About', 'about.php', 'globe'],
        ['survey', 'Survey', 'survey.php', 'clipboard'],
        ['policies', 'Policies', 'policies.php', 'shield'],
    ];
} elseif ($header_user['account_type'] === 'youth') {
    // Protected youth accounts only see Home, Profile, Policies and Logout
    $header_links = [
        ['home', 'Home', 'feed.php', 'home'],
        ['profile', 'Profile', 'profile.php', 'user'],
        ['policies', 'Policies', 'policies.php', 'shield'],
    ];
} else {
    $header_links = [
        ['home', 'Home', 'feed.php', 'home'],
        ['discover', 'Discover', 'discover.php', 'compass'],
        ['network', 'Network', 'network.php', 'users'],
        ['activity', 'Activity', 'activity.php', 'calendar'],
        ['impact', 'Impact', 'impact.php', 'chart'],
    ];
    $header_bottom_links = array_slice($header_links, 0, 4);
    $header_bottom_links[] = ['profile', 'Profile', 'profile.php', 'user'];

    // Staff links appear only for people who are allowed to use them
    if (in_array($header_user['role'], ['moderator', 'admin', 'super_admin'], true)) {
        $header_staff_links[] = ['moderation.php', 'Moderation'];
    }
    if (in_array($header_user['role'], ['admin', 'super_admin'], true)) {
        $header_staff_links[] = ['admin.php', 'Admin'];
    }
    if ($header_user['role'] === 'super_admin') {
        $header_staff_links[] = ['audit.php', 'Audit log'];
    }
}

// Style sheets and scripts that belong to the other modules are added when they exist
$header_root = __DIR__ . '/..';
$header_module_css = ['community.css', 'opportunities.css', 'impact.css'];
$header_module_js = ['community.js', 'opportunities.js', 'impact.js'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="HerTech Bridge connects skilled volunteers with schools and community groups.">
    <title><?php echo e($header_title); ?> | HerTech Bridge</title>
    <link rel="icon" type="image/svg+xml" href="<?php echo e(url('assets/img/favicon.svg')); ?>">
    <link rel="stylesheet" href="<?php echo e(url('assets/css/app.css')); ?>">
<?php foreach ($header_module_css as $header_file) : ?>
<?php if (is_file($header_root . '/assets/css/' . $header_file)) : ?>
    <link rel="stylesheet" href="<?php echo e(url('assets/css/' . $header_file)); ?>">
<?php endif; ?>
<?php endforeach; ?>
    <?php // app.js has no "defer" on purpose: it must run now so the saved theme is applied before the page is drawn ?>
    <script src="<?php echo e(url('assets/js/app.js')); ?>"></script>
<?php foreach ($header_module_js as $header_file) : ?>
<?php if (is_file($header_root . '/assets/js/' . $header_file)) : ?>
    <script src="<?php echo e(url('assets/js/' . $header_file)); ?>" defer></script>
<?php endif; ?>
<?php endforeach; ?>
</head>
<body class="<?php echo !empty($header_bottom_links) ? 'has-bottom-nav' : ''; ?>">
<a class="skip-link" href="#main">Skip to the main content</a>

<header class="site-header">
    <div class="header-inner">
        <a class="brand" href="<?php echo e(url($header_user === null ? 'index.php' : 'feed.php')); ?>"><?php echo brand_mark(); ?><span>HerTech Bridge</span></a>

        <nav class="main-nav" aria-label="Main">
            <ul>
<?php foreach ($header_links as [$header_key, $header_label, $header_page, $header_icon]) : ?>
                <li><a href="<?php echo e(url($header_page)); ?>"<?php echo ($header_active !== '' ? $header_active === $header_key : $header_script === $header_page) ? ' aria-current="page"' : ''; ?>><?php echo icon($header_icon); ?><span><?php echo e($header_label); ?></span></a></li>
<?php endforeach; ?>
            </ul>
        </nav>

<?php if ($header_adult) : ?>
        <form class="header-search" method="get" action="<?php echo e(url('search.php')); ?>" role="search">
            <?php echo icon('search'); ?>
            <label class="visually-hidden" for="header-q">Search people, organisations and activities</label>
            <input type="search" id="header-q" name="q" maxlength="100" placeholder="Search HerTech Bridge">
        </form>
<?php endif; ?>

        <div class="header-tools">
<?php if ($header_adult) : ?>
            <a class="btn btn-ghost btn-sm header-search-link" href="<?php echo e(url('search.php')); ?>" aria-label="Search"><?php echo icon('search'); ?></a>
<?php endif; ?>
            <button type="button" id="theme-toggle" class="icon-btn theme-toggle" aria-pressed="false" aria-label="Dark mode" title="Switch to dark mode"><?php echo icon('moon', 'icon icon-moon'); ?><?php echo icon('sun', 'icon icon-sun'); ?></button>
            <details class="menu">
                <summary aria-label="Font and text size" title="Font and text size"><?php echo icon('sliders'); ?></summary>
                <div class="menu-panel">
                    <div class="theme-controls">
                        <label class="field-label" for="font-select">Font</label>
                        <select id="font-select">
                            <option value="default">Default font</option>
                            <option value="serif">Serif font</option>
                            <option value="rounded">Rounded font</option>
                            <option value="mono">Mono font</option>
                        </select>
                        <label class="field-label" for="size-select">Text size</label>
                        <select id="size-select">
                            <option value="small">Small text</option>
                            <option value="normal">Normal text</option>
                            <option value="large">Large text</option>
                        </select>
                    </div>
                </div>
            </details>

<?php if ($header_user !== null) : ?>
            <details class="menu">
                <summary aria-label="Your account (<?php echo e($header_user['full_name']); ?>)"><?php echo avatar($header_user['full_name'], 'avatar-sm'); ?><?php echo icon('chevron', 'icon icon-sm'); ?></summary>
                <div class="menu-panel">
                    <div class="menu-title">
                        <strong><?php echo e($header_user['full_name']); ?></strong>
                        <span class="muted small-text"><?php echo e($header_adult ? (string) $header_user['headline'] : 'Protected account'); ?></span>
                    </div>
                    <a href="<?php echo e(url('profile.php')); ?>"><?php echo icon('user'); ?>Your profile</a>
<?php if ($header_adult) : ?>
                    <a href="<?php echo e(url('record.php')); ?>"><?php echo icon('award'); ?>Volunteer record</a>
                    <a href="<?php echo e(url('organizations.php')); ?>"><?php echo icon('building'); ?>Organisations</a>
<?php endif; ?>
                    <a href="<?php echo e(url('about.php')); ?>"><?php echo icon('globe'); ?>About HerTech Bridge</a>
                    <div class="menu-section">
                        <form class="logout-form" method="post" action="<?php echo e(url('logout.php')); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                            <button type="submit" class="menu-item"><?php echo icon('logout'); ?>Log out</button>
                        </form>
                    </div>
                </div>
            </details>
<?php else : ?>
            <a class="btn btn-ghost btn-sm" href="<?php echo e(url('login.php')); ?>">Log in</a>
            <a class="btn btn-primary btn-sm" href="<?php echo e(url('register.php')); ?>">Join</a>
<?php endif; ?>
        </div>
    </div>
</header>

<?php if (!empty($header_staff_links)) : ?>
<nav class="staff-nav" aria-label="Staff">
    <div class="staff-inner">
        <span class="staff-label">Staff</span>
        <ul>
<?php foreach ($header_staff_links as [$header_page, $header_label]) : ?>
            <li><a href="<?php echo e(url($header_page)); ?>"<?php echo $header_script === $header_page ? ' aria-current="page"' : ''; ?>><?php echo e($header_label); ?></a></li>
<?php endforeach; ?>
        </ul>
    </div>
</nav>
<?php endif; ?>

<main id="main" class="container">
<?php if ($header_flash !== null) : ?>
    <div class="alert alert-<?php echo e($header_flash['type']); ?>" role="<?php echo $header_flash['type'] === 'error' ? 'alert' : 'status'; ?>">
        <?php echo icon($header_flash['type'] === 'error' ? 'flag' : 'check'); ?>
        <div class="alert-text"><?php echo e($header_flash['message']); ?></div>
        <button type="button" class="alert-close" data-dismiss aria-label="Close this message" hidden><?php echo icon('x', 'icon icon-sm'); ?></button>
    </div>
<?php endif; ?>
