<?php
/**
 * HerTech Bridge - Community module helpers (owner: Precious)
 *
 * Loaded ONCE by includes/bootstrap.php after the common functions.
 * This file only DECLARES functions; it never echoes anything.
 *
 * Shared contract implemented here:
 *   can_view_post(array $viewer, array $post): bool
 *
 * Every other function in this file starts with "community_" so it can
 * never clash with Ronald's, Francis's or Jamal's functions.
 */

/* ------------------------------------------------------------------
 * 1. Fixed allowlists (exact enum strings from the shared schema)
 * ------------------------------------------------------------------ */

const COMMUNITY_STAFF_ROLES      = ['moderator', 'admin', 'super_admin'];
const COMMUNITY_AUDIENCES        = ['adult', 'youth_safe'];
const COMMUNITY_REPORT_TYPES     = ['post', 'comment', 'user'];
const COMMUNITY_REPORT_REASONS   = ['harassment', 'unsafe_contact', 'privacy', 'spam', 'other'];
const COMMUNITY_POST_MAX         = 2000;   // body characters
const COMMUNITY_COMMENT_MAX      = 1000;   // comment characters
const COMMUNITY_REPORT_DETAILS_MAX = 500;
const COMMUNITY_LIST_LIMIT       = 50;

/* Image rules */
const COMMUNITY_IMAGE_MAX_BYTES  = 2 * 1024 * 1024;   // 2 MB input
const COMMUNITY_IMAGE_MAX_INPUT_PX = 3000;            // max width/height accepted
const COMMUNITY_IMAGE_MAX_OUTPUT_PX = 1600;           // long edge after resize
const COMMUNITY_IMAGE_KEY_PATTERN = '/^[a-f0-9]{32}\.(jpg|png)$/';

/**
 * Fixed SQL fragment: every user who has blocked the viewer, or whom
 * the viewer has blocked. Uses two parameters :hidden_a and :hidden_b
 * (both = viewer id). Written once here so every query hides blocked
 * people in exactly the same way. No user input is ever inserted here.
 */
const COMMUNITY_HIDDEN_USERS_CTE = '
    WITH hidden_users AS (
        SELECT blocked_id AS user_id FROM blocks WHERE blocker_id = :hidden_a
        UNION
        SELECT blocker_id AS user_id FROM blocks WHERE blocked_id = :hidden_b
    )';

/* ------------------------------------------------------------------
 * 2. Small utilities
 * ------------------------------------------------------------------ */

/** Stop the request with an HTTP error (403, 404, 405 ...). */
function community_abort(int $status, string $message): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>'
        . e((string) $status) . '</title></head><body><main style="font-family:system-ui,Arial,sans-serif;padding:32px">'
        . '<h1>' . e((string) $status) . '</h1><p>' . e($message) . '</p>'
        . '<p><a href="' . e(url('feed.php')) . '">Back to feed</a></p></main></body></html>';
    exit;
}

/** Safe UTF-8 character count (works even if mbstring is missing). */
function community_text_length(string $text): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    return (int) preg_match_all('/./us', $text);
}

/**
 * Read a whole-number ID from an array such as $_POST or $_GET.
 * Returns the integer (0 or more) or null if it is missing/invalid.
 */
