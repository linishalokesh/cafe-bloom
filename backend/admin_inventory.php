
<?php
header("Content-Type: application/json");
require_once "db.php";

$conn->query("
    CREATE TABLE IF NOT EXISTS ingredients (
        ingredient_id INT AUTO_INCREMENT PRIMARY KEY,
        ingredient_name VARCHAR(100) NOT NULL,
        category VARCHAR(100) NOT NULL,
        quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
        unit VARCHAR(30) NOT NULL,
        minimum_quantity DECIMAL(10,2) NOT NULL DEFAULT 1
    )
");

// Add the original six ingredients only when the table is empty.
$check = $conn->query("SELECT COUNT(*) AS total FROM ingredients");
$count = (int)$check->fetch_assoc()["total"];

if ($count === 0) {
    $conn->query("
        INSERT INTO ingredients
        (ingredient_name, category, quantity, unit, minimum_quantity)
        VALUES
        ('Matcha Powder', 'Tea & powders', 2.5, 'kg', 1),
        ('Fresh Milk', 'Dairy', 1, 'litre', 2),
        ('Strawberry Puree', 'Fruit', 3, 'bottles', 1),
        ('Lavender Syrup', 'Syrups', 0, 'bottles', 1),
        ('Ice', 'Supplies', 8, 'kg', 2),
        ('Raspberry Puree', 'Fruit', 2, 'bottles', 1)
    ");
}

function getStockStatus($quantity, $minimum) {
    if ($quantity <= 0) return "out";
    if ($quantity <= $minimum) return "low";
    return "in";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data = json_decode(file_get_contents("php://input"), true) ?? [];
    $action = $data["action"] ?? "";

    if ($action === "add") {
        $name = trim($data["name"] ?? "");
        $category = trim($data["category"] ?? "");
        $unit = trim($data["unit"] ?? "");
        $quantity = $data["quantity"] ?? null;
        $minimum = $data["minimum"] ?? null;

        if (
            $name === "" || $category === "" || $unit === "" ||
            !is_numeric($quantity) || !is_numeric($minimum) ||
            $quantity < 0 || $minimum < 0
        ) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Please enter valid ingredient details."]);
            exit;
        }

        $stmt = $conn->prepare("
            INSERT INTO ingredients
            (ingredient_name, category, quantity, unit, minimum_quantity)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("ssd sd", $name, $category, $quantity, $unit, $minimum);
        if (!$stmt->execute()) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Could not add ingredient."]);
            exit;
        }

        echo json_encode(["success" => true]);
        exit;
    }

    if ($action === "update") {
        $id = (int)($data["id"] ?? 0);
        $quantity = $data["quantity"] ?? null;

        if ($id <= 0 || !is_numeric($quantity) || $quantity < 0) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Enter a valid quantity."]);
            exit;
        }

        $stmt = $conn->prepare("UPDATE ingredients SET quantity = ? WHERE ingredient_id = ?");
        $stmt->bind_param("di", $quantity, $id);

        if (!$stmt->execute() || $stmt->affected_rows === 0 && $stmt->errno) {
            http_response_code(500);
            echo json_encode(["success" => false, "message" => "Could not update stock."]);
            exit;
        }

        echo json_encode(["success" => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(["success" => false, "message" => "Invalid action."]);
    exit;
}

$result = $conn->query("SELECT * FROM ingredients ORDER BY ingredient_id ASC");
$ingredients = [];
$stats = ["total" => 0, "in" => 0, "low" => 0, "out" => 0];

while ($row = $result->fetch_assoc()) {
    $row["status"] = getStockStatus((float)$row["quantity"], (float)$row["minimum_quantity"]);
    $ingredients[] = $row;
    $stats["total"]++;
    $stats[$row["status"]]++;
}

echo json_encode([
    "success" => true,
    "stats" => $stats,
    "ingredients" => $ingredients
]);

$conn->close();
?>
