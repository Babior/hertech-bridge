<?php
// network.php?q=...  Search people and verified organizations, and manage who you follow and block.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];

// The search word: trimmed, at most 100 characters
$query = mb_substr(clean_text($_GET['q'] ?? ''), 0, 100);

$people = search_people($viewer_id, $query);
$organizations = search_organizations($viewer_id, $query);
$followed_people = get_followed_people($viewer_id);
$followed_organizations = get_followed_organizations($viewer_id);
$blocked_people = get_blocked_people($viewer_id);

$page_title = 'Network';
$active_nav = 'network';

require __DIR__ . '/includes/header.php';
?>

<h1>Network</h1>

<section class="card" aria-labelledby="search-heading">
    <h2 id="search-heading">Find people and organizations</h2>
    <form class="search-form" method="get" action="<?php echo e(url('network.php')); ?>" role="search">
        <div class="form-group">
            <label for="q">Search by name, skill, school or place</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>">
        </div>
        <button type="submit" class="btn btn-primary">Search</button>
<?php if ($query !== '') : ?>
        <a class="btn btn-secondary" href="<?php echo e(url('network.php')); ?>">Clear</a>
<?php endif; ?>
    </form>
</section>

<section class="card" aria-labelledby="people-heading">
    <h2 id="people-heading">People<?php echo $query !== '' ? ' matching "' . e($query) . '"' : ''; ?></h2>
<?php if (!$people) : ?>
    <div class="empty-state"><?php echo $query !== '' ? 'No people match your search.' : 'There are no other members to show yet.'; ?></div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($people as $person) : ?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($person['full_name'])); ?></span>
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $person['id'])); ?>"><?php echo e($person['full_name']); ?></a>
<?php if ($person['headline'] !== '') : ?>
                <div><?php echo e($person['headline']); ?></div>
<?php endif; ?>
                <div class="muted small-text">
                    <?php echo e($person['affiliation']); ?>
<?php if ($person['affiliation'] !== '' && $person['location'] !== '') : ?> &middot; <?php endif; ?>
                    <?php echo e($person['location']); ?>
                </div>
            </div>
            <div class="person-actions">
<?php print_follow_button('user', (int) $person['id'], (bool) $person['is_following'], $person['full_name']); ?>
<?php print_block_button((int) $person['id'], false, $person['full_name']); ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>

<section class="card" aria-labelledby="orgs-heading">
    <h2 id="orgs-heading">Organizations<?php echo $query !== '' ? ' matching "' . e($query) . '"' : ''; ?></h2>
<?php if (!$organizations) : ?>
    <div class="empty-state"><?php echo $query !== '' ? 'No verified organizations match your search.' : 'There are no verified organizations to show yet.'; ?></div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($organizations as $organization) : ?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($organization['name'])); ?></span>
            <div class="person-info">
                <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a>
                <div class="muted small-text"><?php echo e(ucfirst($organization['type'])); ?><?php echo $organization['location'] !== '' ? ' &middot; ' . e($organization['location']) : ''; ?></div>
            </div>
            <div class="person-actions">
<?php print_follow_button('organization', (int) $organization['id'], (bool) $organization['is_following'], $organization['name']); ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>

<section class="card" aria-labelledby="following-heading">
    <h2 id="following-heading">You follow</h2>
<?php if (!$followed_people && !$followed_organizations) : ?>
    <div class="empty-state">You are not following anyone yet. Use the search above to find people and organizations.</div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($followed_people as $person) : ?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($person['full_name'])); ?></span>
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $person['id'])); ?>"><?php echo e($person['full_name']); ?></a>
                <div class="muted small-text"><?php echo e($person['headline']); ?></div>
            </div>
            <div class="person-actions">
<?php print_follow_button('user', (int) $person['id'], true, $person['full_name']); ?>
            </div>
        </li>
<?php endforeach; ?>
<?php foreach ($followed_organizations as $organization) : ?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($organization['name'])); ?></span>
            <div class="person-info">
                <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a>
                <div class="muted small-text">Organization</div>
            </div>
            <div class="person-actions">
<?php print_follow_button('organization', (int) $organization['id'], true, $organization['name']); ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
</section>

<section class="card" aria-labelledby="blocked-heading">
    <h2 id="blocked-heading">People you blocked</h2>
<?php if (!$blocked_people) : ?>
    <div class="empty-state">You have not blocked anyone.</div>
<?php else : ?>
    <ul class="person-list">
<?php foreach ($blocked_people as $person) : ?>
        <li class="person-row">
            <span class="avatar" aria-hidden="true"><?php echo e(user_initials($person['full_name'])); ?></span>
            <div class="person-info"><?php echo e($person['full_name']); ?></div>
            <div class="person-actions">
<?php print_block_button((int) $person['id'], true, $person['full_name']); ?>
            </div>
        </li>
<?php endforeach; ?>
    </ul>
    <p class="muted small-text">Unblocking does not bring back old follows. You can follow each other again later if you both want to.</p>
<?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
