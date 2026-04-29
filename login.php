<?php
session_start();

$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "golden_fry_oil";


$conn = new mysqli($host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['username']) || empty($_POST['password'])) {
        header("Location: login.html?error=empty_fields");
        exit();
    }

    $username = $conn->real_escape_string(trim($_POST['username']));
    $password = $_POST['password'];


    $stmt = $conn->prepare("SELECT user_id, user_name, user_pw, user_type, user_email FROM user WHERE user_name = ?");
    if (!$stmt) {
        header("Location: login.html?error=database_error");
        exit();
    }
    
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        header("Location: login.html?error=invalid_credentials");
        exit();
    }

    $user = $result->fetch_assoc();


    if (!password_verify($password, $user['user_pw'])) {
        header("Location: login.html?error=invalid_credentials");
        exit();
    }


    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['user_name'] = $user['user_name'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['user_email'] = $user['user_email'];
    $_SESSION['logged_in'] = true;

    if ($user['user_type'] === 'admin') {
        header("Location: dashboard.php");
    } else {
        header("Location: page.php");
    }
    exit();
} else {
    header("Location: login.html");
    exit();
}
?>