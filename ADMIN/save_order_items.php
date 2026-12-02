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

// Get the raw POST data
$json_data = file_get_contents('php://input');
// Decode the JSON data
$data = json_decode($json_data, true);

if ($data === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received.']);
    $conn->close();
    exit();
}

$transaction_number = $conn->real_escape_string($data['transaction_number'] ?? '');
$updated_details = $data['updated_details'] ?? [];
$updated_items = $data['updated_items'] ?? [];
$new_items = $data['new_items'] ?? [];
$deleted_item_ids = $data['deleted_item_ids'] ?? [];

if (empty($transaction_number)) {
     echo json_encode(['success' => false, 'message' => 'Transaction number is missing.']);
     $conn->close();
     exit();
}

// Start a transaction (optional but recommended for multiple database operations)
$conn->begin_transaction();
$success = true;
$message = "Changes saved successfully.";

try {
    // 1. Update main order details (address, delivery date, delivery time)
    if (!empty($updated_details)) {
        $address = $conn->real_escape_string($updated_details['address'] ?? '');
        $delivery_date = $conn->real_escape_string($updated_details['delivery_date'] ?? '');
        $delivery_time = $conn->real_escape_string($updated_details['delivery_time'] ?? '');

        // You might need to update the main orders table OR the order_items table.
        // Since address, delivery date, and time are stored *per item* in your current structure,
        // you'll likely need to update these for ALL items belonging to this transaction number.
        // This is a potential data model issue - these details are usually stored once per order.
        // For now, we'll update all items for that transaction number.
        $sql_update_details = "UPDATE order_items SET address = ?, delivery_date = ?, delivery_time = ? WHERE transaction_number = ?";
        $stmt_details = $conn->prepare($sql_update_details);
        $stmt_details->bind_param("ssss", $address, $delivery_date, $delivery_time, $transaction_number);
        if (!$stmt_details->execute()) {
            $success = false;
            $message = "Error updating order details: " . $stmt_details->error;
            error_log($message); // Log the error
        }
        $stmt_details->close();
    }

    // 2. Update existing order items
    if ($success && !empty($updated_items)) {
        $sql_update_item = "UPDATE order_items SET category = ?, product = ?, quantity = ?, price = ?, total_amount = ? WHERE id = ? AND transaction_number = ?";
        $stmt_item = $conn->prepare($sql_update_item);

        foreach ($updated_items as $item) {
            $item_id = $conn->real_escape_string($item['id'] ?? '');
            $category = $conn->real_escape_string($item['category'] ?? '');
            $product = $conn->real_escape_string($item['product'] ?? '');
            $quantity = intval($item['quantity'] ?? 0);
            $price = floatval($item['price'] ?? 0);
            $total_amount = $quantity * $price;

            if (empty($item_id) || empty($category) || empty($product) || $quantity <= 0 || $price < 0) {
                $success = false;
                $message = "Validation error for item ID " . $item_id;
                error_log($message);
                break; // Stop updating if validation fails
            }

            $stmt_item->bind_param("ssiddss", $category, $product, $quantity, $price, $total_amount, $item_id, $transaction_number);
            if (!$stmt_item->execute()) {
                $success = false;
                $message = "Error updating item ID " . $item_id . ": " . $stmt_item->error;
                 error_log($message);
                break; // Stop updating on error
            }
        }
        $stmt_item->close();
    }

    // 3. Add new order items
    if ($success && !empty($new_items)) {
        $sql_insert_item = "INSERT INTO order_items (transaction_number, name, gcash_reference_number, phone, address, delivery_date, delivery_time, category, product, quantity, price, total_amount, create_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt_insert = $conn->prepare($sql_insert_item);

         // You'll need to fetch the name, gcash_reference_number, phone, address, delivery_date, delivery_time
         // for this transaction number to insert new items correctly.
         // Since you updated these details above, you can use the updated values.
         // However, if no details were updated, you'd need to fetch them from the DB first.
         // Assuming $updated_details contains the values to use for new items:
         $name_for_new = ''; // You might need to fetch this or pass it from JS
         // Fetch name, gcash_reference, phone from an existing item or the main order data
         $sql_fetch_details = "SELECT name, gcash_reference_number, phone, address, delivery_date, delivery_time FROM order_items WHERE transaction_number = ? LIMIT 1";
         $stmt_fetch_details = $conn->prepare($sql_fetch_details);
         $stmt_fetch_details->bind_param("s", $transaction_number);
         $stmt_fetch_details->execute();
         $result_fetch_details = $stmt_fetch_details->get_result();
         $existing_details = $result_fetch_details->fetch_assoc();
         $stmt_fetch_details->close();

         $name_for_new = $existing_details['name'] ?? '';
         $gcash_ref_for_new = $existing_details['gcash_reference_number'] ?? '';
         $phone_for_new = $existing_details['phone'] ?? '';
         // Use potentially updated details for address, date, time
         $address_for_new = $updated_details['address'] ?? ($existing_details['address'] ?? '');
         $delivery_date_for_new = $updated_details['delivery_date'] ?? ($existing_details['delivery_date'] ?? '');
         $delivery_time_for_new = $updated_details['delivery_time'] ?? ($existing_details['delivery_time'] ?? '');


        foreach ($new_items as $item) {
            $category = $conn->real_escape_string($item['category'] ?? '');
            $product = $conn->real_escape_string($item['product'] ?? '');
            $quantity = intval($item['quantity'] ?? 0);
            $price = floatval($item['price'] ?? 0);
            $total_amount = $quantity * $price;

             if (empty($category) || empty($product) || $quantity <= 0 || $price < 0) {
                $success = false;
                $message = "Validation error for new item: " . $product;
                 error_log($message);
                break; // Stop inserting if validation fails
            }

            $stmt_insert->bind_param("ssssssssidds",
                $transaction_number,
                $name_for_new,
                $gcash_ref_for_new,
                $phone_for_new,
                $address_for_new,
                $delivery_date_for_new,
                $delivery_time_for_new,
                $category,
                $product,
                $quantity,
                $price,
                $total_amount
            );
            if (!$stmt_insert->execute()) {
                $success = false;
                $message = "Error adding new item: " . $stmt_insert->error;
                 error_log($message);
                break; // Stop inserting on error
            }
        }
        $stmt_insert->close();
    }

    // 4. Delete order items
    if ($success && !empty($deleted_item_ids)) {
        // Ensure item IDs belong to the current transaction number for security
        $placeholders = implode(',', array_fill(0, count($deleted_item_ids), '?'));
        $sql_delete_item = "DELETE FROM order_items WHERE id IN ($placeholders) AND transaction_number = ?";
        $stmt_delete = $conn->prepare($sql_delete_item);

        // Bind parameters dynamically (all deleted IDs are integers, plus the transaction number string)
        $types = str_repeat('i', count($deleted_item_ids)) . 's';
        $bind_params = [];
        foreach ($deleted_item_ids as $id) {
            $bind_params[] = &$id; // Pass by reference
        }
        $bind_params[] = &$transaction_number; // Add transaction number

        $stmt_delete->bind_param($types, ...$bind_params);

        if (!$stmt_delete->execute()) {
            $success = false;
            $message = "Error deleting items: " . $stmt_delete->error;
             error_log($message);
        }
        $stmt_delete->close();
    }

    // If all operations were successful, commit the transaction
    if ($success) {
        $conn->commit();
    } else {
        // If any operation failed, rollback the transaction
        $conn->rollback();
        $message = $message ?: "An unknown error occurred during save."; // Ensure a message exists
    }

} catch (Exception $e) {
    $conn->rollback();
    $success = false;
    $message = "An exception occurred: " . $e->getMessage();
    error_log($message);
}


$conn->close();

echo json_encode(['success' => $success, 'message' => $message]);

?>