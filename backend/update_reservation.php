
<?php

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once "db.php";

    $data = json_decode(file_get_contents("php://input"), true);

    $reservationId = (int)($data["reservation_id"] ?? 0);
    $status = $data["status"] ?? "";

    if ($reservationId <= 0 || !in_array($status, ["confirmed", "cancelled"], true)) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Invalid reservation details."
        ]);
        exit;
    }

    $stmt = $conn->prepare("
        UPDATE reservations
        SET status = ?
        WHERE reservation_id = ?
    ");

    $stmt->bind_param("si", $status, $reservationId);
    $stmt->execute();

    if ($stmt->affected_rows === 0) {
        $check = $conn->prepare("
            SELECT reservation_id
            FROM reservations
            WHERE reservation_id = ?
        ");

        $check->bind_param("i", $reservationId);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            throw new Exception("Reservation not found.");
        }

        $check->close();
    }

    echo json_encode([
        "success" => true,
        "message" => "Reservation updated successfully."
    ]);

    $stmt->close();
    $conn->close();

} catch (Throwable $error) {
    http_response_code(500);
    error_log("Update reservation error: " . $error->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to update reservation."
    ]);
}
?>
