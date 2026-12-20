<?php
// search.php?q=...: one search across people, organisations and activities.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$query = mb_substr(clean_text($_GET['q'] ?? ''), 0, 100);

$people = $organizations = $opportunities = [];
if ($query !== '') {
    // Each helper already hides youth accounts, suspended accounts and blocked pairs
    $people = search_people($viewer_id, $query, 12);
    $organizations = search_organizations($viewer_id, $query, 12);
    $opportunities = opp_search($viewer_id, $query, '', 12);
}
$total = count($people) + count($organizations) + count($opportunities);

$page_title = $query === '' ? 'Search' : 'Search: ' . $query;
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?php echo $query === '' ? 'Search HerTech Bridge' : 'Results for "' . e($query) . '"'; ?></h1>
<?php if ($query !== '') : ?>
        <p class="muted"><?php echo e($total . ($total === 1 ? ' result' : ' results')); ?></p>
<?php endif; ?>
    </div>
</div>

<form class="card search-form" method="get" action="<?php echo e(url('search.php')); ?>" role="search">
    <div class="form-group">
        <label for="q">People, organisations and activities</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>">
    </div>
    <button type="submit" class="btn btn-primary"><?php echo icon('search'); ?>Search</button>
</form>

<?php if ($query === '') : ?>
<?php echo empty_state('search', 'Type a name, a skill, a place or a topic', 'For example: coding, mentoring or Accra.'); ?>
<?php elseif ($total === 0) : ?>
<?php echo empty_state('search', 'Nothing matched your search', 'Try a shorter word or a different spelling.'); ?>
<?php endif; ?>

<?php if ($opportunities) : ?>
<section aria-labelledby="found-activities">
    <div class="section-title"><h2 id="found-activities">Activities</h2></div>
    <div class="opp-list">
<?php $mine = opp_my_statuses($viewer_id); ?>
<?php foreach ($opportunities as $opportunity) : ?>
<?php opp_print_card($opportunity, $mine[(int) $opportunity['id']] ?? null); ?>
<?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($people) : ?>
<section class="card" aria-labelledby="found-people">
    <div class="card-head"><h2 id="found-people">People</h2></div>
    <ul class="person-list">
<?php foreach ($people as $person) : ?>
        <li class="person-row">
            <?php echo avatar($person['full_name']); ?>
            <div class="person-info">
                <a href="<?php echo e(url('profile.php?id=' . (int) $person['id'])); ?>"><?php echo e($person['full_name']); ?></a>
                <div class="small-text"><?php echo e($person['headline']); ?></div>
                <div class="muted small-text"><?php echo e(implode(' · ', array_filter([$person['affiliation'], $person['location']]))); ?></div>
            </div>
            <div class="person-actions"><?php print_follow_button('user', (int) $person['id'], (bool) $person['is_following'], $person['full_name']); ?></div>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($organizations) : ?>
<section class="card" aria-labelledby="found-organisations">
    <div class="card-head"><h2 id="found-organisations">Organisations</h2></div>
    <ul class="person-list">
<?php foreach ($organizations as $organization) : ?>
        <li class="person-row">
            <?php echo avatar($organization['name'], 'avatar-square'); ?>
            <div class="person-info">
                <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a><?php echo verified_mark(); ?>
                <div class="muted small-text"><?php echo e((OPP_ORG_TYPES[$organization['type']] ?? '') . ' · ' . $organization['location']); ?></div>
            </div>
            <div class="person-actions"><?php print_follow_button('organization', (int) $organization['id'], (bool) $organization['is_following'], $organization['name']); ?></div>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
