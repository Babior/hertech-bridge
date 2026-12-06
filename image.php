<?php
/**
 * image.php?post_id=… - Authorised image delivery (owner: Precious)
 *
 * Images are stored OUTSIDE the web root, so the browser can never fetch them
 * directly. Every request comes through here and is checked again:
 *   published post -> only viewers who pass can_view_post() (never youth: youth posts are text-only)
 *   pending/rejected -> only the author or staff (preview)
 *   removed -> staff only
 * The browser never sees the storage path or the stored file name.
 */
require_once __DIR__ . '/includes/bootstrap.php';

$viewer = require_login();

$post_id = community_int_input($_GET, 'post_id');
if ($post_id === null || $post_id <= 0) {
    community_abort(404, 'Image not found.');
}

$post = community_get_post($post_id);
if ($post === null || $post['image_key'] === null) {
    community_abort(404, 'Image not found.');
}

$allowed = false;
if ($post['status'] === 'published') {
    $allowed = can_view_post($viewer, $post);
} else {
    // pending/rejected: author or staff; removed: staff only (both inside this helper)
    $allowed = community_can_preview_post($viewer, $post);
}
if (!$allowed) {
    community_abort(404, 'Image not found.');
}

$key = $post['image_key'];
if (!community_valid_image_key($key)) {        // never trust even our own DB value blindly
    community_abort(404, 'Image not found.');
}
$path = community_image_path($key);
if (!is_file($path) || !is_readable($path)) {
    community_abort(404, 'Image not found.');
}

$mime = str_ends_with($key, '.png') ? 'image/png' : 'image/jpeg';   // fixed, from our own key

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('X-Content-Type-Options: nosniff');            // browser must not guess another type
header('Cache-Control: private, no-store');           // no shared/proxy caching of private images
header('Content-Disposition: inline; filename="post-' . $post_id . '.' . substr($key, -3) . '"');
readfile($path);
exit;
