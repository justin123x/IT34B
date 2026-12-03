<?php
ini_set('session.use_cookies', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_lifetime', '0');
ini_set('session.cookie_httponly', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../functions/activity.php';
require_once __DIR__ . '/../functions/auth.php';
require_once __DIR__ . '/../functions/session.php';
require_once __DIR__ . '/../functions/redirect.php';
require_once __DIR__ . '/../functions/csrf.php';
require_once __DIR__ . '/../functions/csv.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

define('BASE_URL', 'http://localhost/IT34B');

define('DB_HOST',$_ENV['DB_HOST'] ?? '');
define('DB_NAME',$_ENV['DB_NAME'] ?? '');
define('DB_USER',$_ENV['DB_USER'] ?? '');
define('DB_PASS',$_ENV['DB_PASS'] ?? '');

// ---- Google OAuth ----

define('GOOGLE_CLIENT_ID',     $_ENV['GOOGLE_CLIENT_ID']     ?? '');
define('GOOGLE_CLIENT_SECRET', $_ENV['GOOGLE_CLIENT_SECRET'] ?? '');
define('GOOGLE_REDIRECT_URI',  $_ENV['GOOGLE_REDIRECT_URI']  ?? BASE_URL . '/auth/google-callback.php');

define('ALLOW_ANY_LOGIN', true);


try{
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
     );
    

}catch(PDOException $e){
    die("Database connection failed: " . $e->getMessage());
}

?>
