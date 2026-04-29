<?php
require_once 'config.php';


if (!isLoggedIn()) {
    echo "error_not_logged_in";
    exit();
}

$cartJson = $_POST['cart'] ?? '';
$totalAmount = floatval($_POST['total'] ?? 0);

if (empty($cartJson) || $totalAmount <= 0) {
    echo "error_invalid_data";
    exit();
}


$cart = json_decode($cartJson, true);
if (!is_array($cart) || empty($cart)) {
    echo "error_invalid_cart";
    exit();
}


$conn->begin_transaction();

try {

    $userId = $_SESSION['user_id'];
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'pending')");
    $stmt->bind_param("id", $userId, $totalAmount);
    $stmt->execute();
    
    $orderId = $conn->insert_id;
    

    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    
    foreach ($cart as $item) {
        $productId = $item['id'];
        $quantity = $item['quantity'];
        $price = $item['price'];
        
        $stmt->bind_param("iiid", $orderId, $productId, $quantity, $price);
        $stmt->execute();
        
        // Optionally update product stock here
        // $conn->query("UPDATE products SET stock = stock - $quantity WHERE id = $productId");
    }
    

    $conn->commit();
    
    echo $orderId;
} catch (Exception $e) {

    $conn->rollback();
    echo "error_database";
}
?>