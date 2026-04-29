<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit();
}

$user_id = $_SESSION['user_id'];


$stmt = $conn->prepare("SELECT id, message, created_at, is_read FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();


$conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND is_read = 0");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Notifications</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .notification { border: 1px solid #ddd; padding: 10px; margin-bottom: 10px; border-left: 5px solid #4caf50; background: #f9f9f9; }
        .timestamp { color: #888; font-size: 0.9em; }
    </style>
</head>
<body>
    <h2>Your Notifications</h2>
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="notification">
                <p><?= htmlspecialchars($row['message']) ?></p>
                <div class="timestamp"><?= $row['created_at'] ?></div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No notifications.</p>
    <?php endif; ?>
</body>
</html>
