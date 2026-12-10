
<?php

header("Content-Type: application/json");

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    require_once "db.php";

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        throw new Exception("Invalid reservation information.");
    }

    $name = trim($data["name"] ?? "");
    $email = trim($data["email"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $date = $data["date"] ?? "";
    $time = $data["time"] ?? "";
    $guests = (int)($data["guests"] ?? 0);
    $message = trim($data["message"] ?? "");

    if (
        $name === "" ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $phone === "" ||
        $date === "" ||
        $time === "" ||
        $guests < 1 ||
        $guests > 6
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please fill in all required fields correctly."
        ]);
        exit;
    }

    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

    if (
        !$dateObject ||
        $dateObject->format("Y-m-d") !== $date ||
        $date < date("Y-m-d")
    ) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please select a valid date that is not in the past."
        ]);
        exit;
    }

    $timeObject = DateTime::createFromFormat("!H:i", $time);

    if (!$timeObject || $timeObject->format("H:i") !== $time) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "message" => "Please select a valid time."
        ]);
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO reservations
        (
            user_id,
            customer_name,
            email,
            phone,
            reservation_date,
            reservation_time,
            guests,
            special_request,
            status
        )
        VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->bind_param(
        "sssssis",
        $name,
        $email,
        $phone,
        $date,
        $time,
        $guests,
        $message
    );

    $stmt->execute();

    $reservationId = $stmt->insert_id;

    $stmt->close();
    $conn->close();

    echo json_encode([
        "success" => true,
        "message" => "Reservation submitted successfully!",
        "reservation_id" => $reservationId
    ]);

} catch (Throwable $error) {
    http_response_code(500);

    error_log("Reservation error: " . $error->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Unable to save your reservation. Please try again."
    ]);
}
?>
