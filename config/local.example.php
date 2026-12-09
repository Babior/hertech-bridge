<?php
// config/local.example.php
// Copy this file to config/local.php and change the values for your own computer.
// config/local.php is ignored by Git, so never put real passwords in this example file.

return [
    'db_host'     => '127.0.0.1',
    'db_port'     => 3306,
    'db_name'     => 'hertech_bridge',
    'db_user'     => 'root',
    'db_password' => '',                          // XAMPP usually has an empty root password
    'base_url'    => '/hertech-bridge',           // folder name under htdocs, no slash at the end
    'upload_dir'  => '/absolute/path/outside/web/root/hertech-uploads',
    'app_env'     => 'local',                     // 'local' or 'production'
];
