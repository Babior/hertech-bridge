<?php
// organization-edit.php: request a new organisation page, or edit your own.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$organization_id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$organization = null;
if ($organization_id) {
    $organization = opp_get_organization($organization_id);
    if ($organization === null || (int) $organization['owner_user_id'] !== (int) $viewer['id']) {
        show_error_page(404, 'This organisation is not available.');
    }
    if ($organization['status'] === 'suspended') {
        show_error_page(403, 'A suspended page cannot be edited.');
    }
}
// What the person typed is kept after a validation error
$old = old_input_values() + ($organization ?? ['name' => '', 'type' => '', 'description' => '', 'location' => '']);
$locked = $organization !== null && $organization['status'] === 'verified';

$page_title = $organization === null ? 'Request an organisation page' : 'Edit organisation';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="medium"><a class="back-link" href="<?php echo e(url('organizations.php')); ?>"><?php echo icon('back', 'icon icon-sm'); ?>Organisations</a></div>
<section class="card medium opp-form">
    <h1><?php echo e($page_title); ?></h1>
<?php if ($locked) : ?>
    <p class="form-hint">This page is verified, so only the description and location can change.</p>
<?php else : ?>
    <p class="form-hint">A platform admin checks every new page before it appears to others.</p>
<?php endif; ?>
    <form method="post" action="<?php echo e(url('actions/opportunities/save-organization.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="organization_id" value="<?php echo e((string) (int) ($organization['id'] ?? 0)); ?>">
        <div class="form-group">
            <label for="name">Name</label>
            <input type="text" id="name" name="name" maxlength="120" required value="<?php echo e($old['name']); ?>"<?php echo $locked ? ' disabled' : ''; ?>>
        </div>
        <div class="form-group">
            <label for="type">Type</label>
            <select id="type" name="type" required<?php echo $locked ? ' disabled' : ''; ?>>
                <option value="">Choose one</option>
<?php foreach (OPP_ORG_TYPES as $value => $label) : ?>
                <option value="<?php echo e($value); ?>"<?php echo $old['type'] === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option>
<?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="2000" required data-autogrow><?php echo e($old['description']); ?></textarea>
            <small class="char-count" data-count-for="description"></small>
        </div>
        <div class="form-group">
            <label for="location">Location (city or region)</label>
            <input type="text" id="location" name="location" maxlength="100" required value="<?php echo e($old['location']); ?>">
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
