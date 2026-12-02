<?php
header('Content-Type: application/json');

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection failed for get_single_order_data: " . $conn->connect_error);
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit();
}

// Get transaction number from GET request
$transaction_number = $_GET['transaction_number'] ?? null;

if ($transaction_number === null) {
    echo json_encode(['success' => false, 'message' => 'Transaction number is missing.']);
    $conn->close();
    exit();
}

try {
    // --- Fetch Order Details (one row is enough for details like address, date, time) ---
    $sql_order_details = "SELECT
                            transaction_number,
                            name,
                            address,
                            delivery_date,
                            delivery_time,
                            gcash_reference_number,
                            phone,
                            SUM(total_amount) AS total_order_amount,
                            DATE(create_at) AS transaction_date_only
                          FROM
                            order_items
                          WHERE transaction_number = ?
                          GROUP BY
                            transaction_number, name, address, delivery_date, delivery_time, gcash_reference_number, phone, DATE(create_at)"; // Group by all non-aggregated fields
    $stmt_details = $conn->prepare($sql_order_details);
    if ($stmt_details === false) {
         throw new Exception("Prepare order details failed: " . $conn->error);
    }
    $stmt_details->bind_param("s", $transaction_number);
     if (!$stmt_details->execute()) {
         throw new Exception("Execute order details failed: " . $stmt_details->error);
     }
    $result_details = $stmt_details->get_result();
    $order_details = $result_details->fetch_assoc();
    $stmt_details->close();

    if (!$order_details) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        $conn->close();
        exit();
    }

    // --- Fetch Order Items for this transaction ---
    $sql_items = "SELECT id, category, product, quantity, price FROM order_items WHERE transaction_number = ? ORDER BY create_at ASC";
    $stmt_items = $conn->prepare($sql_items);
     if ($stmt_items === false) {
         throw new Exception("Prepare order items failed: " . $conn->error);
    }
    $stmt_items->bind_param("s", $transaction_number);
     if (!$stmt_items->execute()) {
         throw new Exception("Execute order items failed: " . $stmt_items->error);
     }
    $result_items = $stmt_items->get_result();
    $items = [];
    while ($row = $result_items->fetch_assoc()) {
        $items[] = $row;
    }
    $stmt_items->close();


    // Return success response with data
    echo json_encode([
        'success' => true,
        'order_details' => $order_details,
        'items' => $items
    ]);

} catch (Exception $e) {
    // Handle errors during fetching
    error_log("Error in get_single_order_data for transaction " . $transaction_number . ": " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to fetch order data: ' . $e->getMessage()]);
}

$conn->close();
?>