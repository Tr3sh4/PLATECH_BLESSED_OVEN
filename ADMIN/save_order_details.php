<?php
// save_order_details.php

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

// Check if data is valid
if ($data === null || !isset($data['transaction_number']) || !isset($data['items'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input data.']);
    exit();
}

$transaction_number = $data['transaction_number'];
$items = $data['items'];

// Start a transaction for atomic operations
$conn->begin_transaction();
$success = true;
$message = 'Changes saved successfully.';

try {
    foreach ($items as $item) {
        $itemId = $item['id'];
        $status = $item['status']; // 'new', 'updated', or 'deleted'

        if ($status === 'deleted') {
            // Delete existing item
            if ($itemId !== null) { // Only delete if it has an ID
                $stmt = $conn->prepare("DELETE FROM order_items WHERE id = ?");
                $stmt->bind_param("i", $itemId);
                if (!$stmt->execute()) {
                    $success = false;
                    $message = 'Error deleting item ID ' . $itemId . ': ' . $stmt->error;
                    break; // Exit loop on error
                }
                 $stmt->close();
            }
            // If status is 'deleted' and id is null ('new' item marked for deletion), do nothing (it was already handled in JS)

        } elseif ($status === 'new') {
            // Add new item
            $category = $item['category'];
            $product = $item['product'];
            $quantity = $item['quantity'];
            $price = $item['price'];
             // Calculate total_amount for the new item
            $total_amount = $quantity * $price;

            $stmt = $conn->prepare("INSERT INTO order_items (transaction_number, category, product, quantity, price, total_amount, name, gcash_reference_number, phone, address, delivery_date, delivery_time)
                                     VALUES (?, ?, ?, ?, ?, ?, (SELECT name FROM order_items WHERE transaction_number = ? LIMIT 1),
                                             (SELECT gcash_reference_number FROM order_items WHERE transaction_number = ? LIMIT 1),
                                             (SELECT phone FROM order_items WHERE transaction_number = ? LIMIT 1),
                                             (SELECT address FROM order_items WHERE transaction_number = ? LIMIT 1),
                                             (SELECT delivery_date FROM order_items WHERE transaction_number = ? LIMIT 1),
                                             (SELECT delivery_time FROM order_items WHERE transaction_number = ? LIMIT 1))");
            // We need to fetch the customer/delivery details from an existing row for this transaction number
            // This assumes that name, gcash_reference_number, phone, address, delivery_date, and delivery_time
            // are the same for all items within a single transaction.
            $stmt->bind_param("sssddsssssss", $transaction_number, $category, $product, $quantity, $price, $total_amount,
                                              $transaction_number, $transaction_number, $transaction_number,
                                              $transaction_number, $transaction_number, $transaction_number);

            if (!$stmt->execute()) {
                $success = false;
                $message = 'Error adding new item: ' . $stmt->error;
                break; // Exit loop on error
            }
             $stmt->close();

        } elseif ($status === 'updated') {
            // Update existing item
            if ($itemId !== null) {
                $category = $item['category'];
                $product = $item['product'];
                $quantity = $item['quantity'];
                $price = $item['price'];
                 // Recalculate total_amount for the updated item
                $total_amount = $quantity * $price;

                $stmt = $conn->prepare("UPDATE order_items SET category = ?, product = ?, quantity = ?, price = ?, total_amount = ? WHERE id = ?");
                $stmt->bind_param("sssddi", $category, $product, $quantity, $price, $total_amount, $itemId);
                if (!$stmt->execute()) {
                    $success = false;
                    $message = 'Error updating item ID ' . $itemId . ': ' . $stmt->error;
                    break; // Exit loop on error
                }
                 $stmt->close();
            }
        }
    }

    if ($success) {
        // Commit the transaction
        $conn->commit();

        // Optional: Recalculate and return the new total amount for the transaction
         $sql_new_total = "SELECT SUM(total_amount) AS new_total FROM order_items WHERE transaction_number = ?";
         $stmt_new_total = $conn->prepare($sql_new_total);
         $stmt_new_total->bind_param("s", $transaction_number);
         $stmt_new_total->execute();
         $result_new_total = $stmt_new_total->get_result();
         $new_total_row = $result_new_total->fetch_assoc();
         $new_total_amount = $new_total_row['new_total'] ?? 0;
         $stmt_new_total->close();

        echo json_encode(['success' => true, 'message' => $message, 'new_total_amount' => $new_total_amount]);

    } else {
        // Rollback the transaction on error
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $message]);
    }

} catch (Exception $e) {
    // Catch any unexpected errors and rollback
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'An unexpected error occurred: ' . $e->getMessage()]);
}


$conn->close();
?>