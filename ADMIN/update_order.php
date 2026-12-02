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
    // Log the error but return a generic message to the client
    error_log("Database Connection failed: " . $conn->connect_error);
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit();
}

// Get the raw POST data
$json_data = file_get_contents('php://input');

// Decode the JSON data
$data = json_decode($json_data, true);

// Basic validation of the incoming data structure
if ($data === null || !isset($data['order_details']) || !isset($data['items']) || !isset($data['order_details']['transaction_number'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data received.']);
    $conn->close();
    exit();
}

$transaction_number = $data['order_details']['transaction_number'];
$address = $data['order_details']['address'];
$delivery_date = $data['order_details']['delivery_date'];
$delivery_time = $data['order_details']['delivery_time'];
$items = $data['items'];

// Start a transaction for database integrity
$conn->begin_transaction();

try {
    // --- Step 1: Update Order Details (Address, Date, Time) ---
    // Since order details like address, date, and time are stored redundantly
    // for *each* item in the 'order_items' table according to your schema,
    // we need to update all rows belonging to this transaction number.
    $sql_update_details = "UPDATE order_items SET address = ?, delivery_date = ?, delivery_time = ? WHERE transaction_number = ?";
    $stmt_update_details = $conn->prepare($sql_update_details);
    if ($stmt_update_details === false) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    $stmt_update_details->bind_param("ssss", $address, $delivery_date, $delivery_time, $transaction_number);
    if (!$stmt_update_details->execute()) {
        throw new Exception("Execute failed: " . $stmt_update_details->error);
    }
    $stmt_update_details->close();
    error_log("Updated details for transaction: " . $transaction_number);


    // --- Step 2: Handle Order Items (Update, Insert, Delete) ---

    // Get existing item IDs for this transaction from the database
    $existing_item_ids = [];
    $sql_get_ids = "SELECT id FROM order_items WHERE transaction_number = ?";
    $stmt_get_ids = $conn->prepare($sql_get_ids);
    if ($stmt_get_ids === false) {
         throw new Exception("Prepare failed: " . $conn->error);
    }
    $stmt_get_ids->bind_param("s", $transaction_number);
    if (!$stmt_get_ids->execute()) {
         throw new Exception("Execute failed: " . $stmt_get_ids->error);
    }
    $result_ids = $stmt_get_ids->get_result();
    while ($row = $result_ids->fetch_assoc()) {
        $existing_item_ids[] = $row['id'];
    }
    $stmt_get_ids->close();

    $updated_item_ids_from_payload = []; // Keep track of IDs in the payload (excluding temporary ones)

    foreach ($items as $item) {
        // Basic validation for each item
        if (!isset($item['id']) || !isset($item['category']) || !isset($item['product']) || !isset($item['quantity']) || !isset($item['price'])) {
             throw new Exception("Invalid item data structure.");
        }

        $item_id = $item['id'];
        $category = trim($item['category']);
        $product = trim($item['product']);
        $quantity = (int)$item['quantity'];
        $price = (float)$item['price'];
        $total_amount = $quantity * $price; // Recalculate total amount on backend

        // More robust validation
        if ($product === '' || $quantity <= 0 || $price < 0) {
            throw new Exception("Invalid item data for product: " . htmlspecialchars($product));
        }

        if ($item_id > 0) {
            // This is an existing item - Update it
            $sql_update_item = "UPDATE order_items SET category = ?, product = ?, quantity = ?, price = ?, total_amount = ? WHERE id = ? AND transaction_number = ?";
            $stmt_update_item = $conn->prepare($sql_update_item);
             if ($stmt_update_item === false) {
                throw new Exception("Prepare update item failed: " . $conn->error);
            }
            $stmt_update_item->bind_param("ssdiddi", $category, $product, $quantity, $price, $total_amount, $item_id, $transaction_number);
            if (!$stmt_update_item->execute()) {
                 throw new Exception("Execute update item failed: " . $stmt_update_item->error);
            }
            $stmt_update_item->close();
            $updated_item_ids_from_payload[] = $item_id; // Add to list of IDs that should exist

        } elseif ($item_id <= 0) {
            // This is a new item (has a temporary negative ID) - Insert it
            // We need to fetch or assume other fields like create_at, status etc.
            // For simplicity, we'll copy some values from the first existing item
            // or use defaults. A better approach is to add these fields to the payload
            // if they are needed for new items.
             // Let's assume we need transaction_date and customer info for the new item row.
             // We can fetch it from an existing row for this transaction number.
             $sql_get_existing_info = "SELECT name, gcash_reference_number, phone, create_at FROM order_items WHERE transaction_number = ? LIMIT 1";
             $stmt_get_existing_info = $conn->prepare($sql_get_existing_info);
             if ($stmt_get_existing_info === false) {
                throw new Exception("Prepare get existing info failed: " . $conn->error);
             }
             $stmt_get_existing_info->bind_param("s", $transaction_number);
             if (!$stmt_get_existing_info->execute()) {
                throw new Exception("Execute get existing info failed: " . $stmt_get_existing_info->error);
             }
             $existing_info = $stmt_get_existing_info->get_result()->fetch_assoc();
             $stmt_get_existing_info->close();

             $name = $existing_info['name'] ?? 'N/A'; // Use existing name or default
             $gcash_reference_number = $existing_info['gcash_reference_number'] ?? 'N/A'; // Use existing or default
             $phone = $existing_info['phone'] ?? 'N/A'; // Use existing or default
             // Keep the original create_at or use current time
             $create_at = $existing_info['create_at'] ?? date('Y-m-d H:i:s'); // Use existing or current


            $sql_insert_item = "INSERT INTO order_items (transaction_number, name, gcash_reference_number, phone, address, delivery_date, delivery_time, category, product, quantity, price, total_amount, create_at)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert_item = $conn->prepare($sql_insert_item);
             if ($stmt_insert_item === false) {
                throw new Exception("Prepare insert item failed: " . $conn->error);
            }
            $stmt_insert_item->bind_param("ssssssssiddss",
                $transaction_number,
                $name, // Assuming name is the same for all items in a transaction
                $gcash_reference_number, // Assuming gcash ref is the same
                $phone, // Assuming phone is the same
                $address, // Use the updated address
                $delivery_date, // Use the updated date
                $delivery_time, // Use the updated time
                $category,
                $product,
                $quantity,
                $price,
                $total_amount,
                $create_at // Use existing or current time
            );
            if (!$stmt_insert_item->execute()) {
                 throw new Exception("Execute insert item failed: " . $stmt_insert_item->error);
            }
            $stmt_insert_item->close();
            // Note: We don't add new item IDs (which are temporary negative) to updated_item_ids_from_payload
            // because they don't exist in the original $existing_item_ids list to be compared against for deletion.
        }
    }

    // --- Step 3: Delete items that were removed in the frontend ---
    // Any existing item ID that was NOT included in the payload's updated_item_ids_from_payload list
    // should be deleted from the database.
    $item_ids_to_delete = array_diff($existing_item_ids, $updated_item_ids_from_payload);

    if (!empty($item_ids_to_delete)) {
        // Create a comma-separated string of IDs for the IN clause
        $ids_string = implode(',', array_fill(0, count($item_ids_to_delete), '?'));
        $sql_delete_items = "DELETE FROM order_items WHERE id IN ($ids_string) AND transaction_number = ?";
        $stmt_delete_items = $conn->prepare($sql_delete_items);
         if ($stmt_delete_items === false) {
            throw new Exception("Prepare delete items failed: " . $conn->error);
        }

        // Bind parameters: 'i' for each ID + 's' for transaction_number
        $types = str_repeat('i', count($item_ids_to_delete)) . 's';
        $bind_params = array_merge($item_ids_to_delete, [$transaction_number]);

        // We need to pass parameters by reference for bind_param
        $refs = [];
        foreach ($bind_params as $key => $value) {
            $refs[$key] = &$bind_params[$key];
        }
        call_user_func_array([$stmt_delete_items, 'bind_param'], array_merge([$types], $refs));

        if (!$stmt_delete_items->execute()) {
             throw new Exception("Execute delete items failed: " . $stmt_delete_items->error);
        }
        $stmt_delete_items->close();
        error_log("Deleted items with IDs: " . implode(', ', $item_ids_to_delete) . " for transaction " . $transaction_number);
    }

    // If all operations were successful, commit the transaction
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Order updated successfully.']);

} catch (Exception $e) {
    // An error occurred, rollback the transaction
    $conn->rollback();
    error_log("Transaction failed for order " . $transaction_number . ": " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update order: ' . $e->getMessage()]);
}

$conn->close();
?>