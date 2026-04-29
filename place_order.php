<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); 
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $total = filter_var($_POST['total'], FILTER_VALIDATE_FLOAT);
    if ($total === false || $total <= 0) {
        $message = "Please enter a valid total amount.";
    } else {
        $stmt = $conn->prepare("INSERT INTO orders (user_id, order_date, total) VALUES (?, NOW(), ?)");
        $stmt->bind_param("id", $_SESSION['user_id'], $total);

        if ($stmt->execute()) {
            $order_id = $stmt->insert_id;
            header("Location: thankyou.php?order_id=" . $order_id);
            exit();
        } else {
            $message = "Failed to place order. Please try again.";
        }
    }
}
?>