
<?php

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once "db.php";

    $statsQuery = "
        SELECT
            COUNT(*) AS total,
            SUM(
                CASE
                    WHEN reservation_date >= CURDATE()
                    AND status != 'cancelled'
                    THEN 1 ELSE 0
                END
            ) AS upcoming,
            SUM(
                CASE WHEN status = 'confirmed'
                THEN 1 ELSE 0 END
            ) AS confirmed,
            SUM(
                CASE WHEN status = 'pending'
                THEN 1 ELSE 0 END
            ) AS pending
        FROM reservations
    ";

    $statsResult = $conn->query($statsQuery);
    $stats = $statsResult->fetch_assoc();

    $reservationsQuery = "
        SELECT
            reservation_id,
            customer_name,
            email,
            phone,
            DATE_FORMAT(reservation_date, '%d %b %Y') AS booking_date,
            TIME_FORMAT(reservation_time, '%h:%i %p') AS booking_time,
            guests,
            special_request,
            status
        FROM reservations
        ORDER BY reservation_date DESC, reservation_time DESC
    ";

    $result = $conn->query($reservationsQuery);

    $reservations = [];

    while ($row = $result->fetch_assoc()) {
        $reservations[] = $row;
    }

    echo json_encode([
        "success" => true,
        "stats" => [
            "total" => (int)($stats["total"] ?? 0),
            "upcoming" => (int)($stats["upcoming"] ?? 0),
            "confirmed" => (int)($stats["confirmed"] ?? 0),
            "pending" => (int)($stats["pending"] ?? 0)
        ],
        "reservations" => $reservations
    ]);

    $conn->close();

} catch (Throwable $error) {
    http_response_code(500);
    error_log("Admin reservations error: " . $error->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to load reservations."
    ]);
}
?>
