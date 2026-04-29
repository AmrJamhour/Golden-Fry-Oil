<?php
require_once 'config.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$success_message = '';
$error_message = '';


$notifications = [];
$notif_query = "SELECT * FROM notifications WHERE (user_id = $user_id OR user_id IS NULL) AND is_read = 0 ORDER BY created_at DESC LIMIT 5";
$notif_result = mysqli_query($conn, $notif_query);
if ($notif_result && mysqli_num_rows($notif_result) > 0) {
    while ($row = mysqli_fetch_assoc($notif_result)) {
        $notifications[] = $row;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle product deletion
    if (isset($_POST['delete_product'])) {
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
        $check_orders = mysqli_query($conn, "SELECT COUNT(*) as count FROM orderitems WHERE product_id = '$product_id'");
        $order_count = mysqli_fetch_assoc($check_orders)['count'];
        if ($order_count > 0) {
            $error_message = "Cannot delete product that is part of existing orders.";
        } else {
            $delete_query = "DELETE FROM product WHERE product_id = '$product_id'";
            if (mysqli_query($conn, $delete_query)) {
                $success_message = "Product deleted successfully!";
            } else {
                $error_message = "Error deleting product: " . mysqli_error($conn);
            }
        }
    }
    

    if (isset($_POST['update_product'])) {
        $product_id = mysqli_real_escape_string($conn, $_POST['product_id']);
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $product_desc = mysqli_real_escape_string($conn, $_POST['product_desc']);
        $product_price = mysqli_real_escape_string($conn, $_POST['product_price']);
        // Use product_stock for the variable from POST
        $product_stock_val = mysqli_real_escape_string($conn, $_POST['product_stock']);
        $product_featured = isset($_POST['product_featured']) ? 1 : 0;
        $product_bestseller = isset($_POST['product_bestseller']) ? 1 : 0;
        
        $product_img_sql = ''; 
        if (!empty($_FILES['product_img']['name'])) {
            $target_dir = "images/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
$image_name = basename($_FILES["product_img"]["name"]);
$target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES['product_img']['tmp_name'], $target_file)) {
                $product_img_sql = ", product_img = '$target_file'";
            } else {
                $error_message = "Error uploading image.";
            }
        }
        

        $update_query = "UPDATE product SET 
                        product_name = '$product_name', 
                        product_desc = '$product_desc', 
                        product_price = '$product_price', 
                        product_stock = '$product_stock_val', 
                        product_featured = '$product_featured',
                        product_bestseller = '$product_bestseller'
                        $product_img_sql
                        WHERE product_id = '$product_id'";
        if (mysqli_query($conn, $update_query)) {
            $success_message = "Product updated successfully!";
        } else {
            $error_message = "Error updating product: " . mysqli_error($conn);
        }
    }
    

    if (isset($_POST['add_product'])) {
        $product_name = mysqli_real_escape_string($conn, $_POST['product_name']);
        $product_desc = mysqli_real_escape_string($conn, $_POST['product_desc']);
        $product_price = mysqli_real_escape_string($conn, $_POST['product_price']);
        // Use product_stock for the variable from POST
        $product_stock_val = mysqli_real_escape_string($conn, $_POST['product_stock']);
        $product_featured = isset($_POST['product_featured']) ? 1 : 0;
        $product_bestseller = isset($_POST['product_bestseller']) ? 1 : 0;
        
        $product_img_path = 'images/default.jpg';
        if (!empty($_FILES['product_img']['name'])) {
            $target_dir = "images/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
$image_name = basename($_FILES["product_img"]["name"]);
$target_file = $target_dir . $image_name;
            if (move_uploaded_file($_FILES['product_img']['tmp_name'], $target_file)) {
                $product_img_path = $target_file;
            } else {
                $error_message = "Error uploading image.";
            }
        }
        

        $add_query = "INSERT INTO product (product_name, product_desc, product_price, product_stock, product_img, product_featured, product_bestseller, created_at) 
                     VALUES ('$product_name', '$product_desc', '$product_price', '$product_stock_val', '$product_img_path', '$product_featured', '$product_bestseller', NOW())"; // Corrected column name
        if (mysqli_query($conn, $add_query)) {
            $success_message = "Product added successfully!";
        } else {
            $error_message = "Error adding product: " . mysqli_error($conn);
        }
    }
}


