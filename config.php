<?php
// ====== DATABASE SETTINGS (edit these) ======
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'shahidd');
define('DEBUG', false); // true only while developing

// Auto-detect site folder (works in root or in a sub-folder like /aurum)
$__root = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
$__dir  = str_replace('\\', '/', __DIR__);
define('BASE_URL', $__root && strpos($__dir, $__root) === 0 ? substr($__dir, strlen($__root)) : '');

ini_set('display_errors', DEBUG ? '1' : '0');
error_reporting(DEBUG ? E_ALL : E_ALL & ~E_DEPRECATED);
date_default_timezone_set('Asia/Karachi');
