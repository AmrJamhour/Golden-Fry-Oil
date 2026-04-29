<?php
header('Content-Type: application/json');

// Database connection
$host = '127.0.0.1';
$db   = 'golden_fry_oil';
$user = 'root'; // Change to your database username
$pass = '';     // Change to your database password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // Fetch all products
    $stmt = $pdo->query('SELECT * FROM product');
    $products = $stmt->fetchAll();
    
    echo json_encode($products);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>