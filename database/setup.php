<?php
// database/setup.php: one command to prepare a fresh local database.
//   DEMO_PASSWORD=choose-one php database/setup.php
// It creates the database if it is missing, imports the schema and adds the demo content.
// It refuses to touch a database that already has tables.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
$config_file = getenv('HERTECH_CONFIG') ?: __DIR__ . '/../config/local.php';
if (!is_file($config_file)) {
    fwrite(STDERR, "Copy config/local.example.php to config/local.php first.\n");
    exit(1);
}
$config = require $config_file;
if (($config['app_env'] ?? '') !== 'local') {
    fwrite(STDERR, "Setup only runs when app_env is local.\n");
    exit(1);
}
$password = (string) getenv('DEMO_PASSWORD');
if (strlen($password) < 8 || strlen($password) > 72) {
    fwrite(STDERR, "Set DEMO_PASSWORD to 8 to 72 characters.\n");
    exit(1);
}
$name = (string) $config['db_name'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    fwrite(STDERR, "db_name may only use letters, numbers and underscores.\n");
    exit(1);
}

$pdo = new PDO(
    'mysql:host=' . $config['db_host'] . ';port=' . (int) $config['db_port'] . ';charset=utf8mb4',
    $config['db_user'], $config['db_password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `$name`");
if ($pdo->query('SHOW TABLES')->fetchColumn() !== false) {
    fwrite(STDERR, "The database \"$name\" already has tables. Use an empty one.\n");
    exit(1);
}

$sql = preg_replace('/^--.*$/m', '', (string) file_get_contents(__DIR__ . '/schema.sql'));
foreach (explode(';', $sql) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
echo "Schema imported.\n";

if (!is_dir($config['upload_dir']) && !mkdir($config['upload_dir'], 0770, true)) {
    echo "Warning: could not create the upload folder. Image posts will not work until it exists.\n";
}

foreach (['seed.php', 'demo-data.php'] as $script) {
    $process = proc_open([PHP_BINARY, __DIR__ . '/' . $script], [STDIN, STDOUT, STDERR], $pipes);
    $exit = proc_close($process);
    if ($exit !== 0) {
        exit($exit);
    }
}
echo "Ready. Sign in as owner@test.example, admin@test.example, mod@test.example or super@test.example\n";
echo "with the password you chose.\n";
