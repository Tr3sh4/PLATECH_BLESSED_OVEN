<?php
header('Content-Type: application/json');

// Database connection details (same as AdminOrders.php)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Get the transaction number from the GET request
$transaction_number = $_GET['transaction_number'] ?? null;

if ($transaction_number === null) {
    echo json_encode(['success' => false, 'message' => 'Transaction number is missing.']);
    exit();
}

// Fetch order items for the given transaction number
$sql = "SELECT id, category, product, quantity, price FROM order_items WHERE transaction_number = ?";
$stmt = $conn->prepare($sql);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Prepare statement failed: ' . $conn->error]);
    $conn->close();
    exit();
}

$stmt->bind_param("s", $transaction_number);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $items[] = $row;
    }
}

$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'items' => $items]);
?>