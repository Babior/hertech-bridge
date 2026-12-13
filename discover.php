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

// The SQL text is fixed. Only the values are added as parameters.
$sql = OPP_SELECT . " WHERE p.status = 'open' AND p.starts_at > UTC_TIMESTAMP()
    AND o.status = 'verified' AND u.status = 'active' AND u.account_type = 'adult'
    AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id = ? AND b.blocked_id = o.owner_user_id)
                                            OR (b.blocked_id = ? AND b.blocker_id = o.owner_user_id))";
$params = [$viewer_id, $viewer_id];
if ($query !== '') {
    $pattern = search_pattern($query);
    $sql .= " AND (p.title LIKE ? ESCAPE '!' OR p.description LIKE ? ESCAPE '!'
                   OR p.location LIKE ? ESCAPE '!' OR o.name LIKE ? ESCAPE '!')";
    array_push($params, $pattern, $pattern, $pattern, $pattern);
}
if ($category !== '') {
    $sql .= ' AND p.category = ?';
    $params[] = $category;
}
$sql .= ' ORDER BY p.starts_at ASC, p.id ASC LIMIT 50';
$opportunities = identity_query($sql, $params)->fetchAll();

$mine = [];
foreach (identity_query('SELECT opportunity_id, status FROM applications WHERE user_id = ?', [$viewer_id]) as $row) {
    $mine[(int) $row['opportunity_id']] = $row['status'];
}

$page_title = 'Discover';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Discover opportunities</h1>
        <p class="muted">Upcoming volunteering activities from verified organisations.</p>
    </div>
    <a class="btn btn-secondary" href="<?php echo e(url('organizations.php')); ?>">Browse organisations</a>
</div>

<form class="card search-form" method="get" action="<?php echo e(url('discover.php')); ?>" role="search">
    <div class="form-group">
        <label for="q">Search by title, organisation or place</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>">
    </div>
    <div class="form-group opp-filter">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
<?php foreach (OPP_CATEGORIES as $value => $label) : ?>
            <option value="<?php echo e($value); ?>"<?php echo $category === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option>
<?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary">Search</button>
</form>

<?php if (!$opportunities) : ?>
<div class="empty-state">No upcoming activities match your search.</div>
<?php endif; ?>
<div class="opp-list">
<?php foreach ($opportunities as $opportunity) : ?>
<?php opp_print_card($opportunity, $mine[(int) $opportunity['id']] ?? null); ?>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
