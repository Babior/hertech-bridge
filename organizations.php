<?php
// organizations.php: directory of verified organisations, plus the viewer's own pages.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$query = mb_substr(clean_text($_GET['q'] ?? ''), 0, 100);

$organizations = search_organizations($viewer_id, $query);
$own = identity_query(
    'SELECT id, name, type, location, status FROM organizations WHERE owner_user_id = ? ORDER BY created_at DESC, id DESC',
    [$viewer_id]
)->fetchAll();

// Followers and activity numbers for the organisations on this page, in one query
$figures = [];
$ids = array_map(fn(array $o): int => (int) $o['id'], $organizations);
if ($ids) {
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $rows = identity_query(
        "SELECT o.id,
                (SELECT COUNT(*) FROM organization_follows f WHERE f.organization_id = o.id) AS followers,
                (SELECT COUNT(*) FROM opportunities p WHERE p.organization_id = o.id
                        AND p.status = 'open' AND p.starts_at > UTC_TIMESTAMP()) AS upcoming
         FROM organizations o WHERE o.id IN ($marks)",
        $ids
    );
    foreach ($rows as $row) {
        $figures[(int) $row['id']] = $row;
    }
}

$page_title = 'Organisations';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head">
    <div>
        <h1>Organisations</h1>
        <p class="muted">Every organisation here has been checked by a platform admin.</p>
    </div>
    <a class="btn btn-primary" href="<?php echo e(url('organization-edit.php')); ?>"><?php echo icon('plus'); ?>Request an organisation page</a>
</div>

<?php if ($own) : ?>
<section class="card" aria-labelledby="own-heading">
    <div class="card-head"><h2 id="own-heading">Your organisation pages</h2></div>
    <ul class="person-list">
<?php foreach ($own as $organization) : ?>
        <li class="person-row">
            <?php echo avatar($organization['name'], 'avatar-square'); ?>
            <div class="person-info">
                <a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a>
                <div class="muted small-text"><?php echo e(OPP_ORG_TYPES[$organization['type']]); ?> &middot; <?php echo e($organization['location']); ?></div>
            </div>
            <?php echo opp_status_badge($organization['status']); ?>
        </li>
<?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<form class="card search-form" method="get" action="<?php echo e(url('organizations.php')); ?>" role="search">
    <div class="form-group">
        <label for="q">Search organisations by name, work or place</label>
        <input type="search" id="q" name="q" maxlength="100" value="<?php echo e($query); ?>">
    </div>
    <button type="submit" class="btn btn-primary"><?php echo icon('search'); ?>Search</button>
</form>

<?php if (!$organizations) : ?>
<?php echo empty_state('building', 'No organisations match your search', 'Try another word, or clear the search.', 'organizations.php', 'Show all'); ?>
<?php endif; ?>
<div class="card-grid">
<?php foreach ($organizations as $organization) : ?>
<?php $numbers = $figures[(int) $organization['id']] ?? ['followers' => 0, 'upcoming' => 0]; ?>
    <article class="card org-card">
        <div class="org-card-art"><?php echo cover_art((int) $organization['id']); ?></div>
        <div class="org-card-body">
            <?php echo avatar($organization['name'], 'avatar-square'); ?>
            <h2 class="opp-org-name"><a href="<?php echo e(url('organization.php?id=' . (int) $organization['id'])); ?>"><?php echo e($organization['name']); ?></a><?php echo verified_mark(); ?></h2>
            <p class="muted small-text"><?php echo e(OPP_ORG_TYPES[$organization['type']] ?? ''); ?> &middot; <?php echo e($organization['location']); ?></p>
            <p class="small-text"><?php echo e(mb_strimwidth($organization['description'], 0, 110, '…', 'UTF-8')); ?></p>
            <div class="org-card-figures">
                <span><strong><?php echo (int) $numbers['upcoming']; ?></strong> upcoming</span>
                <span><strong><?php echo (int) $numbers['followers']; ?></strong> <?php echo (int) $numbers['followers'] === 1 ? 'follower' : 'followers'; ?></span>
            </div>
        </div>
    </article>
<?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
