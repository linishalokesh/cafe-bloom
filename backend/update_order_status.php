
<?php
header("Content-Type: application/json");
require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);

$orderId = $data["order_id"] ?? null;
$status = $data["status"] ?? "";

$allowedStatuses = ["pending", "confirmed", "preparing", "ready", "completed", "cancelled"];

if (!$orderId || !in_array($status, $allowedStatuses, true)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid order or status."]);
    exit;
}

$stmt = $conn->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?");
$stmt->bind_param("si", $status, $orderId);

if ($stmt->execute()) {
    if ($stmt->affected_rows === 0) {
        $check = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ?");
        $check->bind_param("i", $orderId);
        $check->execute();
        $exists = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$exists) {
            http_response_code(404);
            echo json_encode(["success" => false, "message" => "Order not found."]);
            exit;
        }
    }

    echo json_encode(["success" => true, "message" => "Order status updated!"]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Could not update order."]);
}

$stmt->close();
$conn->close();
?>
