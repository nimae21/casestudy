<?php
require_once __DIR__ . '/vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->load();

define('DB_PORT', $_ENV['DB_PORT']);
define('DB_HOST', $_ENV['DB_HOST']);
define('DB_USER', $_ENV['DB_USER']);
define('DB_PASS', $_ENV['DB_PASS']);
define('DB_NAME', $_ENV['DB_NAME']);

define('PUSHER_APP_ID', $_ENV['PUSHER_APP_ID']);
define('PUSHER_APP_KEY', $_ENV['PUSHER_APP_KEY']);
define('PUSHER_APP_SECRET', $_ENV['PUSHER_APP_SECRET']);
define('PUSHER_HOST', $_ENV['PUSHER_HOST']);
define('PUSHER_PORT', $_ENV['PUSHER_PORT']);
define('PUSHER_CLUSTER', $_ENV['PUSHER_CLUSTER']);

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

require_once __DIR__ . '/includes/functions.php';
?>