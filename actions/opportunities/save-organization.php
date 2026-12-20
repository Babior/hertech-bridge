<?php
// POST: organization_id (0 new), name, type, description, location
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];
$organization_id = filter_var($_POST['organization_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
if ($organization_id === false) {
    show_error_page(404, 'This organisation is not available.');
}

$existing = null;
$input = $_POST;
if ($organization_id > 0) {
    $existing = opp_get_organization($organization_id);
    if ($existing === null || (int) $existing['owner_user_id'] !== $user_id) {
        show_error_page(404, 'This organisation is not available.');
    }
    if ($existing['status'] === 'suspended') {
        show_error_page(403, 'A suspended page cannot be edited.');
    }
    if ($existing['status'] === 'verified') {
        // A verified name or type cannot be changed here, so reject a different value
        foreach (['name', 'type'] as $field) {
            if (isset($input[$field]) && clean_text($input[$field]) !== $existing[$field]) {
                flash('error', 'A verified page keeps its name and type. Ask an admin if they must change.');
                redirect('organization-edit.php?id=' . $organization_id);
            }
            $input[$field] = $existing[$field];
        }
    }
}

[$values, $errors] = opp_validate_organization($input);
if ($errors) {
    flash_error_with_input(implode(' ', $errors), $values);
    redirect($organization_id > 0 ? 'organization-edit.php?id=' . $organization_id : 'organization-edit.php');
}

if ($existing === null) {
    identity_query(
        "INSERT INTO organizations (owner_user_id, name, type, description, location, status) VALUES (?, ?, ?, ?, ?, 'pending')",
        [$user_id, $values['name'], $values['type'], $values['description'], $values['location']]
    );
    $organization_id = (int) db()->lastInsertId();
    flash('success', 'Your request was sent. An admin will check it.');
} else {
    // A rejected page goes back to pending when it is saved again. Verified stays verified.
    $status = $existing['status'] === 'verified' ? 'verified' : 'pending';
    identity_query(
        "UPDATE organizations SET name = ?, type = ?, description = ?, location = ?, status = ?
         WHERE id = ? AND owner_user_id = ? AND status <> 'suspended'",
        [$values['name'], $values['type'], $values['description'], $values['location'], $status, $organization_id, $user_id]
    );
    flash('success', 'Organisation page saved.');
}
redirect('organization.php?id=' . $organization_id);
