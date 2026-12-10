
<?php
header("Content-Type: application/json");
require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);

$id = $data["product_id"] ?? 0;
$action = $data["action"] ?? "";

if (!$id || !in_array($action, ["toggle", "edit"], true)) {
    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid request."]);
    exit;
}

if ($action === "toggle") {
    $stmt = $conn->prepare("
        UPDATE products
        SET availability = IF(availability = 1, 0, 1)
        WHERE product_id = ?
    ");
    $stmt->bind_param("i", $id);
} else {
    $name = trim($data["name"] ?? "");
    $price = $data["price"] ?? 0;

    if ($name === "" || !is_numeric($price) || $price <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "message" => "Enter valid details."]);
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE products SET product_name = ?, price = ?
        WHERE product_id = ?
    ");
    $stmt->bind_param("sdi", $name, $price, $id);
}

if ($stmt->execute()) {
    echo json_encode(["success" => true, "message" => "Product updated!"]);
} else {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Update failed."]);
}

$stmt->close();
$conn->close();
?>
