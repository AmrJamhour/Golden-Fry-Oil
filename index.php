<?php
session_start();
require_once 'config.php';
require_once 'function.php';

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

if (isset($_SESSION['user_id']) && isAdmin()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM user WHERE user_name = ? AND user_type = 'admin'";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        $error = "خطأ في إعداد الاستعلام: " . $conn->error;
    } else {
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['user_pw'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['user_name'];
                $_SESSION['user_email'] = $user['user_email'];
                $_SESSION['user_type'] = $user['user_type'];

                header("Location: dashboard.php");
                exit();
            } else {
                $error = 'كلمة المرور غير صحيحة';
            }
        } else {
            $error = 'اسم المستخدم غير صحيح أو ليس لديك صلاحيات مدير';
        }
        $stmt->close();
    }
}
?>