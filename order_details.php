<?php
require_once 'config.php';

if (!isset($_GET['order_id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = $_GET['order_id'];

$sql = "SELECT o.*, u.* FROM `order` o 
        JOIN `user` u ON o.user_id = u.user_id 
        WHERE o.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

$sql_items = "SELECT oi.*, p.product_name, p.product_img, p.product_price 
              FROM orderitems oi
              JOIN product p ON oi.product_id = p.product_id
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$items = $stmt_items->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Details #<?= $order_id ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            padding: 20px;
        }
        .order-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            max-width: 1000px;
            margin: 0 auto;
        }
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .order-info, .customer-info {
            margin-bottom: 30px;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
        }
        .info-label {
            font-weight: bold;
            width: 150px;
            color: #555;
        }
        .info-value {
            flex: 1;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th, .items-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .items-table th {
            background-color: #f9f9f9;
        }
        .summary {
            text-align: right;
            margin-top: 20px;
        }
        .summary-row {
            display: inline-flex;
            justify-content: space-between;
            width: 300px;
            margin-bottom: 10px;
        }
        .total-row {
            font-weight: bold;
            font-size: 1.1em;
            border-top: 1px solid #eee;
            padding-top: 10px;
            margin-top: 10px;
        }
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
        }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-processing { background-color: #fff5e6; color: #ff9800; }
        .status-shipped { background-color: #e6f0ff; color: #2196f3; }
        .status-delivered { background-color: #e6ffe6; color: #4caf50; }
        .status-cancelled { background-color: #f8d7da; color: #dc3545; }
        .action-btn {
            padding: 8px 15px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .action-btn.print {
            background: #2196F3;
        }
    </style>
</head>
<body>
    <div class="order-container">
        <div class="order-header">
            <h1>Order #<?= $order_id ?></h1>
            <span class="status-badge status-<?= strtolower($order['order_status']) ?>">
                <?= ucfirst($order['order_status']) ?>
            </span>
        </div>

        <div class="order-info">
            <h2>Order Information</h2>
            <div class="info-row">
                <div class="info-label">Order Date:</div>
                <div class="info-value"><?= date("M d, Y H:i", strtotime($order['order_add'])) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value"><?= ucfirst($order['order_status']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Payment Method:</div>
                <div class="info-value">Credit Card</div>
            </div>
        </div>

        <div class="customer-info">
            <h2>Customer Information</h2>
            <div class="info-row">
                <div class="info-label">Name:</div>
                <div class="info-value"><?= htmlspecialchars($order['user_name']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Email:</div>
                <div class="info-value"><?= htmlspecialchars($order['user_email']) ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Phone:</div>
                <div class="info-value"><?= htmlspecialchars($order['user_phone'] ?? 'N/A') ?></div>
            </div>
        </div>

        <h2>Order Items</h2>
        <table class="items-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $subtotal = 0;
                while ($item = $items->fetch_assoc()): 
                    $item_total = $item['orderitem_price'] * $item['orderitem_quantity'];
                    $subtotal += $item_total;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td>$<?= number_format($item['orderitem_price'], 2) ?></td>
                        <td><?= $item['orderitem_quantity'] ?></td>
                        <td>$<?= number_format($item_total, 2) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="summary">
            <div class="summary-row">
                <span>Subtotal:</span>
                <span>$<?= number_format($subtotal, 2) ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping:</span>
                <span>$5.00</span>
            </div>
            <div class="summary-row">
                <span>Tax:</span>
                <span>$<?= number_format($subtotal * 0.1, 2) ?></span>
            </div>
            <div class="summary-row total-row">
                <span>Total:</span>
                <span>$<?= number_format($order['order_finaltotal'], 2) ?></span>
            </div>
        </div>

        <div style="margin-top: 30px; text-align: right;">
            <a href="generate_invoice.php?order_id=<?= $order_id ?>" class="action-btn">
                <i class="fas fa-file-invoice"></i> Generate Invoice
            </a>
            <button class="action-btn print" onclick="window.print()">
                <i class="fas fa-print"></i> Print
            </button>
            <a href="orders.php" class="action-btn" style="background: #6c757d;">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
        </div>
    </div>
</body>
</html>