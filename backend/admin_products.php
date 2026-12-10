
<?php
header("Content-Type: application/json");
require_once "db.php";

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $result = $conn->query("
            SELECT p.product_id, p.product_name, p.price,
                   p.availability, p.category_id, c.category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            ORDER BY p.product_id ASC
        ");

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }

        $categoriesResult = $conn->query("
            SELECT category_id, category_name FROM categories
        ");

        $categories = [];
        while ($row = $categoriesResult->fetch_assoc()) {
            $categories[] = $row;
        }

        echo json_encode([
            "success" => true,
            "products" => $products,
            "categories" => $categories
        ]);
    } elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
        $data = json_decode(file_get_contents("php://input"), true);

        $name = trim($data["name"] ?? "");
        $price = $data["price"] ?? 0;
        $categoryId = $data["category_id"] ?? 0;

        if ($name === "" || !is_numeric($price) || $price <= 0 || !$categoryId) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Enter valid drink details."]);
            exit;
        }

        $stmt = $conn->prepare("
            INSERT INTO products
            (product_name, description, price, image, category_id, availability)
            VALUES (?, '', ?, '', ?, 1)
        ");
        $stmt->bind_param("sdi", $name, $price, $categoryId);
        $stmt->execute();

        echo json_encode([
            "success" => true,
            "message" => "Drink added successfully!"
        ]);

        $stmt->close();
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}

$conn->close();
?>
