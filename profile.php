<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "golden_fry_oil";


$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}


$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM user WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي - Golden Fry Oil</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 800px;
            margin: 50px auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .profile-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .profile-header h1 {
            color: #d4af37;
        }
        .profile-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .info-card {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #d4af37;
        }
        .info-card h3 {
            margin-top: 0;
            color: #333;
        }
        .info-card p {
            margin-bottom: 0;
            color: #666;
        }
        .logout-btn {
            display: block;
            width: 100%;
            padding: 10px;
            background: #d4af37;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
            text-align: center;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="profile-header">
            <h1>الملف الشخصي</h1>
            <p>مرحباً بك <?php echo htmlspecialchars($user['user_name']); ?></p>
        </div>

        <div class="profile-info">
            <div class="info-card">
                <h3>المعلومات الأساسية</h3>
                <p><strong>اسم المستخدم:</strong> <?php echo htmlspecialchars($user['user_name']); ?></p>
                <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($user['user_email']); ?></p>
                <p><strong>نوع الحساب:</strong> <?php echo htmlspecialchars($user['user_type']); ?></p>
            </div>

            <div class="info-card">
                <h3>معلومات الاتصال</h3>
                <p><strong>رقم الهاتف:</strong> <?php echo htmlspecialchars($user['user_phone'] ?? 'غير محدد'); ?></p>
                <p><strong>المنطقة:</strong> <?php echo htmlspecialchars($user['user_territory'] ?? 'غير محدد'); ?></p>
            </div>
        </div>

        <a href="logout.php" class="logout-btn">تسجيل الخروج</a>
    </div>
</body>
</html>