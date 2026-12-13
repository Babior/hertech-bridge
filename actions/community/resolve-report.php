<?php
/**
 * actions/community/resolve-report.php - Staff decision on a report (owner: Precious)
 * POST fields: csrf_token, report_id, decision (dismiss|remove_content|escalate)
 *
 * Rules:
 *   escalate       : open -> escalated
 *   dismiss        : open/escalated -> dismissed   (escalated USER reports belong to admin, not here)
 *   remove_content : open/escalated post or comment report -> content removed, report resolved
 *   A user report can never "remove content"; it can only be escalated or dismissed.
 *   Account suspension is NOT done here (admin module, Jamal).
 * Report update + content removal + audit rows are one transaction.
 */
require_once __DIR__ . '/../../includes/bootstrap.php';

require_post();
verify_csrf();
$staff    = require_role(COMMUNITY_STAFF_ROLES);
$staff_id = (int) $staff['id'];

$report_id = community_int_input($_POST, 'report_id');
$decision  = community_text_input($_POST, 'decision');
if ($report_id === null || $report_id <= 0) {
    community_abort(404, 'Report not found.');
}
if (!in_array($decision, ['dismiss', 'remove_content', 'escalate'], true)) {
    flash('error', 'Invalid decision.');
    redirect('moderation.php');
}

$pdo = db();
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT id, target_type, target_id, reason, status FROM reports WHERE id = :id FOR UPDATE');
    $stmt->execute([':id' => $report_id]);
    $report = $stmt->fetch();
    if ($report === false) {
        $pdo->rollBack();
        community_abort(404, 'Report not found.');
    }

    $type   = $report['target_type'];
    $target = (int) $report['target_id'];
    $from   = $report['status'];
    $error  = null;
    $new_status = null;

    if (!in_array($from, ['open', 'escalated'], true)) {
        $error = 'This report has already been closed.';
    } elseif ($type === 'user' && $from === 'escalated') {
        $error = 'Escalated user reports are handled by an admin.';
    } elseif ($decision === 'escalate') {
        if ($from === 'open') {
            $new_status = 'escalated';
        } else {
            $error = 'This report is already escalated.';
        }
    } elseif ($decision === 'dismiss') {
        $new_status = 'dismissed';
    } else { // remove_content
        if ($type === 'user') {
            $error = 'A user report cannot remove content. Escalate it to an admin or dismiss it.';
        } else {
            $new_status = 'resolved';
        }
    }

    if ($error !== null) {
        $pdo->rollBack();
        flash('error', $error);
        redirect('moderation.php');
    }

    // Remove the reported content. Fixed SQL per type: the table name never comes from input.
    if ($decision === 'remove_content') {
        if ($type === 'post') {
            $lock = $pdo->prepare('SELECT status FROM posts WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $target]);
            $target_status = $lock->fetchColumn();
            if ($target_status === false) {
                $pdo->rollBack();
                flash('error', 'The reported post no longer exists.');
                redirect('moderation.php');
            }
            if ($target_status === 'pending' || $target_status === 'published') {
                $pdo->prepare('UPDATE posts SET status = \'removed\' WHERE id = :id')->execute([':id' => $target]);
                audit_log($staff_id, 'post_remove', 'post', $target, 'from=' . $target_status . ' via_report=' . $report_id);
            }
        } else { // comment
            $lock = $pdo->prepare('SELECT status FROM comments WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $target]);
            $target_status = $lock->fetchColumn();
            if ($target_status === false) {
                $pdo->rollBack();
                flash('error', 'The reported comment no longer exists.');
                redirect('moderation.php');
            }
            if ($target_status === 'published') {
                $pdo->prepare('UPDATE comments SET status = \'removed\' WHERE id = :id')->execute([':id' => $target]);
                audit_log($staff_id, 'comment_remove', 'comment', $target, 'via_report=' . $report_id);
            }
        }
    }

    if ($new_status === 'escalated') {
        $upd = $pdo->prepare('UPDATE reports SET status = \'escalated\' WHERE id = :id AND status = \'open\'');
        $upd->execute([':id' => $report_id]);
    } else {
        $upd = $pdo->prepare(
            'UPDATE reports SET status = :status, resolved_by = :staff, resolved_at = NOW() WHERE id = :id'
        );
        $upd->execute([':status' => $new_status, ':staff' => $staff_id, ':id' => $report_id]);
    }

    // Audit: decision code, target type/id and reason code only. Never the report text.
    audit_log($staff_id, 'report_' . $decision, 'report', $report_id,
        'target=' . $type . ':' . $target . ' reason=' . $report['reason']);

    $pdo->commit();
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('resolve-report failed: ' . $ex->getMessage());
    flash('error', 'The decision could not be saved.');
    redirect('moderation.php');
}

flash('success', 'Report ' . $report_id . ' is now ' . $new_status . '.');
redirect('moderation.php');
