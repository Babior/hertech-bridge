<?php
// opportunity-edit.php: the owner of a verified organisation creates or edits an activity.
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_adult();
$viewer_id = (int) $viewer['id'];
$opportunity_id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);
$opportunity = null;
$has_applications = false;

if ($opportunity_id) {
    $opportunity = get_opportunity($opportunity_id);
    if ($opportunity === null || !can_manage_organization($viewer_id, (int) $opportunity['organization_id'])) {
        show_error_page(404, 'This activity is not available.');
    }
    if (!in_array($opportunity['status'], ['draft', 'open'], true) || opp_has_started($opportunity)) {
        flash('error', 'This activity can no longer be edited.');
        redirect('opportunity.php?id=' . $opportunity_id);
    }
    $organization_id = (int) $opportunity['organization_id'];
    $has_applications = (bool) identity_query('SELECT 1 FROM applications WHERE opportunity_id = ? LIMIT 1', [$opportunity_id])->fetchColumn();
} else {
    $organization_id = filter_var($_GET['organization_id'] ?? 0, FILTER_VALIDATE_INT);
    if (!$organization_id || !can_manage_organization($viewer_id, $organization_id)) {
        show_error_page(403, 'Only the owner of a verified organisation can create activities.');
    }
}
$organization = opp_get_organization($organization_id);

$defaults = ['title' => '', 'description' => '', 'category' => 'stem', 'location' => '', 'mode' => 'in_person',
             'starts_at' => '', 'ends_at' => '', 'capacity' => '10', 'child_facing' => '1'];
$values = $opportunity ?? $defaults;
foreach (['starts_at', 'ends_at'] as $field) {
    if ($values[$field] !== '') {
        $values[$field] = date('Y-m-d\TH:i', strtotime($values[$field] . ' UTC'));
    }
}
$old = old_input_values() + $values;
$locked = $has_applications ? ' disabled' : '';

$page_title = $opportunity === null ? 'New activity' : 'Edit activity';
$active_nav = 'discover';
require __DIR__ . '/includes/header.php';
?>
<div class="medium"><a class="back-link" href="<?php echo e(url('organization.php?id=' . (int) $organization_id)); ?>"><?php echo icon('back', 'icon icon-sm'); ?><?php echo e($organization['name']); ?></a></div>
<section class="card medium opp-form">
    <h1><?php echo e($page_title); ?></h1>
    <p class="muted">For <?php echo e($organization['name']); ?></p>
<?php if ($has_applications) : ?>
    <p class="alert">People have already applied, so only the description can change.</p>
<?php endif; ?>
    <form method="post" action="<?php echo e(url('actions/opportunities/save-opportunity.php')); ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="opportunity_id" value="<?php echo e((string) (int) $opportunity_id); ?>">
        <input type="hidden" name="organization_id" value="<?php echo e((string) $organization_id); ?>">
        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" maxlength="120" required value="<?php echo e($old['title']); ?>"<?php echo $locked; ?>>
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="2000" required data-autogrow><?php echo e($old['description']); ?></textarea>
            <small class="char-count" data-count-for="description"></small>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="category">Category</label>
                <select id="category" name="category"<?php echo $locked; ?>>
<?php foreach (OPP_CATEGORIES as $value => $label) : ?>
                    <option value="<?php echo e($value); ?>"<?php echo $old['category'] === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option>
<?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="mode">How</label>
                <select id="mode" name="mode"<?php echo $locked; ?>>
<?php foreach (OPP_MODES as $value => $label) : ?>
                    <option value="<?php echo e($value); ?>"<?php echo $old['mode'] === $value ? ' selected' : ''; ?>><?php echo e($label); ?></option>
<?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" maxlength="120" value="<?php echo e($old['location']); ?>"<?php echo $locked; ?>>
            <p class="form-hint">Leave empty for a remote activity.</p>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="starts_at">Starts</label>
                <input type="datetime-local" id="starts_at" name="starts_at" required value="<?php echo e($old['starts_at']); ?>"<?php echo $locked; ?>>
            </div>
            <div class="form-group">
                <label for="ends_at">Ends</label>
                <input type="datetime-local" id="ends_at" name="ends_at" required value="<?php echo e($old['ends_at']); ?>"<?php echo $locked; ?>>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="capacity">Volunteer places (1 to 100)</label>
                <input type="number" id="capacity" name="capacity" min="1" max="100" required value="<?php echo e((string) $old['capacity']); ?>"<?php echo $locked; ?>>
            </div>
            <div class="form-group">
                <label for="child_facing">Will volunteers work with children?</label>
                <select id="child_facing" name="child_facing"<?php echo $locked; ?>>
                    <option value="1"<?php echo (string) $old['child_facing'] === '1' ? ' selected' : ''; ?>>Yes</option>
                    <option value="0"<?php echo (string) $old['child_facing'] === '0' ? ' selected' : ''; ?>>No</option>
                </select>
            </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
