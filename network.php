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

<div class="page-head">
    <div>
        <h1>Network</h1>
        <p class="muted">Find volunteers and organisations who care about the same things as you.</p>
    </div>
</div>

<section class="card" aria-labelledby="search-heading">
    <h2 id="search-heading" class="visually-hidden">Find people and organizations</h2>
    <form class="search-form" method="get" action="<?php echo e(url('network.php')); ?>" role="search">
        <div class="form-group">
            <label for="q">Search by name, skill, school or place</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>" placeholder="Try Python, mentoring or Accra">
        </div>
        <button type="submit" class="btn btn-primary"><?php echo icon('search'); ?>Search</button>
<?php if ($query !== '') : ?>
        <a class="btn btn-secondary" href="<?php echo e(url('network.php')); ?>">Clear</a>
<?php endif; ?>
    </form>
</section>

<div class="split">
    <div>
        <section aria-labelledby="people-heading">
            <div class="section-title"><h2 id="people-heading">People<?php echo $query !== '' ? ' matching "' . e($query) . '"' : ''; ?></h2></div>
<?php if (!$people) : ?>
            <?php echo empty_state('users', $query !== '' ? 'No people match your search' : 'There are no other members to show yet'); ?>
<?php else : ?>
            <div class="card-grid">
<?php foreach ($people as $person) : ?>
                <article class="card person-card">
                    <?php echo avatar($person['full_name'], 'avatar-lg'); ?>
                    <h3><a href="<?php echo e(url('profile.php?id=' . (int) $person['id'])); ?>"><?php echo e($person['full_name']); ?></a></h3>
                    <p class="small-text"><?php echo e($person['headline']); ?></p>
                    <p class="muted small-text"><?php echo e(implode(' · ', array_filter([$person['affiliation'], $person['location']]))); ?></p>
<?php $skills = array_slice(split_skills($person['skills']), 0, 3); ?>
<?php if ($skills) : ?>
                    <ul class="chip-list">
<?php foreach ($skills as $skill) : ?>
                        <li><span class="badge badge-quiet"><?php echo e($skill); ?></span></li>
<?php endforeach; ?>
                    </ul>
<?php endif; ?>
                    <div class="person-actions">
<?php print_follow_button('user', (int) $person['id'], (bool) $person['is_following'], $person['full_name']); ?>
<?php print_block_button((int) $person['id'], false, $person['full_name']); ?>
                    </div>
                </article>
<?php endforeach; ?>
            </div>
<?php endif; ?>
        </section>

        <section class="card" aria-labelledby="orgs-heading">
            <div class="card-head">
                <h2 id="orgs-heading">Organisations<?php echo $query !== '' ? ' matching "' . e($query) . '"' : ''; ?></h2>
                <a href="<?php echo e(url('organizations.php')); ?>">See all</a>
            </div>
<?php if (!$organizations) : ?>
            <p class="muted"><?php echo $query !== '' ? 'No verified organizations match your search.' : 'There are no verified organizations to show yet.'; ?></p>
<?php else : ?>
            <ul class="person-list">
<?php foreach ($organizations as $organization) : ?>
                <li class="person-row">
                    <?php echo avatar($organization['name'], 'avatar-square'); ?>
                    <div class="person-info">
                        <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a><?php echo verified_mark(); ?>
                        <div class="muted small-text"><?php echo e((OPP_ORG_TYPES[$organization['type']] ?? ucfirst($organization['type'])) . ($organization['location'] !== '' ? ' · ' . $organization['location'] : '')); ?></div>
                    </div>
                    <div class="person-actions">
<?php print_follow_button('organization', (int) $organization['id'], (bool) $organization['is_following'], $organization['name']); ?>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php endif; ?>
        </section>
    </div>

    <aside aria-label="Your connections">
        <section class="card" aria-labelledby="following-heading">
            <div class="card-head"><h2 id="following-heading">You follow</h2></div>
<?php if (!$followed_people && !$followed_organizations) : ?>
            <p class="muted small-text">You are not following anyone yet. Use the search above to find people and organizations.</p>
<?php else : ?>
            <ul class="person-list">
<?php foreach ($followed_people as $person) : ?>
                <li class="person-row">
                    <?php echo avatar($person['full_name'], 'avatar-sm'); ?>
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
                    <?php echo avatar($organization['name'], 'avatar-sm avatar-square'); ?>
                    <div class="person-info">
                        <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a>
                        <div class="muted small-text">Organisation</div>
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
            <div class="card-head"><h2 id="blocked-heading">People you blocked</h2></div>
<?php if (!$blocked_people) : ?>
            <p class="muted small-text">You have not blocked anyone.</p>
<?php else : ?>
            <ul class="person-list">
<?php foreach ($blocked_people as $person) : ?>
                <li class="person-row">
                    <?php echo avatar($person['full_name'], 'avatar-sm'); ?>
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
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
