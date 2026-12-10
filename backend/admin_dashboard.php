
<?php
header("Content-Type: application/json");
require_once "db.php";

try {

    // TODAY'S REVENUE
    $revenueQuery = $conn->query("
        SELECT COALESCE(SUM(total_amount), 0) AS revenue
        FROM orders
        WHERE DATE(order_date) = CURDATE()
        AND order_status != 'cancelled'
    ");

    // TODAY'S ORDERS
    $ordersQuery = $conn->query("
        SELECT COUNT(*) AS total
        FROM orders
        WHERE DATE(order_date) = CURDATE()
    ");

    // TODAY'S RESERVATIONS
    $reservationsQuery = $conn->query("
        SELECT COUNT(*) AS total
        FROM reservations
        WHERE reservation_date = CURDATE()
    ");

    // AVAILABLE DRINKS
    $productsQuery = $conn->query("
        SELECT COUNT(*) AS total
        FROM products
        WHERE availability = 1
    ");

    // RECENT ORDERS
    $recentQuery = $conn->query("
        SELECT
            o.order_id,
            o.customer_name,
            o.total_amount,
            o.order_status,
            GROUP_CONCAT(p.product_name SEPARATOR ', ') AS drinks
        FROM orders o
        LEFT JOIN order_items oi ON o.order_id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.product_id
        GROUP BY o.order_id
        ORDER BY o.order_date DESC
        LIMIT 5
    ");

    // POPULAR DRINKS
    $popularQuery = $conn->query("
        SELECT
            p.product_name,
            SUM(oi.quantity) AS total_sold
        FROM order_items oi
        JOIN products p ON oi.product_id = p.product_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE o.order_status != 'cancelled'
        GROUP BY p.product_id, p.product_name
        ORDER BY total_sold DESC
        LIMIT 4
    ");

    $recentOrders = [];
    while ($row = $recentQuery->fetch_assoc()) {
        $recentOrders[] = $row;
    }

    $popularDrinks = [];
    while ($row = $popularQuery->fetch_assoc()) {
        $popularDrinks[] = $row;
    }

    echo json_encode([
        "success" => true,
        "stats" => [
            "revenue" => $revenueQuery->fetch_assoc()["revenue"],
            "orders" => $ordersQuery->fetch_assoc()["total"],
            "reservations" => $reservationsQuery->fetch_assoc()["total"],
            "products" => $productsQuery->fetch_assoc()["total"]
        ],
        "recentOrders" => $recentOrders,
        "popularDrinks" => $popularDrinks
    ]);

} catch (Exception $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
