<?php
// actions/identity/follow.php
// POST fields: target_type (user or organization), target_id, intent (follow or unfollow), csrf_token
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];

// ---- Check the form values against allowed lists ----
$target_type = $_POST['target_type'] ?? '';
$intent = $_POST['intent'] ?? '';
$target_id = filter_var($_POST['target_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!in_array($target_type, ['user', 'organization'], true) || !in_array($intent, ['follow', 'unfollow'], true) || $target_id === false) {
    flash('error', 'That request was not valid.');
    redirect('network.php');
}
$target_id = (int) $target_id;

if ($target_type === 'user') {
    // ----- Following a person -----
    if ($target_id === $user_id) {
        flash('error', 'You cannot follow yourself.');
        redirect('network.php');
    }

    $target = get_profile_user($target_id);

    if ($intent === 'follow') {
        // The target must be an active adult and not in a block pair with us. Otherwise it "does not exist".
        if ($target === null || $target['status'] !== 'active' || $target['account_type'] !== 'adult' || is_blocked($user_id, $target_id)) {
            show_error_page(404, 'That member is not available.');
        }
        // INSERT IGNORE makes a second click harmless (the table's primary key stops duplicates)
        $statement = db()->prepare('INSERT IGNORE INTO follows (follower_id, followed_id) VALUES (?, ?)');
        $statement->execute([$user_id, $target_id]);
        flash('success', 'You are now following ' . $target['full_name'] . '.');
    } else {
        // Unfollowing only deletes our own row, so it is always allowed
        $statement = db()->prepare('DELETE FROM follows WHERE follower_id = ? AND followed_id = ?');
        $statement->execute([$user_id, $target_id]);
        flash('success', 'You no longer follow that member.');
    }
    redirect('network.php');
}

// ----- Following an organization -----
if ($intent === 'follow') {
    // Must be a verified organization with an active adult owner who is not in a block pair with us
    $statement = db()->prepare(
        "SELECT o.id, o.name, o.owner_user_id
         FROM organizations o
         JOIN users owner ON owner.id = o.owner_user_id
         WHERE o.id = ? AND o.status = 'verified' AND owner.status = 'active' AND owner.account_type = 'adult'
         LIMIT 1"
    );
    $statement->execute([$target_id]);
    $organization = $statement->fetch();

    if (!$organization || is_blocked($user_id, (int) $organization['owner_user_id'])) {
        show_error_page(404, 'That organization is not available.');
    }

    $statement = db()->prepare('INSERT IGNORE INTO organization_follows (user_id, organization_id) VALUES (?, ?)');
    $statement->execute([$user_id, $target_id]);
    flash('success', 'You are now following ' . $organization['name'] . '.');
} else {
    $statement = db()->prepare('DELETE FROM organization_follows WHERE user_id = ? AND organization_id = ?');
    $statement->execute([$user_id, $target_id]);
    flash('success', 'You no longer follow that organization.');
}
redirect('network.php');
