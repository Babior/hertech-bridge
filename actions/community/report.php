<?php
/**
 * actions/community/report.php - Report a post, comment or user (owner: Precious)
 * POST fields: csrf_token, target_type (post|comment|user), target_id,
 *              reason (harassment|unsafe_contact|privacy|spam|other), details (0-500)
 *
 * Any active member may report, INCLUDING protected youth accounts,
 * but youth may only report curated posts they can see.
 * One report per reporter per target (UNIQUE key in the database).
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$viewer = require_login();            // youth allowed here

$target_type = community_text_input($_POST, 'target_type');
$target_id   = community_int_input($_POST, 'target_id');
$reason      = community_text_input($_POST, 'reason');
$details     = community_text_input($_POST, 'details');

// Allowlist check: target_type is compared to fixed strings, never used to build SQL.
if (!in_array($target_type, COMMUNITY_REPORT_TYPES, true) || $target_id === null || $target_id <= 0) {
    community_abort(404, 'Not found.');
}
if (!in_array($reason, COMMUNITY_REPORT_REASONS, true)) {
    flash('error', 'Please choose a reason for your report.');
    redirect('feed.php');
}
if (community_text_length($details) > COMMUNITY_REPORT_DETAILS_MAX) {
    flash('error', 'Report details must be 500 characters or fewer.');
    redirect('feed.php');
}

// You can only report something you are allowed to see (youth: curated posts only).
if (!community_can_report_target($viewer, $target_type, $target_id)) {
    community_abort(404, 'Not found.');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO reports (reporter_user_id, target_type, target_id, reason, details)
         VALUES (:reporter, :type, :target, :reason, :details)'
    );
    $stmt->execute([
        ':reporter' => (int) $viewer['id'], ':type' => $target_type,
        ':target' => $target_id, ':reason' => $reason, ':details' => $details,
    ]);
} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {             // UNIQUE(reporter_user_id, target_type, target_id)
        flash('error', 'You have already reported this.');
        redirect('feed.php');
    }
    throw $ex;                                     // anything else is a real error (logged, not shown)
}

flash('success', 'Thank you. Our moderators will review your report.');
redirect('feed.php');
