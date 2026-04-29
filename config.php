<?php
// إعدادات الجلسة - يجب أن تكون قبل session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // غير إلى 1 في HTTPS
    session_set_cookie_params([
        'lifetime' => 3600,
        'path' => '/',
        'secure' => false, // غير إلى true في HTTPS
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}

// تكوين قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'golden_fry_oil');

// تكوين JWT
define('JWT_SECRET', 'your-secret-key-here-change-this-in-production');
define('JWT_ALGORITHM', 'HS256');

// الاتصال بقاعدة البيانات
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // تعيين charset
    $conn->set_charset("utf8mb4");
    
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("خطأ في الاتصال بقاعدة البيانات");
}

// دالة لبدء الجلسة بأمان
function start_secure_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
?>