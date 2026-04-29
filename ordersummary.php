<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

$host = 'localhost';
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
    

    $stmt = $pdo->prepare("
        SELECT o.order_id, o.order_finaltotal, o.order_add, o.order_status
        FROM `order` o
        WHERE o.user_id = ?
        ORDER BY o.order_id DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        die("No order found for this user.");
    }
    

    $stmt = $pdo->prepare("
        SELECT p.product_name, oi.orderitem_quantity, oi.orderitem_price
        FROM orderitems oi
        JOIN product p ON oi.product_id = p.product_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order['order_id']]);
    $items = $stmt->fetchAll();
    
} catch (\PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Order Summary</title>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@600;800&display=swap" rel="stylesheet">
  <style>
    body {
      margin: 0;
      padding: 0;
      background: linear-gradient(135deg, #fdfbfb, #ebedee);
      font-family: 'Nunito', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      height: 100vh;
      overflow: hidden;
    }

    .summary-container {
      text-align: center;
      padding: 40px;
      background: #ffffff;
      border-radius: 20px;
      box-shadow: 0 15px 40px rgba(0, 0, 0, 0.1);
      animation: fadeInUp 1.2s ease;
      max-width: 500px;
      width: 100%;
    }

    h1 {
      font-size: 2.5rem;
      color: #333;
      margin-bottom: 20px;
      animation: popIn 0.8s ease forwards;
    }

    .item-info {
      font-size: 1.2rem;
      color: #444;
      margin-bottom: 10px;
    }

    .total {
      font-size: 1.4rem;
      font-weight: bold;
      color: #2f80ed;
      margin-bottom: 25px;
    }

    .purchase-button {
      padding: 15px 30px;
      font-size: 1.1rem;
      color: white;
      background: linear-gradient(135deg, #56ccf2, #2f80ed);
      border: none;
      border-radius: 30px;
      cursor: pointer;
      transition: all 0.3s ease;
      box-shadow: 0 5px 20px rgba(47, 128, 237, 0.4);
      animation: bounce 1.5s infinite alternate;
    }

    .purchase-button:hover {
      transform: scale(1.05);
      box-shadow: 0 8px 25px rgba(47, 128, 237, 0.6);
    }

    .order-details {
      margin: 20px 0;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 10px;
      text-align: left;
    }

    .order-item {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }

    @keyframes fadeInUp {
      0% {
        opacity: 0;
        transform: translateY(40px);
      }
      100% {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes popIn {
      0% {
        transform: scale(0.8);
        opacity: 0;
      }
      100% {
        transform: scale(1);
        opacity: 1;
      }
    }

    @keyframes bounce {
      0% {
        transform: translateY(0);
      }
      100% {
        transform: translateY(-10px);
      }
    }
  </style>
</head>
<body>
  <div class="summary-container">
    <h1>🧾 Your Order Summary</h1>
    
    <div class="order-details">
      <div><strong>Order ID:</strong> #<?= $order['order_id'] ?></div>
      <div><strong>Date:</strong> <?= date('F j, Y, g:i a', strtotime($order['order_add'])) ?></div>
      <div><strong>Status:</strong> <?= ucfirst($order['order_status']) ?></div>
    </div>
    
    <h3>Order Items:</h3>
    <div class="order-details">
      <?php foreach ($items as $item): ?>
        <div class="order-item">
          <span><?= htmlspecialchars($item['product_name']) ?> x <?= $item['orderitem_quantity'] ?></span>
          <span>$<?= number_format($item['orderitem_price'] * $item['orderitem_quantity'], 2) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    
    <div class="total">💰 Total: <strong>$<?= number_format($order['order_finaltotal'], 2) ?></strong></div>
    
    <p>Do you want to purchase it with card?</p>
    <button id="purchaseBtn" class="purchase-button">Purchase with Card 💳</button>
  </div>

  <script>
    document.getElementById("purchaseBtn").addEventListener("click", () => {
      window.location.href = "card.php?order_id=<?= $order['order_id'] ?>";
    });
  </script>
</body>
</html>