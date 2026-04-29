<?php
header('Content-Type: application/json');

$host = '127.0.0.1';
$db   = 'golden_fry_oil';
$user = 'root'; 
$pass = '';     
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
   
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = $input['user_id'];
    $cart = $input['cart'];
    
    
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['product_price'] * $item['quantity'];
    }
    
    
    $pdo->beginTransaction();
    
    
    $stmt = $pdo->prepare('INSERT INTO `order` (user_id, order_finaltotal) VALUES (?, ?)');
    $stmt->execute([$userId, $total]);
    $orderId = $pdo->lastInsertId();
    
    
    $stmt = $pdo->prepare('INSERT INTO orderitems (order_id, product_id, orderitem_quantity, orderitem_price) VALUES (?, ?, ?, ?)');
    foreach ($cart as $item) {
        $stmt->execute([$orderId, $item['product_id'], $item['quantity'], $item['product_price']]);
    }
    
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'order_id' => $orderId]);
} catch (\PDOException $e) {
    // Rollback on error
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>