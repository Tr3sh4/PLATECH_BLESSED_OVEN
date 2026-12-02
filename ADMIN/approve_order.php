<?php
// approve_order.php - Moves order items associated with a transaction number from 'orders' to 'order_items'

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

// Check if transaction_number is received via POST
if (!isset($_POST['transaction_number'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'Transaction number not provided.']);
    $conn->close();
    exit();
}

$transaction_number = $_POST['transaction_number'];

// Sanitize the input
$transaction_number = $conn->real_escape_string($transaction_number);

// Start a transaction for atomicity
$conn->begin_transaction();

try {
    // 1. Select the order details from the 'orders' table based on transaction_number
    // Select all columns needed for insertion into order_items, EXCEPT the original 'order_id'
    $sql_select = "SELECT transaction_number, name, category, product, quantity, price, total_amount, downpayment, downpayment_amount, gcash_reference_number, phone, address, delivery_date, delivery_time, create_at
                   FROM orders
                   WHERE transaction_number = ?";
    $stmt_select = $conn->prepare($sql_select);
    if ($stmt_select === false) {
        throw new Exception('Select prepare failed: ' . $conn->error);
    }
    $stmt_select->bind_param("s", $transaction_number);
    $stmt_select->execute();
    $result_select = $stmt_select->get_result();

    if ($result_select->num_rows === 0) {
        // No items found for this transaction number in the 'orders' table
        // This could mean it was already approved or the number is invalid
        throw new Exception('Order with transaction number ' . htmlspecialchars($transaction_number, ENT_QUOTES, 'UTF-8') . ' not found or already processed.');
    }

    $orders_to_move = [];
    while ($row = $result_select->fetch_assoc()) {
        $orders_to_move[] = $row;
    }
    $stmt_select->close();

    // 2. Insert the order details into the 'order_items' table
    // **IMPORTANT:** Adjust the column list and bind_param based on the actual structure of your 'order_items' table.
    // Assuming 'order_items' has an AUTO_INCREMENT primary key (e.g., item_id) and does NOT store the original 'order_id'.
    // Adjust the column list to match your 'order_items' table exactly.
    // Added downpayment and downpayment_amount columns as they were in the select.
    $sql_insert = "INSERT INTO order_items (transaction_number, name, category, product, quantity, price, total_amount, downpayment, downpayment_amount, gcash_reference_number, phone, address, delivery_date, delivery_time, create_at)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"; // 15 columns
    $stmt_insert = $conn->prepare($sql_insert);
    if ($stmt_insert === false) {
        throw new Exception('Insert prepare failed: ' . $conn->error);
    }

    foreach ($orders_to_move as $order) {
        // **IMPORTANT:** Adjust the bind_param types and variables based on the actual structure and types of your 'order_items' table.
        // Assuming:
        // transaction_number VARCHAR
        // name VARCHAR
        // category VARCHAR
        // product VARCHAR
        // quantity DECIMAL/FLOAT
        // price DECIMAL/FLOAT
        // total_amount DECIMAL/FLOAT
        // downpayment DECIMAL/FLOAT
        // downpayment_amount DECIMAL/FLOAT
        // gcash_reference_number VARCHAR
        // phone VARCHAR
        // address VARCHAR
        // delivery_date DATE
        // delivery_time TIME
        // create_at TIMESTAMP

        // Bind parameters for the current item
        // Adjusted bind_param types: s (string), d (decimal/float)
        // Count the columns in your INSERT statement and match the types here.
        $stmt_insert->bind_param("ssssddddsssssss", // 15 types corresponding to 15 columns
                                 $order['transaction_number'], // transaction_number (assuming VARCHAR)
                                 $order['name'],             // name (assuming VARCHAR)
                                 $order['category'],         // category (assuming VARCHAR)
                                 $order['product'],          // product (assuming VARCHAR)
                                 $order['quantity'],         // quantity (assuming DECIMAL/FLOAT)
                                 $order['price'],            // price (assuming DECIMAL/FLOAT)
                                 $order['total_amount'],     // total_amount (assuming DECIMAL/FLOAT)
                                 $order['downpayment'],      // downpayment (assuming DECIMAL/FLOAT)
                                 $order['downpayment_amount'], // downpayment_amount (assuming DECIMAL/FLOAT)
                                 $order['gcash_reference_number'], // gcash_reference_number (assuming VARCHAR)
                                 $order['phone'],            // phone (assuming VARCHAR)
                                 $order['address'],          // address (assuming VARCHAR)
                                 $order['delivery_date'],    // delivery_date (assuming DATE -> string)
                                 $order['delivery_time'],    // delivery_time (assuming TIME -> string)
                                 $order['create_at']         // create_at (assuming TIMESTAMP -> string)
                                 );
        $stmt_insert->execute();
         if ($stmt_insert->errno) {
            throw new Exception('Insert execution failed for item with transaction number ' . $order['transaction_number'] . ': ' . $stmt_insert->error);
        }
    }
    $stmt_insert->close();

    // 3. Delete the order items from the original 'orders' table using the transaction_number
    $sql_delete = "DELETE FROM orders WHERE transaction_number = ?";
    $stmt_delete = $conn->prepare($sql_delete);
    if ($stmt_delete === false) {
        throw new Exception('Delete prepare failed: ' . $conn->error);
    }
    $stmt_delete->bind_param("s", $transaction_number);
    $stmt_delete->execute();
    if ($stmt_delete->errno) {
        throw new Exception('Delete execution failed: ' . $stmt_delete->error);
    }
    $stmt_delete->close();

    // Commit the transaction
    $conn->commit();

    // Send success response
    echo json_encode(['success' => true, 'message' => 'Order ' . htmlspecialchars($transaction_number, ENT_QUOTES, 'UTF-8') . ' moved to order_items.']);

} catch (Exception $e) {
    // Rollback the transaction on error
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    error_log("Move Order Transaction Failed: " . $e->getMessage()); // Log the error
}

$conn->close();
?>