$page = isset($_POST['page']) ? intval($_POST['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$search = isset($_POST['search']) ? mysqli_real_escape_string($conn, $_POST['search']) : '';
$filter = isset($_POST['filter']) ? mysqli_real_escape_string($conn, $_POST['filter']) : '';
$sort = isset($_POST['sort']) ? mysqli_real_escape_string($conn, $_POST['sort']) : 'name-asc';

$search_condition = '';
if (!empty($search)) {
    $search_condition = "WHERE product_name LIKE '%$search%' OR product_desc LIKE '%$search%'";
}

if (!empty($filter)) {
    $filter_condition_sql = '';
    if ($filter === 'featured') {
        $filter_condition_sql = "product_featured = 1";
    } elseif ($filter === 'bestseller') {
        $filter_condition_sql = "product_bestseller = 1";
    } elseif ($filter === 'low_stock') {
        $filter_condition_sql = "product_stock < 20";
    }

    if ($filter_condition_sql) {
        if (empty($search_condition)) {
            $search_condition = "WHERE " . $filter_condition_sql;
        } else {
            $search_condition .= " AND " . $filter_condition_sql;
        }
    }
}

$sort_condition = '';
if ($sort === 'name-asc') {
    $sort_condition = "ORDER BY product_name ASC";
} elseif ($sort === 'name-desc') {
    $sort_condition = "ORDER BY product_name DESC";
} elseif ($sort === 'price-asc') {
    $sort_condition = "ORDER BY product_price ASC";
} elseif ($sort === 'price-desc') {
    $sort_condition = "ORDER BY product_price DESC";
} elseif ($sort === 'stock-asc') {
    $sort_condition = "ORDER BY product_stock ASC"; 
} elseif ($sort === 'stock-desc') {
    $sort_condition = "ORDER BY product_stock DESC"; 
} else {
    $sort_condition = "ORDER BY product_id DESC"; 
}

$count_query = "SELECT COUNT(*) as total FROM product $search_condition";
$count_result = mysqli_query($conn, $count_query);
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

$query = "SELECT * FROM product $search_condition $sort_condition LIMIT $offset, $limit";
$products = mysqli_query($conn, $query);

$editProduct = null;
if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $product_id_to_edit = mysqli_real_escape_string($conn, $_GET['edit_id']); 
    $edit_query = "SELECT * FROM product WHERE product_id = '$product_id_to_edit'";
    $edit_result = mysqli_query($conn, $edit_query);


    if ($edit_result && mysqli_num_rows($edit_result) > 0) {
        $editProduct = mysqli_fetch_assoc($edit_result);
    } else {
        $error_message = "Product not found for editing."; 
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management - Golden Fry Oil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
         :root {
            --primary-color: #ffa000;
            --primary-light: #ffd149;
            --primary-dark: #c67100;
            --text-primary: #212121;
            --text-secondary: #757575;
            --text-muted: #9e9e9e;
            --bg-white: #ffffff;
            --bg-light: #f5f5f5;
            --bg-dark: #212121;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --box-shadow-hover: 0 8px 15px rgba(0, 0, 0, 0.15);
            --transition-speed: 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--text-primary);
            background-color: var(--bg-light);
            line-height: 1.6;
        }

        /* Admin Container Layout */
        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .admin-sidebar {
            width: 260px;
            background-color: var(--bg-white);
            box-shadow: 2px 0 5px rgba(0, 0, 0, 0.05);
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            z-index: 100;
            transition: all var(--transition-speed);
            display: flex;
            flex-direction: column;
        }

        .logo {
            padding: 25px 20px;
            display: flex;
            align-items: center;
            border-bottom: 1px solid #f0f0f0;
        }

        .logo-icon {
            width: 40px;
            height: 40px;
            background-color: var(--primary-color);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }

        .logo-icon i {
            color: white;
            font-size: 1.3rem;
        }

        .logo-text h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-dark);
            margin: 0;
        }

        .logo-text span {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        .admin-nav {
            padding: 20px 0;
            flex: 1;
        }

        .admin-nav ul {
            list-style: none;
        }

        .admin-nav ul li {
            margin-bottom: 5px;
        }

        .admin-nav ul li a {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 0.95rem;
            transition: all var(--transition-speed);
            border-left: 3px solid transparent;
        }

        .admin-nav ul li a i {
            margin-right: 15px;
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        .admin-nav ul li a:hover {
            background-color: rgba(255, 160, 0, 0.1);
            color: var(--primary-dark);
        }

        .admin-nav ul li.active a {
            background-color: rgba(255, 160, 0, 0.1);
            color: var(--primary-dark);
            border-left-color: var(--primary-color);
            font-weight: 500;
        }

        .sidebar-footer {
            padding: 15px 20px;
            border-top: 1px solid #f0f0f0;
            font-size: 0.8rem;
            color: var(--text-secondary);
            text-align: center;
        }

        /* Main Content */
        .admin-main {
            flex: 1;
            margin-left: 260px;
            padding: 20px;
            transition: all var(--transition-speed);
        }

        /* Header */
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .header-left {
            display: flex;
            align-items: center;
        }

        .sidebar-toggle {
            background: none;
            border: none;
            font-size: 1.2rem;
            margin-right: 15px;
            color: var(--text-primary);
            cursor: pointer;
            display: none;
        }

        .admin-header h1 {
            font-size: 1.8rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .admin-user {
            display: flex;
            align-items: center;
        }

        .notification-icon {
            position: relative;
            margin-right: 20px;
            cursor: pointer;
        }

        .notification-icon i {
            font-size: 1.2rem;
            color: var(--text-secondary);
        }

        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--primary-color);
            color: white;
            font-size: 0.7rem;
            font-weight: bold;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .user-profile {
            display: flex;
            align-items: center;
            cursor: pointer;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
        }

        .user-avatar i {
            font-size: 1.5rem;
            color: var(--text-secondary);
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .user-role {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }

        /* Cards and Content */
        .admin-content-card, .admin-form-card {
            background-color: var(--bg-white);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 30px;
        }

        .admin-form-card h2, .admin-content-card h2 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--text-primary);
            font-weight: 600;
        }

        /* Form styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        input[type="text"],
        input[type="number"],
        input[type="email"],
        input[type="password"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all var(--transition-speed);
        }

        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(255, 160, 0, 0.2);
        }

        .form-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
        }

        button, .btn-primary, .btn-secondary {
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
        }

        button i, .btn-primary i, .btn-secondary i {
            margin-right: 8px;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: #e0e0e0;
            color: var(--text-primary);
        }

        .btn-secondary:hover {
            background-color: #d5d5d5;
        }

        /* Tables */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            font-weight: 600;
            color: var(--text-primary);
            background-color: rgba(0, 0, 0, 0.02);
        }

        tr:hover {
            background-color: rgba(0, 0, 0, 0.02);
        }

        .product-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-edit, .btn-delete, .btn-view {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            transition: all var(--transition-speed);
        }

        .btn-view {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .btn-view:hover {
            background-color: #1976d2;
            color: white;
        }

        .btn-edit {
            background-color: #fff8e1;
            color: #ff8f00;
        }

        .btn-edit:hover {
            background-color: #ff8f00;
            color: white;
        }

        .btn-delete {
            background-color: #ffebee;
            color: #d32f2f;
        }

        .btn-delete:hover {
            background-color: #d32f2f;
            color: white;
        }

        /* Product-specific styles */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .product-card {
            background-color: var(--bg-white);
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: transform var(--transition-speed), box-shadow var(--transition-speed);
            animation: fadeIn 0.6s ease forwards;
        }

        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--box-shadow-hover);
        }

        .product-image-container {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .product-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform var(--transition-speed);
        }

        .product-card:hover .product-image {
            transform: scale(1.05);
        }

        .product-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .product-details {
            padding: 20px;
        }

        .product-name {
            font-size: 1.2rem;
            color: var(--text-primary);
            margin-bottom: 10px;
            font-weight: 600;
        }

        .product-description {
            color: var(--text-secondary);
            margin-bottom: 15px;
            font-size: 0.9rem;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .product-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #eee;
            padding-top: 15px;
        }

        .product-price {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
        }

        .product-stock {
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        .product-stock.in-stock {
            color: #388e3c;
        }

        .product-stock.low-stock {
            color: #f57c00;
        }

        .product-stock.out-of-stock {
            color: #d32f2f;
        }

        .product-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 15px;
        }

        .product-btn {
            flex: 1;
            padding: 8px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all var(--transition-speed);
        }

        .product-btn i {
            margin-right: 5px;
        }

        .product-btn.edit {
            background-color: #e3f2fd;
            color: #1976d2;
            margin-right: 10px;
        }

        .product-btn.delete {
            background-color: #ffebee;
            color: #d32f2f;
        }

        .product-btn.edit:hover {
            background-color: #1976d2;
            color: white;
        }

        .product-btn.delete:hover {
            background-color: #d32f2f;
            color: white;
        }

        .add-product-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all var(--transition-speed);
            border: none;
            z-index: 10;
        }

        .add-product-btn:hover {
            transform: scale(1.1);
            background-color: var(--primary-dark);
        }

        /* Product Form */
        .product-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .product-form .form-group:last-child {
            grid-column: span 2;
        }

        .upload-container {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 30px;
            text-align: center;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all var(--transition-speed);
        }

        .upload-container:hover {
            border-color: var(--primary-color);
        }

        .upload-container i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
            transition: all var(--transition-speed);
        }

        .upload-container:hover i {
            color: var(--primary-color);
        }

        .upload-text {
            color: var(--text-secondary);
        }

        .upload-hint {
            font-size: 0.8rem;
            color: var(--text-muted);
            margin-top: 10px;
        }

        .image-preview {
            max-width: 100%;
            max-height: 200px;
            margin-top: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .product-filter-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 15px;
        }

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

        .sort-select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            min-width: 180px;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
        }

        .alert i {
            margin-right: 15px;
            font-size: 1.2rem;
        }

        .alert-success {
            background-color: #e8f5e9;
            color: #388e3c;
            border-left: 4px solid #388e3c;
        }

        .alert-danger {
            background-color: #ffebee;
            color: #d32f2f;
            border-left: 4px solid #d32f2f;
        }

        .alert-warning {
            background-color: #fff8e1;
            color: #f57c00;
            border-left: 4px solid #f57c00;
        }

        .alert-info {
            background-color: #e3f2fd;
            color: #1976d2;
            border-left: 4px solid #1976d2;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
            gap: 5px;
        }

        .pagination a, .pagination span {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all var(--transition-speed);
            text-decoration: none;
        }

        .pagination a {
            background-color: var(--bg-white);
            color: var(--text-primary);
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
        }

        .pagination a:hover {
            background-color: var(--primary-light);
            color: var(--text-primary);
        }

        .pagination .active {
            background-color: var(--primary-color);
            color: white;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .pagination .disabled {
            background-color: #f5f5f5;
            color: #bdbdbd;
            cursor: not-allowed;
        }

        /* Modal Styles */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            z-index: 2000;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.4);
            display: none;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background-color: #fff;
            border-radius: 12px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: var(--box-shadow);
            animation: fadeIn 0.3s ease;
            position: relative;
        }

        .modal-header, .modal-footer {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-footer {
            border-top: 1px solid #eee;
            border-bottom: none;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.3rem;
        }

        .modal-body {
            padding: 20px;
        }

        .modal .close {
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #888;
            cursor: pointer;
        }

        #admin-toast {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #388e3c;
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: var(--box-shadow);
            display: none;
            z-index: 3000;
            font-size: 0.95rem;
        }

        #admin-toast.show {
            display: block;
            animation: fadeIn 0.3s ease, fadeOut 0.3s ease 2.7s;
        }
        /* تحسينات الجدول */
        .responsive-table {
            overflow-x: auto;
        }

        .responsive-table table {
            min-width: 800px;
        }
        .add-product-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge.featured {
            background-color: #e3f2fd;
            color: #1976d2;
        }

        .badge.bestseller {
            background-color: #e8f5e9;
            color: #388e3c;
        }

        /* تحسينات الصور المصغرة */
        .product-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #eee;
        }
        
        /* New styles for image preview */
        .current-image {
            margin-top: 15px;
        }

        .current-image p {
            margin-bottom: 8px;
            font-size: 0.9rem;
            color: var(--text-secondary);
        }

        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }

        /* Responsive Design */
        @media (max-width: 992px) {
            .admin-sidebar {
                width: 240px;
            }
            
            .admin-main {
                margin-left: 240px;
            }
        }

        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .sidebar-toggle {
                display: block;
            }
            
            .admin-sidebar.active {
                transform: translateX(0);
            }
            
            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            }
            
            .search-box input {
                width: 200px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .product-form {
                grid-template-columns: 1fr;
            }
            
            .product-form .form-group:last-child {
                grid-column: span 1;
            }
        }

        @media (max-width: 576px) {
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .admin-user {
                margin-top: 15px;
            }
            
            .product-filter-bar {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }
            
            .search-box input {
                width: 100%;
            }
        }

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="admin-sidebar animate__animated animate__fadeIn">
            <div class="logo">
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
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.1s">
                        <a href="dashboard.php">
                            <i class="fas fa-tachometer-alt"></i> 
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li class="active animate__animated animate__fadeInLeft" style="animation-delay: 0.2s">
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
                        <a href="users.php">
                            <i class="fas fa-users"></i> 
                            <span>Users</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.5s">
                        <a href="setting.php">
                            <i class="fas fa-cog"></i> 
                            <span>Settings</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.6s">
                        <a href="index.php" target="_blank">
                            <i class="fas fa-external-link-alt"></i> 
                            <span>View Site</span>
                        </a>
                    </li>
                    <li class="animate__animated animate__fadeInLeft" style="animation-delay: 0.7s">
                        <a href="logout.php">
                            <i class="fas fa-sign-out-alt"></i> 
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <div class="sidebar-footer animate__animated animate__fadeInUp" style="animation-delay: 0.8s">
                <p>© 2025 Golden Fry Oil</p>
            </div>
        </aside>
        
        <!-- Main content -->
    <main class="admin-main">
    <header class="admin-header animate__animated animate__fadeIn">
        <div class="header-left">
            <button id="sidebar-toggle" class="sidebar-toggle">
                <i class="fas fa-bars"></i>
            </button>
            <h1>Products Management</h1>
        </div>
        <div class="admin-user" style="position: relative;">
            <div id="notification-icon" style="cursor: pointer; position: relative;">
                <i class="fas fa-bell" style="font-size: 1.5rem; color: #333;"></i>
                <?php if (count($notifications) > 0): ?>
                    <span class="notification-badge" 
                          style="position: absolute; top: -5px; right: -5px; background: red; color: white; border-radius: 50%; padding: 3px 6px; font-size: 0.75rem;">
                        <?php echo count($notifications); ?>
                    </span>
                <?php endif; ?>
            </div>

            <div id="notification-dropdown" 
                 style="position: absolute; top: 40px; right: 0; background: white; box-shadow: 0 2px 8px rgba(0,0,0,0.15); border-radius: 6px; width: 320px; display: none; z-index: 999;">
                <?php if (count($notifications) > 0): ?>
                    <ul style="list-style: none; margin: 0; padding: 10px; max-height: 300px; overflow-y: auto;">
                        <?php foreach ($notifications as $notif): ?>
                            <li style="margin-bottom: 10px; border-bottom: 1px solid #eee; padding-bottom: 8px;">
                                <div style="font-size: 0.9rem; color: #333;">
                                    <strong>[<?php echo ucfirst(htmlspecialchars($notif['type'])); ?>]</strong> <?php echo htmlspecialchars($notif['message']); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: #999;">
                                    <?php echo date("M j, Y H:i", strtotime($notif['created_at'])); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p style="padding: 10px; color: #666; margin: 0;">No new notifications.</p>
                <?php endif; ?>
            </div>

            <div class="user-profile" style="display: inline-flex; align-items: center; margin-left: 20px;">
                <div class="user-avatar" style="font-size: 2rem; color: #666;">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="user-info" >
                    <span class="user-name" style="font-weight: 600;"><?php echo htmlspecialchars($user_name); ?></span>
                    <span class="user-role" style="font-size: 0.85rem; color: #777;">Administrator</span>
                </div>
            </div>
        </div>
    </header>
            
    
            <?php if(!empty($success_message)): ?>
                <div class="alert alert-success animate__animated animate__fadeIn">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <?php if(!empty($error_message)): ?>
                <div class="alert alert-danger animate__animated animate__fadeIn">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>
            
           
            <!-- Filter Bar -->
            <div class="product-filter-bar animate__animated animate__fadeIn">
                <form method="post" action="product.php" class="filter-form">
                    <input type="hidden" name="page" value="1">
                    
                    <div class="filter-group">
                        <div class="search-box">
                            <i class="fas fa-search"></i>
                            <input type="text" name="search" placeholder="Search products..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    <div class="filter-group">
                        <select name="filter" class="sort-select">
                            <option value="">All Products</option>
                            <option value="featured" <?php echo $filter === 'featured' ? 'selected' : ''; ?>>Featured</option>
                            <option value="bestseller" <?php echo $filter === 'bestseller' ? 'selected' : ''; ?>>Bestsellers</option>
                            <option value="low_stock" <?php echo $filter === 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                        </select>
                        
                        <select name="sort" class="sort-select">
                            <option value="name-asc" <?php echo $sort === 'name-asc' ? 'selected' : ''; ?>>Name (A-Z)</option>
                            <option value="name-desc" <?php echo $sort === 'name-desc' ? 'selected' : ''; ?>>Name (Z-A)</option>
                            <option value="price-asc" <?php echo $sort === 'price-asc' ? 'selected' : ''; ?>>Price (Low to High)</option>
                            <option value="price-desc" <?php echo $sort === 'price-desc' ? 'selected' : ''; ?>>Price (High to Low)</option>
                            <option value="stock-asc" <?php echo $sort === 'stock-asc' ? 'selected' : ''; ?>>Stock (Low to High)</option>
                            <option value="stock-desc" <?php echo $sort === 'stock-desc' ? 'selected' : ''; ?>>Stock (High to Low)</option>
                        </select>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Products Grid -->
            <div class="product-grid">
                <?php while ($product = mysqli_fetch_assoc($products)): ?>
                    <div class="product-card animate__animated animate__fadeIn">
                        <div class="product-image-container">
                             <?php
                $image_path_to_render = 'images/';

