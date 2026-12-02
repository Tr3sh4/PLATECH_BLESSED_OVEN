<?php
// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Set the response header to JSON
header('Content-Type: application/json');

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Get the JSON data from the POST request body
$json_data = file_get_contents('php://input');
$data = json_decode($json_data, true);

// Check if data was received and decoded successfully
if ($data === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data received.']);
    exit();
}

// Extract data
$transaction_number = $data['transaction_number'] ?? null;
$address = $data['address'] ?? null;
$delivery_date = $data['delivery_date'] ?? null;
$delivery_time = $data['delivery_time'] ?? null;
$items_to_save = $data['items_to_save'] ?? []; // Array of item objects
$items_to_delete = $data['items_to_delete'] ?? []; // Array of item IDs

// Basic validation
if (!$transaction_number) {
    echo json_encode(['success' => false, 'message' => 'Transaction number is missing.']);
    exit();
}

// Start a transaction for atomic updates
$conn->begin_transaction();

try {
    // 1. Update the main order details (address, delivery date, delivery time)
    // Assuming these fields are in the `order_items` table and consistent for a transaction number.
    // If they are in a separate `orders` table, adjust this query.
    $sql_update_order = "UPDATE order_items SET address = ?, delivery_date = ?, delivery_time = ? WHERE transaction_number = ?";
    $stmt_update_order = $conn->prepare($sql_update_order);
    $stmt_update_order->bind_param("ssss", $address, $delivery_date, $delivery_time, $transaction_number);
    if (!$stmt_update_order->execute()) {
        throw new Exception("Error updating order details: " . $stmt_update_order->error);
    }
    $stmt_update_order->close();
    error_log("Updated order details for transaction: " . $transaction_number);


    // 2. Process items to delete
    if (!empty($items_to_delete)) {
        // Create a comma-separated string of IDs for the IN clause
        $ids_placeholder = implode(',', array_fill(0, count($items_to_delete), '?'));
        $sql_delete_items = "DELETE FROM order_items WHERE id IN ($ids_placeholder)";
        $stmt_delete_items = $conn->prepare($sql_delete_items);

        // Bind parameters dynamically
        $types = str_repeat('i', count($items_to_delete)); // 'i' for integer IDs
        $bind_params = array_merge([$types], $items_to_delete);
        $refs = [];
        foreach($bind_params as $key => $value) {
            $refs[$key] = &$bind_params[$key];
        }
        call_user_func_array([$stmt_delete_items, 'bind_param'], $refs);

        if (!$stmt_delete_items->execute()) {
             throw new Exception("Error deleting order items: " . $stmt_delete_items->error);
        }
        $stmt_delete_items->close();
        error_log("Deleted items for transaction " . $transaction_number . ": " . implode(',', $items_to_delete));
    }

    // 3. Process items to save (update existing, insert new)
    $sql_insert_item = "INSERT INTO order_items (transaction_number, category, product, quantity, price, total_amount, name, phone, address, delivery_date, delivery_time, gcash_reference_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $sql_update_item = "UPDATE order_items SET category = ?, product = ?, quantity = ?, price = ?, total_amount = ? WHERE id = ?";

    $stmt_insert_item = $conn->prepare($sql_insert_item);
    $stmt_update_item = $conn->prepare($sql_update_item);

    // Fetch current order details (name, phone, gcash_reference_number) for new items
    // Assuming these are consistent across items for the same transaction number
    $sql_fetch_order_details = "SELECT name, phone, gcash_reference_number FROM order_items WHERE transaction_number = ? LIMIT 1";
    $stmt_fetch_details = $conn->prepare($sql_fetch_order_details);
    $stmt_fetch_details->bind_param("s", $transaction_number);
    $stmt_fetch_details->execute();
    $result_details = $stmt_fetch_details->get_result();
    $order_details = $result_details->fetch_assoc();
    $stmt_fetch_details->close();

    $name = $order_details['name'] ?? '';
    $phone = $order_details['phone'] ?? '';
    $gcash_reference_number = $order_details['gcash_reference_number'] ?? '';


    foreach ($items_to_save as $item) {
        $item_id = $item['id'];
        $category = $item['category'];
        $product = $item['product'];
        $quantity = $item['quantity'];
        $price = $item['price'];
        $total_amount = (float)$quantity * (float)$price; // Calculate total for the item

        // Basic validation for item fields
         if (trim($category) === '' || trim($product) === '' || !is_numeric($quantity) || !is_numeric($price) || $quantity < 0 || $price < 0) {
             error_log("Skipping invalid item data for transaction " . $transaction_number . ": " . json_encode($item));
             continue; // Skip this item if data is invalid
         }

        if ($item_id && $item_id !== 'null') { // Update existing item
            $stmt_update_item->bind_param("ssdidi", $category, $product, $quantity, $price, $total_amount, $item_id);
            if (!$stmt_update_item->execute()) {
                throw new Exception("Error updating item ID " . $item_id . ": " . $stmt_update_item->error);
            }
             error_log("Updated item ID " . $item_id);
        } else { // Insert new item
            // For new items, we need the transaction_number and other order details
            $stmt_insert_item->bind_param("sssdidssssss", $transaction_number, $category, $product, $quantity, $price, $total_amount, $name, $phone, $address, $delivery_date, $delivery_time, $gcash_reference_number);
            if (!$stmt_insert_item->execute()) {
                 throw new Exception("Error inserting new item for transaction " . $transaction_number . ": " . $stmt_insert_item->error);
            }
             error_log("Inserted new item for transaction " . $transaction_number);
        }
    }

    $stmt_insert_item->close();
    $stmt_update_item->close();


    // If all operations were successful, commit the transaction
    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Order changes saved successfully.']);

} catch (Exception $e) {
    // If any operation failed, rollback the transaction
    $conn->rollback();
    error_log("Transaction rolled back: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to save order changes: ' . $e->getMessage()]);
}

$conn->close();
?>