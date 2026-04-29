<?php
session_start();
require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

$orderId = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$orderDetails = null;

if ($orderId > 0 && isLoggedIn()) {
    $stmt = $conn->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o
        JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->bind_param("ii", $orderId, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $orderDetails = $result->fetch_assoc();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Thank You - Order Confirmation</title>
    <link rel="stylesheet" href="contactus.css"> 
</head>
<body>
    <section class="contact">
        <div class="content">
            <?php if ($orderDetails): ?>
                <h2>Thank You, <?= htmlspecialchars($orderDetails['username']) ?>!</h2>
                <p>Your order <strong>#<?= $orderDetails['id'] ?></strong> has been successfully placed.</p>
                <p>We’ve sent a confirmation email to: <strong><?= htmlspecialchars($orderDetails['email']) ?></strong></p>

                <h3>Order Summary:</h3>
                <ul>
                    <li><strong>Order ID:</strong> <?= $orderDetails['id'] ?></li>
                    <li><strong>Date:</strong> <?= $orderDetails['order_date'] ?></li>
                    <li><strong>Total Amount:</strong> $<?= number_format($orderDetails['total'], 2) ?></li>
                </ul>

                <a href="index.php" class="animatedBtn">Back to Home</a>
            <?php else: ?>
                <h2>Order Not Found</h2>
                <p>We couldn’t find the order or you’re not authorized to view it.</p>
                <a href="index.php" class="animatedBtn">Return to Homepage</a>
            <?php endif; ?>
        </div>
    </section>
</body>
</html>
