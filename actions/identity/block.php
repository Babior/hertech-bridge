<?php
// actions/identity/block.php
// POST fields: target_user_id, intent (block or unblock), csrf_token
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$user = require_adult();
$user_id = (int) $user['id'];

$intent = $_POST['intent'] ?? '';
$target_id = filter_var($_POST['target_user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!in_array($intent, ['block', 'unblock'], true) || $target_id === false) {
    flash('error', 'That request was not valid.');
    redirect('network.php');
}
$target_id = (int) $target_id;

if ($target_id === $user_id) {
    flash('error', 'You cannot block yourself.');
    redirect('network.php');
}

if ($intent === 'unblock') {
    // Removes only OUR block. Follows that were deleted when blocking are not restored.
    $statement = db()->prepare('DELETE FROM blocks WHERE blocker_id = ? AND blocked_id = ?');
    $statement->execute([$user_id, $target_id]);
    flash('success', 'The person was unblocked.');
    redirect('network.php');
}

// ----- Block: the target must be an existing adult -----
$target = get_profile_user($target_id);
if ($target === null || $target['account_type'] !== 'adult') {
    show_error_page(404, 'That member is not available.');
}

// The block and the follow clean-up happen together or not at all
$pdo = db();
try {
    $pdo->beginTransaction();

    $statement = $pdo->prepare('INSERT IGNORE INTO blocks (blocker_id, blocked_id) VALUES (?, ?)');
    $statement->execute([$user_id, $target_id]);

    // Remove follows in BOTH directions between the two people
    $statement = $pdo->prepare(
        'DELETE FROM follows
         WHERE (follower_id = ? AND followed_id = ?) OR (follower_id = ? AND followed_id = ?)'
    );
    $statement->execute([$user_id, $target_id, $target_id, $user_id]);

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Block failed: ' . $error->getMessage());
    flash('error', 'Sorry, the block could not be saved. Please try again.');
    redirect('network.php');
}

flash('success', 'You blocked ' . $target['full_name'] . '. You cannot see each other any more.');
redirect('network.php');
