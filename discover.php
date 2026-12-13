<?php
// discover.php: adults look for upcoming volunteering activities.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];

$query = mb_substr(clean_text($_GET['q'] ?? ''), 0, 100);
$category = clean_text($_GET['category'] ?? '');
if (!array_key_exists($category, OPP_CATEGORIES)) {
    $category = '';
}

$opportunities = opp_search($viewer_id, $query, $category);
$mine = opp_my_statuses($viewer_id);

// The link behind each category chip keeps the words already searched for
$chip_url = function (string $value) use ($query): string {
    $parts = array_filter(['q' => $query, 'category' => $value], fn(string $part): bool => $part !== '');
    return url('discover.php' . ($parts ? '?' . http_build_query($parts) : ''));
};

$page_title = 'Discover';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Discover opportunities</h1>
        <p class="muted">Upcoming activities from verified organisations.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="<?php echo e(url('organizations.php')); ?>"><?php echo icon('building'); ?>Organisations</a>
        <a class="btn btn-secondary" href="<?php echo e(url('activity.php')); ?>"><?php echo icon('calendar'); ?>My activity</a>
    </div>
</div>

<div class="card opp-filters">
    <form class="search-form" method="get" action="<?php echo e(url('discover.php')); ?>" role="search">
        <div class="form-group">
            <label for="q">Search by title, organisation or place</label>
            <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>" placeholder="Try coding, reading or Berekuso">
        </div>
<?php if ($category !== '') : ?>
        <input type="hidden" name="category" value="<?php echo e($category); ?>">
<?php endif; ?>
        <button type="submit" class="btn btn-primary"><?php echo icon('search'); ?>Search</button>
    </form>
    <nav aria-label="Filter by category">
        <ul class="chip-list">
            <li><a class="chip" href="<?php echo e($chip_url('')); ?>"<?php echo $category === '' ? ' aria-current="true"' : ''; ?>>All</a></li>
<?php foreach (OPP_CATEGORIES as $value => $label) : ?>
            <li><a class="chip" href="<?php echo e($chip_url($value)); ?>"<?php echo $category === $value ? ' aria-current="true"' : ''; ?>><?php echo e($label); ?></a></li>
<?php endforeach; ?>
        </ul>
    </nav>
</div>

<?php if (!$opportunities) : ?>
<?php echo empty_state('compass', 'No upcoming activities match your search', 'Try fewer words or another category.', 'discover.php', 'Show everything'); ?>
<?php else : ?>
<p class="opp-result-count"><?php echo e(count($opportunities) . (count($opportunities) === 1 ? ' activity' : ' activities')); ?>, soonest first</p>
<div class="opp-list">
<?php foreach ($opportunities as $opportunity) : ?>
<?php opp_print_card($opportunity, $mine[(int) $opportunity['id']] ?? null); ?>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
