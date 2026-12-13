<?php
// includes/header.php
// Shared top of every page. Set $page_title and $active_nav BEFORE including this file.
// $active_nav can be: home, discover, network, activity, profile, admin or empty.
// Variables here start with "header_" so they never overwrite a page's own variables.

$header_title = isset($page_title) && $page_title !== '' ? (string) $page_title : 'HerTech Bridge';
$header_active = isset($active_nav) ? (string) $active_nav : '';
$header_user = current_user();
$header_flash = get_flash();
$header_script = basename($_SERVER['SCRIPT_NAME'] ?? '');

// Build the navigation links for this kind of visitor
$header_links = [];
$header_bottom_links = [];
$header_staff_links = [];

if ($header_user === null) {
    $header_links = [
        ['home', 'Home', 'index.php'],
        ['survey', 'Survey', 'survey.php'],
        ['policies', 'Policies', 'policies.php'],
        ['login', 'Log in', 'login.php'],
        ['register', 'Register', 'register.php'],
    ];
} elseif ($header_user['account_type'] === 'youth') {
    // Protected youth accounts only see Home, Profile, Policies and Logout
    $header_links = [
        ['home', 'Home', 'feed.php'],
        ['profile', 'Profile', 'profile.php'],
        ['policies', 'Policies', 'policies.php'],
    ];
} else {
    $header_links = [
        ['home', 'Home', 'feed.php'],
        ['discover', 'Discover', 'discover.php'],
        ['network', 'Network', 'network.php'],
        ['activity', 'Activity', 'activity.php'],
        ['profile', 'Profile', 'profile.php'],
    ];
    $header_bottom_links = $header_links;

    // Staff links appear only for people who are allowed to use them
    if (in_array($header_user['role'], ['moderator', 'admin', 'super_admin'], true)) {
        $header_staff_links[] = ['moderation.php', 'Moderation', 'moderation.php'];
    }
    if (in_array($header_user['role'], ['admin', 'super_admin'], true)) {
        $header_staff_links[] = ['admin.php', 'Admin', 'admin.php'];
    }
    if ($header_user['role'] === 'super_admin') {
        $header_staff_links[] = ['audit.php', 'Audit log', 'audit.php'];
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
        <a class="brand" href="<?php echo e(url($header_user === null ? 'index.php' : 'feed.php')); ?>">HerTech Bridge</a>

        <nav class="main-nav" aria-label="Main">
            <ul>
<?php foreach ($header_links as $header_link) : ?>
                <li><a href="<?php echo e(url($header_link[2])); ?>"<?php echo ($header_active !== '' ? $header_active === $header_link[0] : $header_script === $header_link[2]) ? ' aria-current="page"' : ''; ?>><?php echo e($header_link[1]); ?></a></li>
<?php endforeach; ?>
            </ul>
        </nav>

        <div class="header-tools">
            <div class="theme-controls">
                <button type="button" id="theme-toggle" class="theme-toggle" aria-pressed="false">Dark mode</button>

                <label for="font-select" class="visually-hidden">Font</label>
                <select id="font-select">
                    <option value="default">Default font</option>
                    <option value="serif">Serif font</option>
                    <option value="rounded">Rounded font</option>
                    <option value="mono">Mono font</option>
                </select>

                <label for="size-select" class="visually-hidden">Text size</label>
                <select id="size-select">
                    <option value="small">Small text</option>
                    <option value="normal">Normal text</option>
                    <option value="large">Large text</option>
                </select>
            </div>

<?php if ($header_user !== null) : ?>
            <a class="avatar" href="<?php echo e(url('profile.php')); ?>" title="Your profile">
                <span aria-hidden="true"><?php echo e(user_initials($header_user['full_name'])); ?></span>
                <span class="visually-hidden">Your profile (<?php echo e($header_user['full_name']); ?>)</span>
            </a>
            <form class="logout-form" method="post" action="<?php echo e(url('logout.php')); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <button type="submit" class="btn btn-secondary">Log out</button>
            </form>
<?php endif; ?>
        </div>
    </div>
</header>

<?php if (!empty($header_staff_links)) : ?>
<nav class="staff-nav" aria-label="Staff">
    <div class="staff-inner">
        <span class="staff-label">Staff</span>
        <ul>
<?php foreach ($header_staff_links as $header_link) : ?>
            <li><a href="<?php echo e(url($header_link[2])); ?>"<?php echo $header_script === $header_link[2] ? ' aria-current="page"' : ''; ?>><?php echo e($header_link[1]); ?></a></li>
<?php endforeach; ?>
        </ul>
    </div>
</nav>
<?php endif; ?>

<main id="main" class="container">
<?php if ($header_flash !== null) : ?>
    <div class="alert alert-<?php echo e($header_flash['type']); ?>" role="<?php echo $header_flash['type'] === 'error' ? 'alert' : 'status'; ?>">
        <?php echo e($header_flash['message']); ?>
    </div>
<?php endif; ?>
