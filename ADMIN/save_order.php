<?php
// save_order.php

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
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Get the JSON data from the request body
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// Validate the received data structure
if ($data === null || !isset($data['transaction_number']) || !isset($data['items']) || !is_array($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data received.']);
    $conn->close();
    exit();
}

$transaction_number = $conn->real_escape_string($data['transaction_number']);
$items = $data['items'];

$conn->begin_transaction(); // Start a transaction for data integrity

try {
    // Fetch customer and delivery information ONCE for the transaction
    $name = '';
    $gcash_reference_number = '';
    $phone = '';
    $address = '';
    $delivery_date = '';
    $delivery_time = '';

    $sql_original_order_info = "SELECT name, gcash_reference_number, phone, address, delivery_date, delivery_time FROM order_items WHERE transaction_number = ? LIMIT 1";
    $stmt_info = $conn->prepare($sql_original_order_info);
    if (!$stmt_info) {
         throw new Exception("Prepare failed for fetching original info: " . $conn->error);
    }
    $stmt_info->bind_param("s", $transaction_number);
    if (!$stmt_info->execute()) {
        throw new Exception("Execute failed for fetching original info: " . $stmt_info->error);
    }
    $result_info = $stmt_info->get_result();
    $order_info = $result_info->fetch_assoc();
    $stmt_info->close();

    if ($order_info) {
        $name = $conn->real_escape_string($order_info['name']);
        $gcash_reference_number = $conn->real_escape_string($order_info['gcash_reference_number']);
        $phone = $conn->real_escape_string($order_info['phone']);
        $address = $conn->real_escape_string($order_info['address']);
        $delivery_date = $conn->real_escape_string($order_info['delivery_date']);
        $delivery_time = $conn->real_escape_string($order_info['delivery_time']);
    } else {
         // Handle the case where no existing order items are found for the transaction number.
         // This might happen if it's the very first item being added to this transaction number.
         // In a real-world scenario, you might need to handle this differently,
         // perhaps by requiring customer info in the initial save request.
         // For this example, we'll proceed with empty values, which might not be ideal.
         error_log("No existing order info found for transaction: " . $transaction_number);
    }


    foreach ($items as $item) {
        $itemId = isset($item['id']) ? (int)$item['id'] : null;
        $isRemoved = isset($item['_is_removed']) ? (bool)$item['_is_removed'] : false;
        $category = $conn->real_escape_string($item['category'] ?? '');
        $product = $conn->real_escape_string($item['product'] ?? '');
        $quantity = (int)($item['quantity'] ?? 0);
        $price = (float)($item['price'] ?? 0);
        $total_amount = (float)($item['total_amount'] ?? 0); // Use the calculated total from JS

        // You might want to re-calculate total_amount server-side for security
        // $calculated_total_amount = $quantity * $price;
        // if (abs($calculated_total_amount - $total_amount) > 0.01) {
        //     // Handle discrepancy - maybe log or return error
        // }

        if ($itemId !== null) {
            // Existing item
            if ($isRemoved) {
                // Delete the item
                $sql_delete = "DELETE FROM order_items WHERE id = ? AND transaction_number = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                if (!$stmt_delete) {
                     throw new Exception("Prepare failed for delete: " . $conn->error);
                }
                $stmt_delete->bind_param("is", $itemId, $transaction_number);
                if (!$stmt_delete->execute()) {
                    throw new Exception("Execute failed for delete: " . $stmt_delete->error);
                }
                 $stmt_delete->close();
            } else {
                // Update the item
                $sql_update = "UPDATE order_items SET category = ?, product = ?, quantity = ?, price = ?, total_amount = ? WHERE id = ? AND transaction_number = ?";
                $stmt_update = $conn->prepare($sql_update);
                 if (!$stmt_update) {
                     throw new Exception("Prepare failed for update: " . $conn->error);
                 }
                $stmt_update->bind_param("ssiddis", $category, $product, $quantity, $price, $total_amount, $itemId, $transaction_number);
                 if (!$stmt_update->execute()) {
                    throw new Exception("Execute failed for update: " . $stmt_update->error);
                 }
                 $stmt_update->close();
            }
        } else {
            // New item (itemId is null)
             // Use the fetched customer and delivery info
             // Use current timestamp for create_at
             $create_at = date('Y-m-d H:i:s');

            $sql_insert = "INSERT INTO order_items (transaction_number, name, category, product, quantity, price, total_amount, gcash_reference_number, phone, address, delivery_date, delivery_time, create_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
             if (!$stmt_insert) {
                  throw new Exception("Prepare failed for insert: " . $conn->error);
             }
             $stmt_insert->bind_param("ssssiddssssss", $transaction_number, $name, $category, $product, $quantity, $price, $total_amount, $gcash_reference_number, $phone, $address, $delivery_date, $delivery_time, $create_at);

            if (!$stmt_insert->execute()) {
                throw new Exception("Execute failed for insert: " . $stmt_insert->error);
            }
             $stmt_insert->close();
        }
    }

    $conn->commit(); // Commit the transaction if all operations were successful
    echo json_encode(['success' => true, 'message' => 'Order items updated successfully.']);

} catch (Exception $e) {
    $conn->rollback(); // Rollback the transaction on error
    error_log("Transaction failed: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database transaction failed: ' . $e->getMessage()]);
}


$conn->close();
?>