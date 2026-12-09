<?php
// actions/identity/register.php
// POST fields: full_name, email, password, password_confirm, birth_date, accept_terms (1), csrf_token
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();

// A logged-in person has no reason to register again
if (current_user() !== null) {
    redirect('feed.php');
}

// 1. Check the form. The role and account type are NOT read from the form at all.
[$clean, $errors] = validate_registration($_POST);

// What we give back to the form if something is wrong (never the passwords)
$old_values = [
    'full_name'  => $clean['full_name'],
    'email'      => $clean['email'],
    'birth_date' => $clean['birth_date'],
];

if ($errors) {
    flash_error_with_input(implode(' ', $errors), $old_values);
    redirect('register.php');
}

// 2. Is the email already used?
$existing = db()->prepare('SELECT 1 FROM users WHERE email = ? LIMIT 1');
$existing->execute([$clean['email']]);
if ($existing->fetchColumn()) {
    flash_error_with_input('An account with that email address already exists. Please log in instead.', $old_values);
    redirect('register.php');
}

// 3. Save the new member. The server decides adult + member + active.
try {
    $insert = db()->prepare(
        "INSERT INTO users (full_name, email, password_hash, birth_date, account_type, role, status, terms_accepted_at)
         VALUES (?, ?, ?, ?, 'adult', 'member', 'active', ?)"
    );
    $insert->execute([
        $clean['full_name'],
        $clean['email'],
        password_hash($clean['password'], PASSWORD_DEFAULT),
        $clean['birth_date'],
        gmdate('Y-m-d H:i:s'),
    ]);
} catch (PDOException $error) {
    // 1062 = duplicate key. Two people can register the same email at the same moment,
    // and the database's UNIQUE rule catches the second one.
    if (isset($error->errorInfo[1]) && (int) $error->errorInfo[1] === 1062) {
        flash_error_with_input('An account with that email address already exists. Please log in instead.', $old_values);
        redirect('register.php');
    }
    throw $error;
}

// 4. Done: send them to the login page
flash('success', 'Your account was created. You can log in now.');
redirect('login.php');
