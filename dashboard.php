<?php
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.html");
    exit();
}
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

if (!isLoggedIn() || !isAdmin()) {
    header("Location: index.php");
    exit();
}

$stats = [
    'products' => $conn->query("SELECT COUNT(*) as count FROM product")->fetch_assoc()['count'],
    'users' => $conn->query("SELECT COUNT(*) as count FROM user")->fetch_assoc()['count'],
    'orders' => $conn->query("SELECT COUNT(*) as count FROM `order`")->fetch_assoc()['count'],
    'messages' => $conn->query("SELECT COUNT(*) as count FROM contacts")->fetch_assoc()['count'],
    'revenue' => $conn->query("SELECT SUM(order_finaltotal) as total FROM `order`")->fetch_assoc()['total'] ?? 0
];

$recentOrders = $conn->query("SELECT o.order_id, o.order_finaltotal, o.order_status, o.order_add, u.user_name FROM `order` o JOIN `user` u ON o.user_id = u.user_id ORDER BY o.order_add DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);


$recentUsers = $conn->query("SELECT user_id, user_name, user_add FROM `user` ORDER BY user_add DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

$notifications = $conn->query("SELECT message, created_at FROM notifications ORDER BY created_at DESC LIMIT 3")->fetch_all(MYSQLI_ASSOC);

$product_count = $stats['products'];
$user_count = $stats['users'];
$order_count = $stats['orders'];
$message_count = $stats['messages'];
$revenue = $stats['revenue'];


$loggedInUsername = isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin';

$productDistributionQuery = $conn->query("
    SELECT product_name, COUNT(*) AS count
    FROM product
    GROUP BY product_name
");

$productLabels = [];
$productCounts = [];

while ($row = $productDistributionQuery->fetch_assoc()) {
    $productLabels[] = $row['product_name'];
    $productCounts[] = (int)$row['count'];
}
$salesData = $conn->query("
    SELECT DATE(order_add) AS order_date, SUM(order_finaltotal) AS total_sales
    FROM `order`
    WHERE MONTH(order_add) = MONTH(CURDATE()) AND YEAR(order_add) = YEAR(CURDATE())
    GROUP BY DATE(order_add)
    ORDER BY order_date ASC
");

$salesDates = [];
$salesTotals = [];

while ($row = $salesData->fetch_assoc()) {
    $salesDates[] = $row['order_date'];
    $salesTotals[] = (float)$row['total_sales'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Golden Fry Oil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.css">
    <style>
          :root {    
            --primary-color: #f4a300;
            --primary-light: #ffb300;
            --primary-dark: #cc8a00;
            --accent-color: #5d822f;
            --accent-light: #6b9537;
            --accent-dark: #4c6b26;
            --text-primary: #333;
            --text-secondary: #666;
            --text-muted: #888;
            --bg-light: #f8f9fa;
            --bg-white: #ffffff;
            --border-radius: 12px;
            --transition-speed: 0.3s;
            --box-shadow: 0 10px 20px rgba(0, 0, 0, 0.05);
            --box-shadow-hover: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        /* Import Fonts */
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        /* Global Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-primary);
            overflow-x: hidden;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
            position: relative;
            transition: all var(--transition-speed) ease;
        }

        .admin-container.sidebar-collapsed .admin-sidebar {
            width: 80px;
        }

        .admin-container.sidebar-collapsed .admin-main {
            margin-left: 80px;
            width: calc(100% - 80px);
        }

        .admin-container.sidebar-collapsed .logo-text,
        .admin-container.sidebar-collapsed .admin-nav span,
        .admin-container.sidebar-collapsed .sidebar-footer {
            opacity: 0;
            visibility: hidden;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(135deg, #cc8a00, var(--primary-color));
            color: var(--bg-white);
            padding: 25px 20px;
            position: fixed;
            height: 100%;
            left: 0;
            top: 0;
            overflow-y: auto;
            transition: width var(--transition-speed) ease;
            z-index: 100;
            box-shadow: 5px 0 15px rgba(0, 0, 0, 0.1);
        }

        .logo {
            display: flex;
            align-items: center;
            margin-bottom: 40px;
            overflow: hidden;
        }

        .logo-icon {
            font-size: 2rem;
            margin-right: 15px;
            background: rgba(255, 255, 255, 0.2);
            width: 50px;
            height: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            flex-shrink: 0;
        }

        .logo-text {
            transition: opacity var(--transition-speed) ease;
        }

        .logo-text h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .logo-text span {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .admin-nav {
            margin-top: 20px;
        }

        .admin-nav ul {
            list-style: none;
        }

        .admin-nav li {
            margin-bottom: 10px;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: all var(--transition-speed) ease;
        }

        .admin-nav li.active {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .admin-nav li a {
            display: flex;
            align-items: center;
            padding: 14px 18px;
            color: var(--bg-white);
            text-decoration: none;
            transition: all var(--transition-speed);
            border-radius: var(--border-radius);
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .admin-nav li a:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 0;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.1);
            transition: width var(--transition-speed) ease;
            z-index: -1;
        }

        .admin-nav li a:hover:before {
            width: 100%;
        }

        .admin-nav li i {
            margin-right: 15px;
            width: 22px;
            text-align: center;
            font-size: 1.2rem;
            transition: transform var(--transition-speed) ease;
        }

        .admin-nav li:hover i {
            transform: translateX(5px);
        }

        .admin-nav li span {
            transition: opacity var(--transition-speed) ease;
            white-space: nowrap;
        }

        .sidebar-footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.8rem;
            opacity: 0.7;
            transition: opacity var(--transition-speed) ease;
        }

        /* Main Content Styles */
        .admin-main {
            flex: 1;
            padding: 25px;
            margin-left: 280px;
            width: calc(100% - 280px);
            transition: margin var(--transition-speed) ease, width var(--transition-speed) ease;
        }

        /* Admin Header */
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            background-color: var(--bg-white);
            padding: 20px 25px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            position: relative;
            overflow: hidden;
        }

        .admin-header:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(to bottom, var(--primary-color), var(--primary-light));
            transform: scaleY(0);
            transform-origin: top;
            animation: headerBarAnim 1s ease forwards;
        }

        @keyframes headerBarAnim {
            to {
                transform: scaleY(1);
            }
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-size: 1.25rem;
            margin-right: 15px;
            padding: 5px;
            border-radius: 5px;
            transition: all var(--transition-speed);
        }

        .sidebar-toggle:hover {
            background-color: var(--bg-light);
            color: var(--primary-color);
        }

        .admin-header h1 {
            color: var(--accent-color);
            font-size: 1.8rem;
            margin: 0;
            font-weight: 600;
        }

        .admin-user {
            display: flex;
            align-items: center;
        }

        .notification-icon {
            position: relative;
            margin-right: 20px;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .notification-icon i {
            font-size: 1.25rem;
            color: var(--text-secondary);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--primary-color);
            color: var(--bg-white);
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        .user-avatar {
            margin-right: 10px;
            font-size: 2rem;
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            color: var(--text-primary);
        }

        .user-role {
            font-size: 0.85rem;
            color: var(--text-muted);
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"],
        .form-group input[type="number"],
        .form-group input[type="date"],
        .form-group input[type="time"],
        .form-group input[type="url"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all var(--transition-speed);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(244, 163, 0, 0.2);
        }

        .form-group select {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 15px center;
            background-size: 15px;
            padding-right: 40px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        table th, table td {
            padding: 15px 10px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        table th {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        table tr {
            transition: background-color var(--transition-speed);
        }

        table tr:hover {
            background-color: #f9f9f9;
        }

        .order-id, .user-id {
            font-weight: 600;
            color: var(--text-primary);
        }

        .order-user, .user-name {
            color: var(--accent-color);
            font-weight: 500;
        }

        .order-amount {
            font-weight: 600;
            color: var(--primary-color);
        }

        .order-date, .user-date {
            color: var(--text-muted);
            font-size: 0.9rem;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-pending {
            background-color: #fff8e1;
            color: #f57c00;
        }

        .status-processing {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .status-shipped {
            background-color: #e8f5e9;
            color: #388e3c;
        }

        .status-delivered {
            background-color: #e8f5e9;
            color: #388e3c;
        }

        .status-cancelled {
            background-color: #ffebee;
            color: #d32f2f;
        }

        .role-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .role-admin {
            background-color: #fff8e1;
            color: #f57c00;
        }

        .role-customer {
            background-color: #e8f5e9;
            color: #388e3c;
        }

        .role-sales_rep {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all var(--transition-speed);
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: #f0f0f0;
            color: var(--text-secondary);
        }

        .btn-secondary:hover {
            background-color: #e0e0e0;
        }

        .btn-danger {
            background-color: #f44336;
            color: white;
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .action-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: none;
            background-color: #f5f5f5;
            color: var(--text-secondary);
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 5px;
            transition: all var(--transition-speed);
        }

        .view-btn:hover {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .edit-btn:hover {
            background-color: #e8f5e9;
            color: #388e3c;
        }

        .invoice-btn:hover {
            background-color: #fff8e1;
            color: #f57c00;
        }

        /* Search box */
        .search-box {
            position: relative;
        }

        .search-box input {
            padding-left: 40px;
            width: 300px;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 30px;
        }

        .pagination-numbers {
            display: flex;
            gap: 5px;
        }

        .pagination-number {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            border: none;
            background-color: #f0f0f0;
            color: var(--text-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .pagination-number:hover {
            background-color: #e0e0e0;
        }

        .pagination-number.active {
            background-color: var(--primary-color);
            color: white;
        }

        .pagination-ellipsis {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            color: var(--text-secondary);
        }

        .pagination-prev, .pagination-next {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* Toast Notification */
        #admin-toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background-color: var(--primary-color);
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            z-index: 9999;
            display: flex;
            align-items: center;
            transform: translateY(100px);
            opacity: 0;
            transition: all 0.3s ease;
        }

        #admin-toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        #admin-toast.error {
            background-color: #f44336;
        }

        #admin-toast i {
            margin-right: 10px;
            font-size: 1.2rem;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: var(--bg-white);
            margin: 80px auto;
            padding: 30px;
            width: 90%;
            max-width: 800px;
            border-radius: var(--border-radius);
            position: relative;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            animation: modalDrop 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            overflow: hidden;
        }

        @keyframes modalDrop {
            from {
                transform: translateY(-50px) scale(0.9);
                opacity: 0;
            }
            to {
                transform: translateY(0) scale(1);
                opacity: 1;
            }
        }

        .modal-content:after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 6px;
            background: linear-gradient(to right, var(--primary-color), var(--primary-light));
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .modal-header h2 {
            color: var(--accent-color);
            font-size: 1.5rem;
            margin: 0;
        }

        .close {
            background: none;
            border: none;
            color: var(--text-muted);
            font-size: 1.5rem;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .close:hover {
            color: var(--primary-color);
            transform: rotate(90deg);
        }

        .modal-body {
            margin-bottom: 25px;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            padding-top: 15px;
            border-top: 1px solid #eee;
        }

        /* Overview Section */
        .admin-overview {
            margin-bottom: 30px;
        }

        .overview-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .overview-heading h2 {
            color: var(--text-primary);
            font-size: 1.5rem;
            font-weight: 600;
        }

        .date-picker {
            background-color: var(--bg-white);
            border-radius: 30px;
            display: flex;
            align-items: center;
            padding: 8px 15px;
            cursor: pointer;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            transition: all var(--transition-speed);
        }

        .date-picker:hover {
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .date-picker i {
            margin-right: 10px;
            color: var(--primary-color);
        }

        .date-picker span {
            font-weight: 500;
            color: var(--text-secondary);
        }

        /* Stats Cards */
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }

        .stat-card {
            background-color: var(--bg-white);
            border-radius: var(--border-radius);
            padding: 25px;
            display: flex;
            align-items: center;
            box-shadow: var(--box-shadow);
            transition: transform var(--transition-speed) ease, box-shadow var(--transition-speed) ease;
            position: relative;
            overflow: hidden;
            animation: fadeIn 0.6s ease forwards;
        }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--box-shadow-hover);
        }

        .stat-card:after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 30%;
            height: 8px;
            background: linear-gradient(to right, transparent, var(--primary-light));
            border-radius: 0 var(--border-radius) 0 0;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--border-radius);
            margin-right: 20px;
            font-size: 1.8rem;
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
            color: var(--bg-white);
        }

        .stat-icon:before {
            content: '';
            position: absolute;
            width: 100%;
            height: 100%;
            background-color: rgba(255, 255, 255, 0.2);
            top: -100%;
            left: 0;
            animation: iconShine 3s infinite;
        }

        @keyframes iconShine {
            0% {
                top: -100%;
            }
            20%, 25% {
                top: 100%;
            }
            100% {
                top: 100%;
            }
        }

        .product-icon {
            background: linear-gradient(135deg, #ff7043, #ff9800);
        }

        .user-icon {
            background: linear-gradient(135deg, #26c6da, #00bcd4);
        }

        .order-icon {
            background: linear-gradient(135deg, #66bb6a, #43a047);
        }

        .revenue-icon {
            background: linear-gradient(135deg, #ec407a, #f06292);
        }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            display: flex;
            align-items: baseline;
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 5px;
            line-height: 1;
        }

        .stat-content h3 {
            font-size: 1rem;
            color: var(--text-secondary);
            margin-bottom: 10px;
            font-weight: 500;
        }

        .stat-change {
            display: flex;
            align-items: center;
            font-size: 0.85rem;
            color: #43a047;
        }

        .stat-change i {
            margin-right: 5px;
            font-size: 0.8rem;
        }

        .stat-change .period {
            margin-left: 5px;
            color: var(--text-muted);
        }

        /* Charts */
        .charts-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 35px;
            animation: fadeIn 0.8s ease forwards;
        }

        .chart-card {
            background-color: var(--bg-white);
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .chart-header h3 {
            color: var(--text-primary);
            font-size: 1.2rem;
            font-weight: 600;
        }

        .chart-actions {
            display: flex;
            align-items: center;
        }

        .chart-period {
            background: none;
            border: 1px solid #e0e0e0;
            border-radius: 20px;
            padding: 5px 12px;
            margin-left: 8px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .chart-period.active, .chart-period:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: var(--bg-white);
        }

        .chart-actions i {
            cursor: pointer;
            color: var(--text-muted);
            transition: color var(--transition-speed);
        }

        .chart-actions i:hover {
            color: var(--primary-color);
        }

        /* Content Cards */
        .admin-content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 25px;
            animation: fadeIn 1s ease forwards;
        }

        .admin-content-card {
            background-color: var(--bg-white);
            border-radius: var(--border-radius);
            padding: 0;
            margin-bottom: 25px;
            box-shadow: var(--box-shadow);
            overflow: hidden;
            position: relative;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
        }

        .card-header h2 {
            color: var(--accent-color);
            font-size: 1.2rem;
            margin: 0;
            font-weight: 600;
        }

        .refresh-btn {
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1rem;
            transition: all var(--transition-speed);
        }

        .refresh-btn:hover {
            color: var(--primary-color);
            transform: rotate(180deg);
        }

        .refresh-btn.spinning {
            animation: spin 1s linear;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .table-responsive {
            overflow-x: auto;
            padding: 0 25px;
        }

        .user-email {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .order-actions, .user-actions {
            white-space: nowrap;
        }

        .view-all {
            display: block;
            text-align: center;
            margin: 0;
            padding: 15px;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: 500;
            background-color: #f9f9f9;
            transition: all var(--transition-speed);
        }

        .view-all:hover {
            background-color: #f0f0f0;
        }

        .view-all i {
            margin-left: 5px;
            transition: transform var(--transition-speed);
        }

        .view-all:hover i {
            transform: translateX(5px);
        }

        /* Notification List */
        .notification-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            padding: 15px;
            border-radius: 10px;
            background-color: #f9f9f9;
            transition: all var(--transition-speed);
        }

        .notification-item:hover {
            background-color: #f0f0f0;
        }

        .notification-icon-small {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: var(--primary-light);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            margin-bottom: 5px;
        }

        .notification-text {
            color: var(--text-secondary);
            margin-bottom: 5px;
            font-size: 0.9rem;
        }

        .notification-time {
            color: var(--text-muted);
            font-size: 0.8rem;
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @keyframes slideInLeft {
            from {
                transform: translateX(-30px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(30px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideInUp {
            from {
                transform: translateY(30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.5s ease forwards;
        }

        .animate-slideInLeft {
            animation: slideInLeft 0.5s ease forwards;
        }

        .animate-slideInRight {
            animation: slideInRight 0.5s ease forwards;
        }

        .animate-slideInUp {
            animation: slideInUp 0.5s ease forwards;
        }

        /* Responsive Styles */
        @media screen and (max-width: 1200px) {
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            
            .form-row .form-group {
                margin-bottom: 20px;
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
        }

        @media screen and (max-width: 992px) {
            .search-box input {
                width: 200px;
            }
            
            .admin-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media screen and (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-container.sidebar-collapsed .admin-main {
                margin-left: 0;
                width: 100%;
            }
            
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 15px;
            }
            
            .admin-container.sidebar-collapsed .admin-sidebar {
                width: 100%;
            }
            
            .admin-main {
                margin-left: 0;
                width: 100%;
                padding: 15px;
            }
            
            .logo {
                margin-bottom: 20px;
            }
            
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .admin-user {
                width: 100%;
                justify-content: flex-start;
            }
            
            .product-filter-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .search-box input {
                width: 100%;
            }
            
            .pagination {
                flex-direction: column;
                gap: 15px;
            }
            
            .admin-stats {
                grid-template-columns: 1fr;
            }
            
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            .admin-content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media screen and (max-width: 576px) {
            .pagination-numbers {
                display: none;
            }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .admin-sidebar {
            width: 280px;
            background: linear-gradient(180deg, #2c3e50 0%, #34495e 100%);
            color: white;
            transition: all 0.3s ease;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .logo {
            padding: 2rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-icon {
            font-size: 2rem;
            color: #FFA500;
        }

        .logo-text h2 {
            font-size: 1.2rem;
            margin-bottom: 0.25rem;
        }

        .logo-text span {
            font-size: 0.8rem;
            opacity: 0.7;
        }

        .admin-nav ul {
            list-style: none;
            padding: 1rem 0;
        }

        .admin-nav li {
            margin: 0.5rem 0;
        }

        .admin-nav a {
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 1.5rem;
            transition: all 0.3s ease;
        }

        .admin-nav a:hover,
        .admin-nav .active a {
            background: rgba(255,165,0,0.2);
            color: #FFA500;
            border-right: 3px solid #FFA500;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 1rem;
            left: 1.5rem;
            opacity: 0.5;
            font-size: 0.8rem;
        }

        /* Main Content */
        .admin-main {
            flex: 1;
            background: #f8f9fa;
        }

        .admin-header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: #666;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .notification-icon {
            position: relative;
            font-size: 1.2rem;
            color: #666;
        }

        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .user-avatar {
            font-size: 2rem;
            color: #FFA500;
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-role {
            font-size: 0.8rem;
            color: #666;
        }

        /* Overview Section */
        .admin-overview {
            padding: 2rem;
        }

        .overview-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .overview-heading h2 {
            font-size: 1.8rem;
            color: #2c3e50;
        }

        .date-picker {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #666;
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        /* Stats Cards */
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .product-icon { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .user-icon { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .order-icon { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .revenue-icon { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            display: flex;
            align-items: baseline;
            gap: 0.25rem;
            margin-bottom: 0.5rem;
        }

        .counter {
            font-size: 2rem;
            font-weight: 700;
            color: #2c3e50;
        }

        .stat-content h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .stat-change {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
        }

        .stat-change i {
            color: #27ae60;
        }

        .stat-change span:first-of-type {
            color: #27ae60;
            font-weight: 600;
        }

        .period {
            color: #666;
        }

        /* Charts */
        .charts-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .chart-header h3 {
            color: #2c3e50;
            font-size: 1.1rem;
        }

        .chart-actions {
            display: flex;
            gap: 0.5rem;
        }

        .chart-period {
            background: none;
            border: 1px solid #ddd;
            padding: 0.25rem 0.75rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .chart-period.active,
        .chart-period:hover {
            background: #FFA500;
            color: white;
            border-color: #FFA500;
        }

        /* Content Grid */
        .admin-content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            padding: 0 2rem 2rem;
        }

        .admin-content-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
        }

        .card-header h2 {
            color: #2c3e50;
            font-size: 1.2rem;
        }

        .refresh-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .refresh-btn:hover {
            background: #f8f9fa;
            color: #FFA500;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
            font-size: 0.9rem;
        }

        td {
            font-size: 0.9rem;
            color: #666;
        }

        .status-badge,
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }

        .role-admin { background: #e7f3ff; color: #0056b3; }
        .role-user { background: #f0f0f0; color: #666; }

        .action-btn {
            background: none;
            border: none;
            padding: 0.5rem;
            margin: 0 0.25rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .view-btn:hover { background: #e3f2fd; color: #1976d2; }
        .edit-btn:hover { background: #fff3e0; color: #f57c00; }

        .view-all {
            display: block;
            padding: 1rem 1.5rem;
            color: #FFA500;
            text-decoration: none;
            font-weight: 500;
            border-top: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .view-all:hover {
            background: #fff8f0;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .admin-container {
                flex-direction: column;
            }
            
            .admin-sidebar {
                width: 100%;
                height: auto;
            }
            
            .admin-stats {
                grid-template-columns: 1fr;
            }
            
            .charts-container,
            .admin-content-grid {
                grid-template-columns: 1fr;
            }
        }

        .sidebar-collapsed .admin-sidebar {
            width: 70px;
        }

        .sidebar-collapsed .logo-text,
        .sidebar-collapsed .admin-nav span,
        .sidebar-collapsed .sidebar-footer {
            display: none;
        }
        .notification-icon {
    position: relative;
}
.notification-dropdown {
    display: none;
    position: absolute;
    top: 30px;
    right: 0;
    background: #fff;
    border: 1px solid #ddd;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
    border-radius: 6px;
    z-index: 999;
    min-width: 220px;
    padding: 10px;
}
.notification-icon:hover .notification-dropdown {
    display: block;
}
.notification-dropdown ul {
    list-style: none;
    margin: 0;
    padding: 0;
}
.notification-dropdown li {
    font-size: 0.9rem;
    padding: 5px 0;
    border-bottom: 1px solid #eee;
}
.notification-dropdown li:last-child {
    border-bottom: none;
}
    </style>
</head>
<body>

    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="logo animate__animated animate__fadeIn">
                <div class="logo-icon">
                    <i class="fas fa-oil-can"></i>
                </div>
                <div class="logo-text">
                    <h2>Golden Fry Oil</h2>
                    <span>Admin Panel</span>
                </div>
            </div>
            
            <nav class="admin-nav">
                <ul>
                    <li class="active animate__animated animate__fadeInLeft" style="animation-delay: 0.1s">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> 
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.2s">
                        <a href="product.php">
                            <i class="fas fa-box"></i> 
                            <span>Products</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.3s">
                        <a href="orders.php">
                            <i class="fas fa-shopping-cart"></i> 
                            <span>Orders</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.4s">
                        <a href="users.html">
                            <i class="fas fa-users"></i> 
                            <span>Users</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.2s">
                        <a href="setting.html">
                            <i class="fas fa-box"></i> 
                            <span>Settings</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.5s">
                        <a href="page.html" target="_blank">
                            <i class="fas fa-external-link-alt"></i> 
                            <span>View Site</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.6s">
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> 
                            <span>Logout</span>
                        </a>
                    </li>
                    
                </ul>
            </nav>
            
            <div class="sidebar-footer animate__animated animate__fadeInUp" style="animation-delay: 0.7s">
                <p>© 2025 Golden Fry Oil</p>
            </div>
        </aside>
        
        <!-- Main content -->
         
        <main class="admin-main">
          <header class="admin-header animate__animated animate__fadeInDown">
    <div class="header-left">
        <button id="sidebar-toggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1>Dashboard</h1>
    </div>
    <div class="admin-user">
        <div class="notification-icon">
            <i class="fas fa-bell"></i>
            <span class="notification-badge"><?php echo count($notifications); ?></span>
            <div class="notification-dropdown">
                <ul>
                    <?php foreach ($notifications as $note): ?>
                        <li>
                            <strong><?php echo date('M d, H:i', strtotime($note['created_at'])); ?>:</strong>
                            <?php echo htmlspecialchars($note['message']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <div class="user-profile">
            <div class="user-avatar">
                <i class="fas fa-user-circle"></i>
            </div>
            <div class="user-info">
                <span class="user-name"><?php echo htmlspecialchars($loggedInUsername); ?></span>
                <span class="user-role">Administrator</span>
            </div>
        </div>
    </div>
</header>

            
            <div class="admin-overview">
                <div class="overview-heading animate__animated animate__fadeIn">
                    <h2>Overview</h2>
                    <div class="date-picker">
                        <i class="fas fa-calendar-alt"></i>
                        <span>
                            <?php
                            date_default_timezone_set('Asia/Amman'); // ← حسب بلدك
                            ?>
                            <span><?php echo date('d/m/Y'); ?></span>
                    </div>
                </div>
                
                <div class="admin-stats">
                    <div class="stat-card animate__animated animate__zoomIn" style="animation-delay: 0.1s">
                        <div class="stat-icon product-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">
                                <div class="counter" data-target="<?php echo $product_count; ?>"><?php echo $product_count; ?></div>
                            </div>
                            <h3>Products</h3>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span>12.5%</span>
                                <span class="period">this month</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card animate__animated animate__zoomIn" style="animation-delay: 0.2s">
                        <div class="stat-icon user-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">
                                <div class="counter" data-target="<?php echo $user_count; ?>"><?php echo $user_count; ?></div>
                            </div>
                            <h3>Users</h3>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span>8.3%</span>
                                <span class="period">this month</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card animate__animated animate__zoomIn" style="animation-delay: 0.3s">
                        <div class="stat-icon order-icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">
                                <div class="counter" data-target="<?php echo $order_count; ?>"><?php echo $order_count; ?></div>
                            </div>
                            <h3>Orders</h3>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span>17.8%</span>
                                <span class="period">this month</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card animate__animated animate__zoomIn" style="animation-delay: 0.4s">
                        <div class="stat-icon revenue-icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">
                                <span>$</span>
                                <div class="counter" data-target="<?php echo $revenue; ?>"><?php echo number_format($revenue, 2); ?></div>
                            </div>
                            <h3>Revenue</h3>
                            <div class="stat-change">
                                <i class="fas fa-arrow-up"></i>
                                <span>22.4%</span>
                                <span class="period">this month</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="charts-container animate__animated animate__fadeIn" style="animation-delay: 0.5s">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Sales Overview</h3>
                            <div class="chart-actions">
                                <button class="chart-period active">Day</button>
                                <button class="chart-period">Week</button>
                                <button class="chart-period">Month</button>
                            </div>
                        </div>
                        <div id="salesChart"></div>
                    </div>
                    
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>Product Distribution</h3>
                            <div class="chart-actions">
                                <i class="fas fa-ellipsis-v"></i>
                            </div>
                        </div>
                        <div id="productChart"></div>
                    </div>
                </div>
            </div>
            
            <div class="admin-content-grid">
                <div class="admin-content-card animate__animated animate__fadeInUp" style="animation-delay: 0.6s">
                    <div class="card-header">
                        <h2>Recent Orders</h2>
                        <button class="refresh-btn"><i class="fas fa-sync-alt"></i></button>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
<tbody>
<?php if (!empty($recentOrders)): ?>
    <?php foreach ($recentOrders as $order): ?>
    <tr>
        <td class="order-id">#<?php echo htmlspecialchars($order['order_id']); ?></td>
        <td class="order-user"><?php echo htmlspecialchars($order['user_name']); ?></td>
        <td class="order-amount">$<?php echo number_format($order['order_finaltotal'], 2); ?></td>
        <td><span class="status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>"><?php echo ucfirst(htmlspecialchars($order['order_status'])); ?></span></td>
        <td class="order-date"><?php echo date('M d, Y', strtotime($order['order_add'])); ?></td>
        <td class="order-actions">
            <button class="action-btn view-btn" title="View Details"><i class="fas fa-eye"></i></button>
            <button class="action-btn edit-btn" title="Edit Order"><i class="fas fa-edit"></i></button>
        </td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="6" style="text-align: center; color: #999;">No recent orders found</td>
    </tr>
<?php endif; ?>
</tbody>

                        </table>
                    </div>
                    <a href="orders.php" class="view-all">View All Orders <i class="fas fa-arrow-right"></i></a>
                </div>
                
                <div class="admin-content-card animate__animated animate__fadeInUp" style="animation-delay: 0.7s">
                    <div class="card-header">
                        <h2>Recent Users</h2>
                        <button class="refresh-btn"><i class="fas fa-sync-alt"></i></button>
                    </div>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
<tbody>
<?php if (!empty($recentOrders)): ?>
    <?php foreach ($recentOrders as $order): ?>
    <tr>
        <td class="order-id">#<?php echo htmlspecialchars($order['order_id']); ?></td>
        <td class="order-user"><?php echo htmlspecialchars($order['user_name']); ?></td>
        <td class="order-amount">$<?php echo number_format($order['order_finaltotal'], 2); ?></td>
        <td><span class="status-badge status-<?php echo htmlspecialchars($order['order_status']); ?>"><?php echo ucfirst(htmlspecialchars($order['order_status'])); ?></span></td>
        <td class="order-date"><?php echo date('M d, Y', strtotime($order['order_add'])); ?></td>
        <td class="order-actions">
            <button class="action-btn view-btn" title="View Details"><i class="fas fa-eye"></i></button>
            <button class="action-btn edit-btn" title="Edit Order"><i class="fas fa-edit"></i></button>
        </td>
    </tr>
    <?php endforeach; ?>
<?php else: ?>
    <tr>
        <td colspan="6" style="text-align: center; color: #999;">No recent orders found</td>
    </tr>
<?php endif; ?>
</tbody>

                        </table>
                    </div>
                    <a href="users.html" class="view-all">View All Users <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </main>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.min.js"></script>
    <script>
        // Wait for DOM to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            
            // Toggle sidebar
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const adminContainer = document.querySelector('.admin-container');
            
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', function() {
                    adminContainer.classList.toggle('sidebar-collapsed');
                });
            }
            
            // Counter animation
            const counters = document.querySelectorAll('.counter');
            counters.forEach(counter => {
                const target = parseFloat(counter.getAttribute('data-target'));
                const duration = 2000; // 2 seconds
                const start = 0;
                const increment = (target / duration) * 10;
                
                let current = start;
                
                const updateCounter = () => {
                    if (current < target) {
                        current += increment;
                        if (current > target) current = target;
                        
                        // If it's a revenue counter with decimals
                       if (counter.parentElement.querySelector('span') && counter.parentElement.querySelector('span').textContent === ')') {
                            counter.textContent = current.toFixed(2);
                        } else {
                            counter.textContent = Math.floor(current);
                        }
                        
                        setTimeout(updateCounter, 10);
                    }
                };
                
                updateCounter();
            });
            
            // Chart period buttons
            const chartPeriods = document.querySelectorAll('.chart-period');
            chartPeriods.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    chartPeriods.forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                });
            });
            
            // Refresh buttons
            const refreshBtns = document.querySelectorAll('.refresh-btn');
            refreshBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    this.style.transform = 'rotate(360deg)';
                    setTimeout(() => {
                        this.style.transform = 'rotate(0deg)';
                    }, 500);
                });
            });
            // Sales Chart
            if (document.getElementById('salesChart')) {
               const salesOptions = {
        series: [{
            name: 'Sales',
            data: salesTotals
        }],
        chart: {
            height: 350,
            type: 'line',
            fontFamily: 'Segoe UI, sans-serif',
            toolbar: { show: false }
        },
        colors: ['#FFA500'],
        dataLabels: { enabled: false },
        stroke: {
            curve: 'smooth',
            width: 3
        },
        xaxis: {
            categories: salesDates,
            title: { text: 'Date' }
        },
        yaxis: {
            title: { text: 'Sales ($)' }
        },
        tooltip: {
            theme: 'dark',
            y: {
                formatter: function (val) {
                    return "$ " + val.toFixed(2);
                }
            }
        }
    };

    const salesChart = new ApexCharts(document.querySelector("#salesChart"), salesOptions);
    salesChart.render();
            }
            
            // Product Distribution Chart
            if (document.getElementById('productChart')) {
              const productOptions = {
        series: productCounts,
        labels: productLabels,
        chart: {
            type: 'donut',
            height: 350,
            fontFamily: 'Segoe UI, sans-serif'
        },
        colors: ['#FFA500', '#FFB733', '#FFC966', '#FFDB99', '#FFEDCC', '#FFB6B6', '#B6F7C1', '#A8D0FF'],
        responsive: [{
            breakpoint: 480,
            options: {
                chart: { width: 300 },
                legend: { position: 'bottom' }
            }
        }],
        plotOptions: {
            pie: {
                donut: { size: '50%' }
            }
        },
        legend: { position: 'bottom' },
        dataLabels: { enabled: false }
    };

    const productChart = new ApexCharts(document.getElementById('productChart'), productOptions);
    productChart.render();
            }
            
            // Add hover effects to stat cards
            const statCards = document.querySelectorAll('.stat-card');
            statCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.boxShadow = '0 8px 25px rgba(0,0,0,0.15)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.boxShadow = '0 4px 6px rgba(0,0,0,0.1)';
                });
            });
            
            // Add click effects to action buttons
            const actionBtns = document.querySelectorAll('.action-btn');
            actionBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Create ripple effect
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.height, rect.width);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });
        
        // Add CSS for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            .action-btn {
                position: relative;
                overflow: hidden;
            }
            
            .ripple {
                position: absolute;
                border-radius: 50%;
                background: rgba(255, 165, 0, 0.3);
                transform: scale(0);
                animation: ripple-animation 0.6s linear;
                pointer-events: none;
            }
            
            @keyframes ripple-animation {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
            
            .refresh-btn {
                transition: transform 0.5s ease;
            }
        `;
        document.head.appendChild(style);
  const productLabels = <?php echo json_encode($productLabels); ?>;
    const productCounts = <?php echo json_encode($productCounts); ?>;
        const salesDates = <?php echo json_encode($salesDates); ?>;
    const salesTotals = <?php echo json_encode($salesTotals); ?>;
    </script>
</body>
</html>