<?php
// router.php: only for PHP's built-in server on your own computer.
//   php -S localhost:8000 router.php
// It blocks the private folders that Apache blocks with .htaccess files.
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (preg_match('#(^|/)\.|^/(config|includes|database|docs|tests)(/|$)|\.(md|sql|log)$|^/router\.php$#i', $path)) {
    http_response_code(404);
    echo 'Not found';
    return true;
}
return false;
