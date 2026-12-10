
<?php
header("Content-Type: application/json");

require_once "db.php";

$sql = "SELECT 
            p.product_id,
            p.product_name,
            p.description,
            p.price,
            p.image,
            p.availability,
            c.category_name
        FROM products p
        LEFT JOIN categories c
        ON p.category_id = c.category_id
        WHERE p.availability = 1";

$result = $conn->query($sql);

$products = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

echo json_encode($products);

$conn->close();
?>
