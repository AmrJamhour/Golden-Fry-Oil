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

$sql_items = "SELECT oi.*, p.product_name, p.product_price 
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
    <title>Invoice #<?= $order_id ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .invoice-box {
            max-width: 800px;
            margin: 0 auto;
            padding: 30px;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
        }
        .header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        .company-info h1 {
            margin: 0;
            color: #333;
        }
        .invoice-info h2 {
            margin: 0 0 10px 0;
        }
        .details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .from, .to {
            width: 48%;
        }
        h3 {
            margin-top: 0;
            border-bottom: 1px solid #eee;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        table th {
            text-align: left;
            background: #f5f5f5;
            padding: 10px;
        }
        table td {
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        .total {
            text-align: right;
        }
        .total table {
            width: 300px;
            float: right;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #777;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <div class="invoice-box">
        <div class="header">
            <div class="company-info">
                <h1>Golden Fry Oil</h1>
                <p>123 Oil Street, Oil City</p>
                <p>Phone: (123) 456-7890</p>
                <p>Email: info@goldenfryoil.com</p>
            </div>
            <div class="invoice-info">
                <h2>INVOICE</h2>
                <p><strong>Invoice #:</strong> <?= $order_id ?></p>
                <p><strong>Date:</strong> <?= date("M d, Y") ?></p>
                <p><strong>Status:</strong> <?= ucfirst($order['order_status']) ?></p>
            </div>
        </div>

        <div class="details">
            <div class="from">
                <h3>From:</h3>
                <p><strong>Golden Fry Oil</strong></p>
                <p>123 Oil Street</p>
                <p>Oil City, OC 12345</p>
                <p>Phone: (123) 456-7890</p>
                <p>Email: info@goldenfryoil.com</p>
            </div>
            <div class="to">
                <h3>To:</h3>
                <p><strong><?= htmlspecialchars($order['user_name']) ?></strong></p>
                <p><?= htmlspecialchars($order['user_email']) ?></p>
                <p>Phone: <?= htmlspecialchars($order['user_phone'] ?? 'N/A') ?></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Price</th>
                    <th>Qty</th>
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

        <div class="total">
            <table>
                <tr>
                    <td>Subtotal:</td>
                    <td>$<?= number_format($subtotal, 2) ?></td>
                </tr>
                <tr>
                    <td>Shipping:</td>
                    <td>$5.00</td>
                </tr>
                <tr>
                    <td>Tax (10%):</td>
                    <td>$<?= number_format($subtotal * 0.1, 2) ?></td>
                </tr>
                <tr>
                    <td><strong>Total:</strong></td>
                    <td><strong>$<?= number_format($order['order_finaltotal'], 2) ?></strong></td>
                </tr>
            </table>
        </div>

        <div class="footer">
            <p>Thank you for your business!</p>
            <p>Golden Fry Oil &copy; <?= date('Y') ?></p>
        </div>
    </div>
    
    <script>
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>