function community_int_input(array $source, string $key): ?int
{
    if (!isset($source[$key]) || !is_string($source[$key])) {
        return null;
    }
    $value = filter_var($source[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    return $value === false ? null : (int) $value;
}

/** Read a trimmed text field ('' if missing or not a string). */
function community_text_input(array $source, string $key): string
{
    return (isset($source[$key]) && is_string($source[$key])) ? trim($source[$key]) : '';
}

/** True for an active adult whose global role is moderator/admin/super_admin. */
function community_is_staff(array $user): bool
{
    return ($user['status'] ?? '') === 'active'
        && ($user['account_type'] ?? '') === 'adult'
        && in_array($user['role'] ?? '', COMMUNITY_STAFF_ROLES, true);
}

/** Two-letter initials for avatars (no profile photos in the MVP). */
function community_initials(string $name): string
{
    $initials = '';
    foreach (preg_split('/\s+/u', trim($name)) ?: [] as $part) {
        if ($part !== '') {
            $initials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
        }
        if (community_text_length($initials) >= 2) {
            break;
        }
    }
    return function_exists('mb_strtoupper') ? mb_strtoupper($initials, 'UTF-8') : strtoupper($initials);
}

/** Human-readable date, e.g. "6 Dec 2026, 14:05". */
function community_format_date(string $datetime): string
{
    $ts = strtotime($datetime);
    return $ts === false ? '' : date('j M Y, H:i', $ts);
}

/* ------------------------------------------------------------------
 * 3. Loading posts
 * ------------------------------------------------------------------ */

/**
 * Load one post with everything can_view_post() needs:
 * author status/type, organisation status and the organisation owner's status.
 * Returns null if the post does not exist.
 */
function community_get_post(int $post_id, bool $for_update = false): ?array
{
    $sql = 'SELECT p.id, p.author_user_id, p.organization_id, p.body, p.image_key,
                   p.audience, p.status, p.created_at, p.updated_at,
                   a.full_name    AS author_name,
                   a.status       AS author_status,
                   a.account_type AS author_account_type,
                   o.name          AS organization_name,
                   o.status        AS organization_status,
                   o.owner_user_id AS organization_owner_id,
                   ow.status       AS organization_owner_status
            FROM posts p
            JOIN users a ON a.id = p.author_user_id
            LEFT JOIN organizations o ON o.id = p.organization_id
            LEFT JOIN users ow ON ow.id = o.owner_user_id
            WHERE p.id = :post_id';
    if ($for_update) {
        $sql .= ' FOR UPDATE';   // fixed text, used inside a transaction
    }
    $stmt = db()->prepare($sql);
    $stmt->execute([':post_id' => $post_id]);
    $post = $stmt->fetch();
    return $post === false ? null : $post;
}

/**
 * SHARED CONTRACT. Can this viewer see this post in the NORMAL way
 * (feed, detail page, likes, comments, image)?
 *
 * Rules, all must pass:
 *  1. viewer is active
 *  2. post is published
 *  3. author is an active adult
 *  4. if posted for an organisation: organisation verified AND owner active
 *  5. youth viewer: only youth_safe, text-only, organisation posts written by the org owner
 *  6. adult viewer: no block in either direction with the author or the organisation owner
 *
 * Author/staff "preview" of pending or rejected posts is NOT handled here.
 * That is the separate community_can_preview_post() check.
 */
function can_view_post(array $viewer, array $post): bool
{
    // If a caller passed a plain posts row, reload it with the joined fields.
    if (!array_key_exists('author_status', $post)) {
        if (!isset($post['id'])) {
            return false;
        }
        $post = community_get_post((int) $post['id']);
        if ($post === null) {
            return false;
        }
    }

    $viewer_id = (int) ($viewer['id'] ?? 0);
    if ($viewer_id <= 0 || ($viewer['status'] ?? '') !== 'active') {
        return false;
    }
    if ($post['status'] !== 'published') {
        return false;
    }
    if ($post['author_status'] !== 'active' || $post['author_account_type'] !== 'adult') {
        return false;
    }

    $has_org = $post['organization_id'] !== null;
    if ($has_org) {
        if ($post['organization_status'] !== 'verified' || $post['organization_owner_status'] !== 'active') {
            return false;
        }
    }

    // Protected youth accounts: curated, text-only organisation posts only.
    if (($viewer['account_type'] ?? '') === 'youth') {
        return $post['audience'] === 'youth_safe'
            && $post['image_key'] === null
            && $has_org
            && (int) $post['author_user_id'] === (int) $post['organization_owner_id'];
    }

    if (($viewer['account_type'] ?? '') !== 'adult') {
        return false;
    }

    // Blocking works in both directions (is_blocked is Ronald's helper).
    $author_id = (int) $post['author_user_id'];
    if (is_blocked($viewer_id, $author_id)) {
        return false;
    }
    if ($has_org) {
        $owner_id = (int) $post['organization_owner_id'];
        if ($owner_id !== $author_id && is_blocked($viewer_id, $owner_id)) {
            return false;
        }
    }
    return true;
}

/**
 * Separate, explicit preview permission for posts that are NOT published.
 *  - the author (active adult) may preview own pending or rejected posts
 *  - staff may preview pending, rejected and removed posts
 * A preview never allows likes, comments or reports.
 */
function community_can_preview_post(array $viewer, array $post): bool
{
    if (($viewer['status'] ?? '') !== 'active' || ($viewer['account_type'] ?? '') !== 'adult') {
        return false;   // youth never get extra access through preview
    }
    if (community_is_staff($viewer) && in_array($post['status'], ['pending', 'rejected', 'removed'], true)) {
        return true;
    }
    return (int) $post['author_user_id'] === (int) $viewer['id']
        && in_array($post['status'], ['pending', 'rejected'], true);
}

/**
 * Adult feed: global and chronological (newest first), max 50 posts.
 * All visibility filters run INSIDE the SQL before LIMIT, so hidden posts
 * never use up one of the 50 slots. Counts only include likes/comments
 * the viewer is allowed to see.
 */
function community_get_feed_posts(array $viewer): array
{
    $sql = COMMUNITY_HIDDEN_USERS_CTE . '
        SELECT p.id, p.author_user_id, p.organization_id, p.body, p.image_key,
               p.audience, p.status, p.created_at,
               a.full_name AS author_name, a.status AS author_status,
               a.account_type AS author_account_type,
               o.name AS organization_name, o.status AS organization_status,
               o.owner_user_id AS organization_owner_id,
               ow.status AS organization_owner_status,
               (SELECT COUNT(*) FROM post_likes pl
                  JOIN users lu ON lu.id = pl.user_id
                 WHERE pl.post_id = p.id
                   AND lu.status = \'active\' AND lu.account_type = \'adult\'
                   AND pl.user_id NOT IN (SELECT user_id FROM hidden_users)) AS like_count,
               (SELECT COUNT(*) FROM comments c
                  JOIN users cu ON cu.id = c.author_user_id
                 WHERE c.post_id = p.id AND c.status = \'published\'
                   AND cu.status = \'active\' AND cu.account_type = \'adult\'
                   AND c.author_user_id NOT IN (SELECT user_id FROM hidden_users)) AS comment_count,
               EXISTS (SELECT 1 FROM post_likes ml
                        WHERE ml.post_id = p.id AND ml.user_id = :viewer_like) AS liked_by_me
        FROM posts p
        JOIN users a ON a.id = p.author_user_id
        LEFT JOIN organizations o ON o.id = p.organization_id
        LEFT JOIN users ow ON ow.id = o.owner_user_id
        WHERE p.status = \'published\'
          AND a.status = \'active\' AND a.account_type = \'adult\'
          AND (p.organization_id IS NULL OR (o.status = \'verified\' AND ow.status = \'active\'))
          AND p.author_user_id NOT IN (SELECT user_id FROM hidden_users)
          AND (o.owner_user_id IS NULL OR o.owner_user_id NOT IN (SELECT user_id FROM hidden_users))
        ORDER BY p.created_at DESC, p.id DESC
        LIMIT ' . COMMUNITY_LIST_LIMIT;

    $viewer_id = (int) $viewer['id'];
    $stmt = db()->prepare($sql);
    $stmt->execute([':hidden_a' => $viewer_id, ':hidden_b' => $viewer_id, ':viewer_like' => $viewer_id]);

    // Defence in depth: run the PHP rule as well, in case SQL and PHP ever disagree.
    return array_values(array_filter($stmt->fetchAll(), fn(array $p) => can_view_post($viewer, $p)));
}

/** Youth feed: published, youth_safe, text-only organisation posts by the org owner. */
function community_get_youth_feed_posts(array $viewer): array
{
    $sql = 'SELECT p.id, p.author_user_id, p.organization_id, p.body, p.image_key,
                   p.audience, p.status, p.created_at,
                   a.full_name AS author_name, a.status AS author_status,
                   a.account_type AS author_account_type,
                   o.name AS organization_name, o.status AS organization_status,
                   o.owner_user_id AS organization_owner_id,
                   ow.status AS organization_owner_status
            FROM posts p
            JOIN users a ON a.id = p.author_user_id
            JOIN organizations o ON o.id = p.organization_id
            JOIN users ow ON ow.id = o.owner_user_id
            WHERE p.status = \'published\'
              AND p.audience = \'youth_safe\'
              AND p.image_key IS NULL
              AND p.author_user_id = o.owner_user_id
              AND a.status = \'active\' AND a.account_type = \'adult\'
              AND o.status = \'verified\' AND ow.status = \'active\'
            ORDER BY p.created_at DESC, p.id DESC
            LIMIT ' . COMMUNITY_LIST_LIMIT;
    $rows = db()->query($sql)->fetchAll();
    return array_values(array_filter($rows, fn(array $p) => can_view_post($viewer, $p)));
}

/** The viewer's own pending/rejected posts (so authors can see what is in review). */
function community_get_own_unpublished_posts(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT id, body, status, created_at FROM posts
         WHERE author_user_id = :user_id AND status IN (\'pending\', \'rejected\')
         ORDER BY created_at DESC, id DESC LIMIT 10'
    );
    $stmt->execute([':user_id' => $user_id]);
    return $stmt->fetchAll();
}

/** Verified organisations this user owns (choices in the post composer). */
function community_get_postable_organizations(int $user_id): array
{
    $stmt = db()->prepare(
        'SELECT id, name FROM organizations
         WHERE owner_user_id = :user_id AND status = \'verified\'
         ORDER BY name ASC, id ASC LIMIT ' . COMMUNITY_LIST_LIMIT
    );
    $stmt->execute([':user_id' => $user_id]);
    // Final authority is Ronald's can_manage_organization().
    return array_values(array_filter($stmt->fetchAll(),
        fn(array $o) => can_manage_organization($user_id, (int) $o['id'])));
}

/* ------------------------------------------------------------------
 * 4. Likes and comments (viewer-visible only)
 * ------------------------------------------------------------------ */

/** Visible comments on a post, newest first. Hides removed comments,
 *  suspended or youth authors, and anyone in a block with the viewer. */
function community_get_comments(int $post_id, int $viewer_id): array
{
    $sql = COMMUNITY_HIDDEN_USERS_CTE . '
        SELECT c.id, c.author_user_id, c.body, c.created_at, u.full_name AS author_name
        FROM comments c
        JOIN users u ON u.id = c.author_user_id
        WHERE c.post_id = :post_id
          AND c.status = \'published\'
          AND u.status = \'active\' AND u.account_type = \'adult\'
          AND c.author_user_id NOT IN (SELECT user_id FROM hidden_users)
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT ' . COMMUNITY_LIST_LIMIT;
    $stmt = db()->prepare($sql);
    $stmt->execute([':hidden_a' => $viewer_id, ':hidden_b' => $viewer_id, ':post_id' => $post_id]);
    return $stmt->fetchAll();
}

/** Like count visible to this viewer, and whether the viewer liked it. */
function community_get_like_summary(int $post_id, int $viewer_id): array
{
    $sql = COMMUNITY_HIDDEN_USERS_CTE . '
        SELECT
          (SELECT COUNT(*) FROM post_likes pl
             JOIN users lu ON lu.id = pl.user_id
            WHERE pl.post_id = :post_a
              AND lu.status = \'active\' AND lu.account_type = \'adult\'
              AND pl.user_id NOT IN (SELECT user_id FROM hidden_users)) AS like_count,
          EXISTS (SELECT 1 FROM post_likes ml
                   WHERE ml.post_id = :post_b AND ml.user_id = :viewer_like) AS liked_by_me';
    $stmt = db()->prepare($sql);
    $stmt->execute([
        ':hidden_a' => $viewer_id, ':hidden_b' => $viewer_id,
        ':post_a' => $post_id, ':post_b' => $post_id, ':viewer_like' => $viewer_id,
    ]);
    $row = $stmt->fetch();
    return ['like_count' => (int) $row['like_count'], 'liked_by_me' => (bool) $row['liked_by_me']];
}

/** Load a comment together with its author's status. */
function community_get_comment(int $comment_id): ?array
{
    $stmt = db()->prepare(
        'SELECT c.id, c.post_id, c.author_user_id, c.body, c.status,
                u.status AS author_status, u.account_type AS author_account_type
         FROM comments c JOIN users u ON u.id = c.author_user_id
         WHERE c.id = :comment_id'
    );
    $stmt->execute([':comment_id' => $comment_id]);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/* ------------------------------------------------------------------
 * 5. Reports: can the reporter see the thing they are reporting?
 * ------------------------------------------------------------------ */

/**
 * $target_type has ALREADY been checked against COMMUNITY_REPORT_TYPES.
 * Each type uses its own fixed query; the table name never comes from input.
 */
function community_can_report_target(array $viewer, string $target_type, int $target_id): bool
{
    $is_youth = ($viewer['account_type'] ?? '') === 'youth';

    if ($target_type === 'post') {
        $post = community_get_post($target_id);
        return $post !== null && can_view_post($viewer, $post);   // youth: curated posts only
    }

    if ($is_youth) {
        return false;   // youth may only report curated posts
    }

    if ($target_type === 'comment') {
        $comment = community_get_comment($target_id);
        if ($comment === null || $comment['status'] !== 'published'
            || $comment['author_status'] !== 'active' || $comment['author_account_type'] !== 'adult') {
            return false;
        }
        if (is_blocked((int) $viewer['id'], (int) $comment['author_user_id'])) {
            return false;
        }
        $post = community_get_post((int) $comment['post_id']);
        return $post !== null && can_view_post($viewer, $post);
    }

    if ($target_type === 'user') {
        if ($target_id === (int) $viewer['id']) {
            return false;
        }
        $stmt = db()->prepare('SELECT * FROM users WHERE id = :id');
        $stmt->execute([':id' => $target_id]);
        $target = $stmt->fetch();
        return $target !== false && can_view_profile($viewer, $target);
    }

    return false;
}

/* ------------------------------------------------------------------
 * 6. Images: secure upload and private storage
 * ------------------------------------------------------------------ */

function community_valid_image_key(?string $key): bool
{
    return is_string($key) && preg_match(COMMUNITY_IMAGE_KEY_PATTERN, $key) === 1;
}

/** Absolute private path for a stored image key (key must already be valid). */
function community_image_path(string $key): string
{
    return rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $key;
}

/** Delete a file we created ourselves (used when the DB write fails). */
function community_delete_image(?string $key): void
{
    if (community_valid_image_key($key)) {
        $path = community_image_path($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/** True if the browser actually sent a file in this field. */
function community_file_was_sent(?array $file): bool
{
    return is_array($file) && isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

/**
 * Validate an uploaded image and store a clean, re-encoded copy.
 * Returns ['ok' => true, 'key' => '...'] or ['ok' => false, 'error' => '...'].
 *
 * Checks in order: GD available -> PHP upload error -> real uploaded file
 * -> size <= 2 MB -> MIME by fileinfo (jpeg/png only) -> dimensions <= 3000
 * -> GD decode -> resize long edge to <= 1600 -> re-encode (strips EXIF/metadata
 * and any hidden code) -> save under random hex name OUTSIDE the web root.
 */
function community_store_uploaded_image(array $file): array
{
    if (!extension_loaded('gd') || !function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng')) {
        return ['ok' => false, 'error' => 'Image upload is not available on this server (GD missing).'];
    }

    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'error' => 'Image must be 2 MB or smaller.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The image upload failed. Please try again.'];
    }

    $tmp = $file['tmp_name'] ?? '';
    if (!is_string($tmp) || $tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'The image upload failed. Please try again.'];
    }

    $size = filesize($tmp);
    if ($size === false || $size <= 0 || $size > COMMUNITY_IMAGE_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Image must be 2 MB or smaller.'];
    }

    // Look at the real file contents, NOT the file name or the browser's claimed type.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if ($mime !== 'image/jpeg' && $mime !== 'image/png') {
        return ['ok' => false, 'error' => 'Only JPG and PNG images are allowed.'];
    }

    $info = @getimagesize($tmp);
    if ($info === false) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }
    [$width, $height, $type] = $info;
    $expected_type = $mime === 'image/jpeg' ? IMAGETYPE_JPEG : IMAGETYPE_PNG;
    if ($type !== $expected_type || $width < 1 || $height < 1
        || $width > COMMUNITY_IMAGE_MAX_INPUT_PX || $height > COMMUNITY_IMAGE_MAX_INPUT_PX) {
        return ['ok' => false, 'error' => 'Image must be a JPG or PNG no larger than 3000 x 3000 pixels.'];
    }

    $source = $mime === 'image/jpeg' ? @imagecreatefromjpeg($tmp) : @imagecreatefrompng($tmp);
    if ($source === false) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }

    // Shrink so the long edge is at most 1600 px (never enlarge).
    $scale = min(1, COMMUNITY_IMAGE_MAX_OUTPUT_PX / max($width, $height));
    $new_w = max(1, (int) round($width * $scale));
    $new_h = max(1, (int) round($height * $scale));

    $clean = imagecreatetruecolor($new_w, $new_h);
    if ($mime === 'image/png') {
        imagealphablending($clean, false);
        imagesavealpha($clean, true);
    }
    imagecopyresampled($clean, $source, 0, 0, 0, 0, $new_w, $new_h, $width, $height);

    $upload_dir = rtrim(UPLOAD_DIR, '/\\');
    if (!is_dir($upload_dir) || !is_writable($upload_dir)) {
        return ['ok' => false, 'error' => 'Image storage is not configured. Please tell the team.'];
    }

    $ext = $mime === 'image/jpeg' ? 'jpg' : 'png';
    $key = bin2hex(random_bytes(16)) . '.' . $ext;     // random name: user never chooses it
    $path = community_image_path($key);

    $saved = $ext === 'jpg' ? imagejpeg($clean, $path, 85) : imagepng($clean, $path, 6);
    if (!$saved) {
        @unlink($path);
        return ['ok' => false, 'error' => 'The image could not be saved.'];
    }
    return ['ok' => true, 'key' => $key];
}
