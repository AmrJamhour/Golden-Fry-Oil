<?php
// logout.php
require_once 'config.php'; 
require_once 'function.php';


session_start([
    'cookie_lifetime' => 86400,
    'cookie_secure'   => true,   
    'cookie_httponly' => true,  
    'use_strict_mode' => true    
]);


logActivity($_SESSION['user_id'] ?? 0, "قام بتسجيل الخروج");

$_SESSION = [];


if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,  
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}


session_destroy();


header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Location: login.html"); 
exit();  
?>