$image_path_to_render = 'images/default.jpg';
if (!empty($product['product_img'])) {
    $image_path_to_render = $product['product_img'];
}
            ?>
            <img src="<?php echo htmlspecialchars($image_path_to_render); ?>" alt="<?php echo htmlspecialchars($product['product_name']); ?>" class="product-image">
                            <?php if ($product['product_featured']): ?>
                                <span class="product-badge">Featured</span>
                            <?php elseif ($product['product_bestseller']): ?>
                                <span class="product-badge">Bestseller</span>
                            <?php endif; ?>
                        </div>
                        <div class="product-details">
                            <h3 class="product-name"><?php echo htmlspecialchars($product['product_name']); ?></h3>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['product_desc'], 0, 100)) . (strlen($product['product_desc']) > 100 ? '...' : ''); ?></p>
                            <div class="product-meta">
                                <div class="product-price">$<?php echo number_format($product['product_price'], 2); ?></div>
                                <div class="product-stock <?php 
                                    // Corrected to use product_stock
                                    $stock_level = $product['product_stock'];
                                    echo $stock_level == 0 ? 'out-of-stock' : 
                                         ($stock_level < 20 ? 'low-stock' : 'in-stock'); 
                                ?>">
                                    <?php 
                                    echo $stock_level == 0 ? 'Out of Stock' : 
                                         ($stock_level < 20 ? 'Low Stock: ' . $stock_level : 'In Stock: ' . $stock_level);
                                    ?>
                                </div>
                            </div>
                            <div class="product-actions">
