<?php
// POST: opportunity_id (0 new), organization_id, title, description, category, location, mode,
//       starts_at, ends_at, capacity, child_facing
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];
$opportunity_id = (int) filter_var($_POST['opportunity_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'default' => 0]]);
$organization_id = (int) filter_var($_POST['organization_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'default' => 0]]);

$pdo = db();
$pdo->beginTransaction();

$existing = null;
$input = $_POST;
$has_applications = false;
if ($opportunity_id > 0) {
    $existing = opp_lock_opportunity($opportunity_id);
    if ($existing === null) {
        $pdo->rollBack();
        show_error_page(404, 'This activity is not available.');
    }
    // The saved organisation is used, never the posted one
    $organization_id = (int) $existing['organization_id'];
}
if (!can_manage_organization($user_id, $organization_id)) {
    $pdo->rollBack();
    show_error_page(403, 'Only the owner of a verified organisation can manage its activities.');
}
if ($existing !== null) {
    if (!in_array($existing['status'], ['draft', 'open'], true) || opp_has_started($existing)) {
        $pdo->rollBack();
        flash('error', 'This activity can no longer be edited.');
        redirect('opportunity.php?id=' . $opportunity_id);
    }
    $has_applications = (bool) identity_query('SELECT 1 FROM applications WHERE opportunity_id = ? LIMIT 1', [$opportunity_id])->fetchColumn();
}

if ($has_applications) {
    // Everything except the description is frozen once someone has applied
    $saved = [
        'title' => $existing['title'], 'category' => $existing['category'], 'location' => $existing['location'],
        'mode' => $existing['mode'], 'capacity' => (string) $existing['capacity'], 'child_facing' => (string) $existing['child_facing'],
        'starts_at' => date('Y-m-d\TH:i', strtotime($existing['starts_at'] . ' UTC')),
        'ends_at' => date('Y-m-d\TH:i', strtotime($existing['ends_at'] . ' UTC')),
    ];
    foreach ($saved as $field => $value) {
        if (isset($input[$field]) && clean_text($input[$field]) !== $value) {
            $pdo->rollBack();
            flash('error', 'People have already applied, so only the description can change.');
            redirect('opportunity-edit.php?id=' . $opportunity_id);
        }
        $input[$field] = $value;
    }
}

[$values, $errors] = opp_validate_opportunity($input);
if ($errors) {
    $pdo->rollBack();
    $typed = [];
    foreach (['title', 'description', 'category', 'location', 'mode', 'starts_at', 'ends_at', 'capacity', 'child_facing'] as $field) {
        $typed[$field] = clean_text($input[$field] ?? '');
    }
    flash_error_with_input(implode(' ', $errors), $typed);
    redirect($opportunity_id > 0 ? 'opportunity-edit.php?id=' . $opportunity_id : 'opportunity-edit.php?organization_id=' . $organization_id);
}

$row = [$values['title'], $values['description'], $values['category'], $values['location'], $values['mode'],
        $values['starts_at'], $values['ends_at'], $values['capacity'], (int) $values['child_facing']];
if ($existing === null) {
    identity_query(
        "INSERT INTO opportunities (title, description, category, location, mode, starts_at, ends_at, capacity, child_facing, organization_id, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft')",
        array_merge($row, [$organization_id])
    );
    $opportunity_id = (int) $pdo->lastInsertId();
    $message = 'Draft saved. Publish it when you are ready.';
} else {
    identity_query(
        'UPDATE opportunities SET title = ?, description = ?, category = ?, location = ?, mode = ?,
                starts_at = ?, ends_at = ?, capacity = ?, child_facing = ? WHERE id = ?',
        array_merge($row, [$opportunity_id])
    );
    $message = 'Activity saved.';
}
$pdo->commit();
flash('success', $message);
redirect('opportunity.php?id=' . $opportunity_id);
