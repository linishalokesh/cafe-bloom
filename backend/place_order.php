
<?php
header("Content-Type: application/json");

require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);

if (!$data || empty($data["cart"])) {
    echo json_encode([
        "success" => false,
        "message" => "Your cart is empty."
    ]);
    exit;
}

$name = trim($data["customer_name"] ?? "");
$email = trim($data["customer_email"] ?? "");
$phone = trim($data["customer_phone"] ?? "");
$address = trim($data["delivery_address"] ?? "");
$payment = $data["payment_method"] ?? "";

if (
    $name === "" || $email === "" || $phone === "" ||
    $address === "" ||
    !in_array($payment, ["Cash on Delivery", "UPI"])
) {
    echo json_encode([
        "success" => false,
        "message" => "Please enter valid checkout details."
    ]);
    exit;
}

$quantities = [];

foreach ($data["cart"] as $item) {
    $productName = trim($item["name"] ?? "");

    if ($productName === "") {
        echo json_encode([
            "success" => false,
            "message" => "Invalid product in cart."
        ]);
        exit;
    }

    $quantities[$productName] = ($quantities[$productName] ?? 0) + 1;
}

try {
    $conn->begin_transaction();

    $products = [];
    $total = 0;

    $findProduct = $conn->prepare(
        "SELECT product_id, price
         FROM products
         WHERE product_name = ? AND availability = 1"
    );

    foreach ($quantities as $productName => $quantity) {
        $findProduct->bind_param("s", $productName);
        $findProduct->execute();

        $result = $findProduct->get_result();
        $product = $result->fetch_assoc();

        if (!$product) {
            throw new Exception("Product unavailable: " . $productName);
        }

        $products[] = [
            "product_id" => $product["product_id"],
            "price" => $product["price"],
            "quantity" => $quantity
        ];

        $total += $product["price"] * $quantity;
    }

    $findProduct->close();

    $orderStatus = "pending";
    $paymentStatus = "pending";

    $insertOrder = $conn->prepare(
        "INSERT INTO orders
        (user_id, total_amount, order_status, payment_method,
         payment_status, customer_name, customer_email,
         customer_phone, delivery_address)
        VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $insertOrder->bind_param(
        "dsssssss",
        $total,
        $orderStatus,
        $payment,
        $paymentStatus,
        $name,
        $email,
        $phone,
        $address
    );

    $insertOrder->execute();

    $orderId = $conn->insert_id;
    $insertOrder->close();

    $insertItem = $conn->prepare(
        "INSERT INTO order_items
        (order_id, product_id, quantity, price)
        VALUES (?, ?, ?, ?)"
    );

    foreach ($products as $product) {
        $productId = $product["product_id"];
        $quantity = $product["quantity"];
        $price = $product["price"];

        $insertItem->bind_param(
            "iiid",
            $orderId,
            $productId,
            $quantity,
            $price
        );

        $insertItem->execute();
    }

    $insertItem->close();

    $conn->commit();

    echo json_encode([
        "success" => true,
        "message" => "Your order has been placed successfully!",
        "order_id" => $orderId,
        "total_amount" => $total
    ]);

} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}

$conn->close();
?>
