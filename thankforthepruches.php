<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

require_once 'config.php';

$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT user_name, visa_id FROM user WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($user_name, $visa_id);
$stmt->fetch();
$stmt->close();

$last4 = 'XXXX'; 


if ($visa_id) {
    $stmt = $conn->prepare("SELECT visa_name FROM visa WHERE visa_id = ?");
    $stmt->bind_param("i", $visa_id);
    $stmt->execute();
    $stmt->bind_result($visa_name);
    $stmt->fetch();
    $stmt->close();

    $last4 = substr($visa_name, -4);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thank You for Your Purchase!</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(-45deg, #ff6ec7, #ff8c00, #6a5acd, #32cd32);
            background-size: 400% 400%;
            animation: gradientBackground 10s ease infinite;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            color: #333;
        }

        .container {
            text-align: center;
            max-width: 600px;
            margin: 20px;
            padding: 20px;
            background-color: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        .thank-you-message h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: #f4a300;
        }

        .thank-you-message p {
            font-size: 1.1rem;
            color: #555;
        }

        .animation-container {
            margin-top: 20px;
            height: 100px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .animation {
            width: 50px;
            height: 50px;
            background-color: #f4a300;
            border-radius: 50%;
            animation: bounce 1.5s infinite;
        }

        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-20px);
            }
        }

        @keyframes gradientBackground {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="thank-you-message">
            <h1>Thank You, <?= htmlspecialchars($user_name) ?>!</h1>
            <p>Your payment (ending in <?= htmlspecialchars($last4) ?>) has been received.</p>
            <p>Your order is being processed and will be shipped soon.</p>
        </div>
        <div class="animation-container">
            <div class="animation"></div>
        </div>
    </div>

    <script>
        setTimeout(() => {
            window.location.href = 'page.php'; 
        }, 5000);
    </script>
</body>
</html>
