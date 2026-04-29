<?php
header("Content-Type: application/json"); // Ensure JSON output

$host = 'localhost';
$db   = 'golden_fry_oil';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Default fetch mode
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    http_response_code(500); // Internal Server Error
    die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
}

$action = $_GET['action'] ?? 'list';



if ($action === 'list') {
    try {
        $stmt = $pdo->query("SELECT user_id, user_name, user_email, user_phone, user_type, user_add, user_territory FROM user ORDER BY user_add DESC");
        echo json_encode($stmt->fetchAll());
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch users: ' . $e->getMessage()]);
    }
}

elseif ($action === 'get_user') {
    $userId = $_GET['id'] ?? null;
    if (!$userId) {
        http_response_code(400); // Bad Request
        echo json_encode(['error' => 'User ID is required']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("SELECT user_id, user_name, user_type FROM user WHERE user_id = ?");
        $stmt->execute([$userId]);
        $userData = $stmt->fetch();
        if ($userData) {
            echo json_encode($userData);
        } else {
            http_response_code(404); // Not Found
            echo json_encode(['error' => 'User not found']);
        }
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch user data: ' . $e->getMessage()]);
    }
}

elseif ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data || empty($data['user_name']) || empty($data['user_email']) || empty($data['user_type']) || empty($data['user_pw'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO user (user_name, user_email, user_phone, user_type, user_pw) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['user_name'],
            $data['user_email'],
            $data['user_phone'] ?? null,
            $data['user_type'],
            password_hash($data['user_pw'], PASSWORD_DEFAULT)
        ]);
        echo json_encode(['message' => 'User added successfully', 'user_id' => $pdo->lastInsertId()]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to add user: ' . $e->getMessage()]);
    }
}

elseif ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data || empty($data['user_id']) || empty($data['user_name']) || empty($data['user_email']) || empty($data['user_type'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing required fields']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE user SET user_name = ?, user_email = ?, user_phone = ?, user_type = ? WHERE user_id = ?");
        $stmt->execute([
            $data['user_name'],
            $data['user_email'],
            $data['user_phone'] ?? null,
            $data['user_type'],
            $data['user_id']
        ]);
        echo json_encode(['message' => 'User updated successfully']);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update user: ' . $e->getMessage()]);
    }
}

elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data || empty($data['user_id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'User ID is required']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("DELETE FROM user WHERE user_id = ?");
        $stmt->execute([$data['user_id']]);
        echo json_encode(['message' => 'User deleted successfully']);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to delete user: ' . $e->getMessage()]);
    }
}

elseif ($action === 'notifications') {
    try {
        // Count new messages in the contacts table
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM contacts WHERE status = 'new'");
        $result = $stmt->fetch();
        echo json_encode(['count' => $result['count'] ?? 0]);
    } catch (\PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to fetch notification count: ' . $e->getMessage()]);
    }
}


else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action specified']);
}

?>
