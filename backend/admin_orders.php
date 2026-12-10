
<?php
header("Content-Type: application/json");
require_once "db.php";

try {
    $total = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc()["total"];

    $pending = $conn->query("
        SELECT COUNT(*) AS total FROM orders
        WHERE order_status IN ('pending', 'confirmed')
    ")->fetch_assoc()["total"];

    $preparing = $conn->query("
        SELECT COUNT(*) AS total FROM orders
        WHERE order_status IN ('preparing', 'ready')
    ")->fetch_assoc()["total"];

    $completed = $conn->query("
        SELECT COUNT(*) AS total FROM orders
        WHERE order_status = 'completed'
    ")->fetch_assoc()["total"];

    $result = $conn->query("
        SELECT
            o.order_id,
            COALESCE(NULLIF(o.customer_name, ''), u.name, 'Guest') AS customer_name,
            o.total_amount,
            o.order_status,
            DATE_FORMAT(o.order_date, '%h:%i %p') AS order_time,
            GROUP_CONCAT(
                CONCAT(p.product_name, ' ×', oi.quantity)
                SEPARATOR ', '
            ) AS items
        FROM orders o
        LEFT JOIN users u ON o.user_id = u.user_id
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
    ");

    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }

    echo json_encode([
        "success" => true,
        "stats" => [
            "total" => $total,
            "pending" => $pending,
            "preparing" => $preparing,
            "completed" => $completed
        ],
        "orders" => $orders
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>

