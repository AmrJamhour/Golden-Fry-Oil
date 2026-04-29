<?php
header("Content-Type: application/json");


$conn = new mysqli("localhost", "root", "", "golden_fry_oil");
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
if (!$data || !is_array($data)) {
    echo json_encode(["success" => false, "message" => "Invalid cart data"]);
    exit;
}


$conn->begin_transaction();

try {

    $conn->query("INSERT INTO `order` (`order_date`) VALUES (NOW())");
    $order_id = $conn->insert_id;


    $stmt = $conn->prepare("INSERT INTO orderitems (order_id, product_name, quantity, price) VALUES (?, ?, ?, ?)");

    foreach ($data as $item) {
        $stmt->bind_param("isid", $order_id, $item["name"], $item["quantity"], $item["price"]);
        $stmt->execute();
    }

    $conn->commit();
    echo json_encode(["success" => true]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
