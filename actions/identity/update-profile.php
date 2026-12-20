<?php
// actions/identity/update-profile.php
// POST fields: full_name, headline, bio, skills, affiliation, location, csrf_token
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();

// Check the lengths from the master guide
[$clean, $errors] = validate_profile($_POST);

if ($errors) {
    flash_error_with_input(implode(' ', $errors), $clean);
    redirect('profile-edit.php');
}

// The WHERE id comes from the session, so you can only ever change your own row.
// Any "user_id" or "role" sent in the form is ignored.
$update = db()->prepare(
    'UPDATE users
     SET full_name = ?, headline = ?, bio = ?, skills = ?, affiliation = ?, location = ?
     WHERE id = ?'
);
$update->execute([
    $clean['full_name'],
    $clean['headline'],
    $clean['bio'],
    $clean['skills'],
    $clean['affiliation'],
    $clean['location'],
    (int) $user['id'],
]);

flash('success', 'Your profile was saved.');
redirect('profile.php');