<button type="button"
    class="product-btn edit"
    onclick='openEditProductModal(<?php echo json_encode($product); ?>)'>
    <i class="fas fa-edit"></i> Edit
</button>
                                <form method="post" action="product.php" class="delete-form" style="display: inline;">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <input type="hidden" name="delete_product" value="1">
                                    <button type="submit" class="product-btn delete">
                                        <i class="fas fa-trash-alt"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div> <?php endwhile; ?>
                <?php if (mysqli_num_rows($products) === 0): ?>
                    <p>No products found matching your criteria.</p>
                <?php endif; ?>
            </div> <?php if ($total_pages > 1): ?>
                <div class="pagination animate__animated animate__fadeIn">
                    <form method="post" action="product.php" class="pagination-form" style="display: flex; gap: 5px;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                        
                        <?php if ($page > 1): ?>
                            <button type="submit" name="page" value="<?php echo $page - 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-left"></i>
                            </button>
                        <?php else: ?>
                            <span class="disabled pagination-btn"><i class="fas fa-chevron-left"></i></span>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="active pagination-btn"><?php echo $i; ?></span>
                            <?php else: ?>
                                <button type="submit" name="page" value="<?php echo $i; ?>" class="pagination-btn">
                                    <?php echo $i; ?>
                                </button>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <button type="submit" name="page" value="<?php echo $page + 1; ?>" class="pagination-btn">
                                <i class="fas fa-chevron-right"></i>
                            </button>
                        <?php else: ?>
                            <span class="disabled pagination-btn"><i class="fas fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>
            
            <form id="add-product-form-main" method="post" action="product.php" style="display: none;">
                <input type="hidden" name="add_product" value="1">
            </form>

        </main> <button class="add-product-btn animate__animated animate__bounceIn" style="animation-delay: 1s">
            <i class="fas fa-plus"></i>
        </button>

        <div id="admin-toast"></div>
        <div id="admin-modal" class="modal"></div>

    </div>
    
     <script>
        function showToast(message, type = 'success') { 
            let toast = document.getElementById('admin-toast');
            if (!toast) {
                toast = document.createElement('div');
                toast.id = 'admin-toast';
                document.body.appendChild(toast);
            }
            
            toast.className = 'admin-toast-custom'; // Use a distinct class for JS-created toast
            toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : (type === 'danger' ? 'times-circle' : (type === 'warning' ? 'exclamation-triangle' : 'info-circle'))}"></i> ${message}`;
            
            if (type === 'success') {
                toast.style.background = '#388e3c';
            } else if (type === 'danger') {
                toast.style.background = '#d32f2f';
            } else if (type === 'warning') {
                toast.style.background = '#f57c00';
            } else { 
                toast.style.background = '#1976d2';
            }
            toast.style.color = 'white';
            toast.style.position = 'fixed';
            toast.style.bottom = '20px';
            toast.style.right = '20px';
            toast.style.padding = '12px 20px';
            toast.style.borderRadius = '8px';
            toast.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
            toast.style.zIndex = '3000';
            toast.style.fontSize = '0.95rem';

            toast.classList.add('show'); 
            toast.style.display = 'block';
            toast.style.animation = 'fadeIn 0.3s ease, fadeOut 0.3s ease 2.7s';

            setTimeout(() => {
                toast.classList.remove('show');
                 toast.style.display = 'none'; 
            }, 3000); 
        }

        function showModal(title, content, actionButtonText = 'Save Changes', actionCallback = null) {
            let modal = document.getElementById('admin-modal');
            if (!modal || modal.children.length === 0) {
                if(modal) modal.innerHTML = ''; 
                else {
                    modal = document.createElement('div');
                    modal.id = 'admin-modal';
                    modal.className = 'modal'; 
                    document.body.appendChild(modal);
                }

                modal.innerHTML = `
                    <div class="modal-content">
                        <div class="modal-header">
                            <h2 id="modal-title-dyn"></h2>
                            <button class="close modal-close-dyn">&times;</button>
                        </div>
                        <div class="modal-body" id="modal-body-dyn"></div>
                        <div class="modal-footer">
                            <button class="btn btn-secondary modal-close-dyn">Close</button>
                            <button class="btn btn-primary modal-save-dyn"></button>
                        </div>
                    </div>
                `;

                const closeButtons = modal.querySelectorAll('.modal-close-dyn');
                closeButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        modal.style.display = 'none';
                    });
                });

                window.addEventListener('click', function(event) {
                    if (event.target === modal) {
                        modal.style.display = 'none';
                    }
                });
            }
            
            modal.querySelector('#modal-title-dyn').textContent = title;
            modal.querySelector('#modal-body-dyn').innerHTML = content;
            
            const saveButton = modal.querySelector('.modal-save-dyn');
            saveButton.textContent = actionButtonText;

            saveButton.classList.remove('btn-danger', 'btn-primary');
            if (actionButtonText.toLowerCase().includes('delete')) {
                saveButton.classList.add('btn-danger');
            } else {
                saveButton.classList.add('btn-primary');
            }
            
            const newSaveButton = saveButton.cloneNode(true);
            saveButton.parentNode.replaceChild(newSaveButton, saveButton);
            
            newSaveButton.addEventListener('click', function() {
                if (typeof actionCallback === 'function') {
                    actionCallback(); 
                }
            });
            
            modal.style.display = 'flex'; 
        }

        document.addEventListener('DOMContentLoaded', function() {
                    const notifIcon = document.getElementById('notification-icon');
        const notifDropdown = document.getElementById('notification-dropdown');

        notifIcon.addEventListener('click', function(event) {
            event.stopPropagation();
            if (notifDropdown.style.display === 'block') {
                notifDropdown.style.display = 'none';
            } else {
                notifDropdown.style.display = 'block';
            }
        });


        document.addEventListener('click', function() {
            notifDropdown.style.display = 'none';
        });


        notifDropdown.addEventListener('click', function(event) {
            event.stopPropagation();
        });
            const sidebarToggle = document.getElementById('sidebar-toggle');
            const adminSidebar = document.querySelector('.admin-sidebar');
            
            if (sidebarToggle && adminSidebar) {
                sidebarToggle.addEventListener('click', function() {
                    adminSidebar.classList.toggle('active');
                });
            }

            const addProductBtnFloat = document.querySelector('.add-product-btn');
            if (addProductBtnFloat) {
                addProductBtnFloat.addEventListener('click', function() {
                  
                    const addProductFormHTML = `
                    <form method="post" action="product.php" enctype="multipart/form-data" id="modal-add-product-form-dynamic">
                        <input type="hidden" name="add_product" value="1">
                        <div class="product-form">
                            <div class="form-group">
                                <label for="modal_product_name_dyn">Product Name</label>
                                <input type="text" id="modal_product_name_dyn" name="product_name" placeholder="Enter product name" required>
                            </div>
                            <div class="form-group">
                                <label for="modal_product_price_dyn">Price</label>
                                <input type="number" id="modal_product_price_dyn" name="product_price" step="0.01" min="0.01" placeholder="0.00" required>
                            </div>
                            <div class="form-group">
                                <label for="modal_product_stock_dyn">Stock</label>
                                <input type="number" id="modal_product_stock_dyn" name="product_stock" min="0" placeholder="0" required>
                            </div>
                            <div class="form-group">
                                <label for="modal_product_featured_dyn">Featured</label>
                                <select id="modal_product_featured_dyn" name="product_featured">
                                    <option value="0" selected>No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                             <div class="form-group">
                                <label for="modal_product_bestseller_dyn">Bestseller</label>
                                <select id="modal_product_bestseller_dyn" name="product_bestseller">
                                    <option value="0" selected>No</option>
                                    <option value="1">Yes</option>
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label>Product Image</label>
                                <div class="upload-container" id="modal_image-upload-dyn" onclick="document.getElementById('modal_product_img_input_dyn').click();">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <p class="upload-text">Drag & drop image or click to browse</p>
                                    <p class="upload-hint">Max: 2MB</p>
                                    <input type="file" id="modal_product_img_input_dyn" name="product_img" accept="image/*" style="display:none;">
                                    <img src="#" class="image-preview" id="modal_preview-image_dyn" style="display: none; max-width: 100%; max-height: 100px; margin-top: 10px;">
                                </div>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label for="modal_product_desc_dyn">Description</label>
                                <textarea id="modal_product_desc_dyn" name="product_desc" rows="4" placeholder="Enter product description" required></textarea>
                            </div>
                        </div>
                    </form>
                    `;
                    

                    showModal('Add New Product', addProductFormHTML, 'Add Product', () => {
                        const form = document.getElementById('modal-add-product-form-dynamic');
                        if (form) {
                            if (form.checkValidity()) { 
                                form.submit(); 
                            } else {
                                form.reportValidity(); 
                            }
                        }
                    });

                    const modalProductImgInputDyn = document.getElementById('modal_product_img_input_dyn');
                    const modalPreviewImageDyn = document.getElementById('modal_preview-image_dyn');
                    if(modalProductImgInputDyn && modalPreviewImageDyn) {
                        modalProductImgInputDyn.addEventListener('change', function(event) {
                            const file = event.target.files[0];
                            if (file) {
                                const reader = new FileReader();
                                reader.onload = function(e) {
                                    modalPreviewImageDyn.src = e.target.result;
                                    modalPreviewImageDyn.style.display = 'block';
                                }
                                reader.readAsDataURL(file);
                            } else {
                                modalPreviewImageDyn.src = '#';
                                modalPreviewImageDyn.style.display = 'none';
                            }
                        });
                    }
                });
            }
            
            const deleteForms = document.querySelectorAll('.delete-form button[type="submit"]'); 
            deleteForms.forEach(button => {
                button.addEventListener('click', function(e) {
                    if (!confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
                        e.preventDefault();
                    }
                });
            });
            
            const alerts = document.querySelectorAll('.alert.alert-success, .alert.alert-danger');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500); 
                }, 5000); 
            });

            <?php if ($editProduct): ?>
                const mainFormCard = document.querySelector('.admin-form-card');
                if (mainFormCard) {
                    mainFormCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            <?php endif; ?>

            <?php
                if (!empty($success_message)) {
                    echo "showToast('" . addslashes($success_message) . "', 'success');";
                }
                if (!empty($error_message)) {
                    echo "showToast('" . addslashes($error_message) . "', 'danger');";
                }
            ?>
        });
        function openEditProductModal(product) {
    const modalHTML = `
        <form method="post" action="product.php" enctype="multipart/form-data" id="modal-edit-product-form">
            <input type="hidden" name="update_product" value="1">
            <input type="hidden" name="product_id" value="${product.product_id}">
            <div class="product-form">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="product_name" value="${product.product_name}" required>
                </div>
                <div class="form-group">
                    <label>Price ($)</label>
                    <input type="number" step="0.01" name="product_price" value="${product.product_price}" required>
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="product_stock" value="${product.product_stock}" required>
                </div>
                <div class="form-group">
                    <label>Featured</label>
                    <select name="product_featured">
                        <option value="1" ${product.product_featured == 1 ? 'selected' : ''}>Yes</option>
                        <option value="0" ${product.product_featured == 0 ? 'selected' : ''}>No</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Bestseller</label>
                    <select name="product_bestseller">
                        <option value="1" ${product.product_bestseller == 1 ? 'selected' : ''}>Yes</option>
                        <option value="0" ${product.product_bestseller == 0 ? 'selected' : ''}>No</option>
                    </select>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Product Image</label>
                    <input type="file" name="product_img" accept="image/*">
                    ${product.product_img ? `<div class="current-image"><p>Current Image:</p><img src="${product.product_img}" class="image-preview" style="max-height: 100px;"></div>` : ''}
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Description</label>
                    <textarea name="product_desc" rows="4">${product.product_desc || ''}</textarea>
                </div>
            </div>
        </form>
    `;

    showModal("Edit Product", modalHTML, "Save Changes", () => {
        const form = document.getElementById('modal-edit-product-form');
        if (form.checkValidity()) {
            form.submit();
        } else {
            form.reportValidity();
        }
    });
}
const bellIcon = document.querySelector('.notification-icon');
const dropdown = document.querySelector('.notification-dropdown');

if (bellIcon && dropdown) {
    bellIcon.addEventListener('click', () => {
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    });

    document.addEventListener('click', (e) => {
        if (!bellIcon.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
}
    </script>
</body>
</html>