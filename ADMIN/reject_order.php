<?php
// reject_order.php - Deletes order from 'orders' table

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Check if transaction_number is received
if (!isset($_POST['transaction_number'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Transaction number not provided.']);
    $conn->close();
    exit();
}

$transaction_number = $_POST['transaction_number'];

// Sanitize the input (basic example, enhance for production)
$transaction_number = $conn->real_escape_string($transaction_number);

// Delete the order(s) with this transaction number from the 'orders' table
$sql = "DELETE FROM orders WHERE transaction_number = ?";

$stmt = $conn->prepare($sql);

if ($stmt === false) {
     http_response_code(500);
     echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
     $conn->close();
     exit();
}

$stmt->bind_param("s", $transaction_number);

if ($stmt->execute()) {
     if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'Order rejected and deleted.']);
     } else {
        // No rows affected might mean the transaction number wasn't found
        echo json_encode(['success' => false, 'message' => 'Order not found or already deleted.']);
     }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>