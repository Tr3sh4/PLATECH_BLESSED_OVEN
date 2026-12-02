<?php
// Set the response content type to JSON
header('Content-Type: application/json');

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven"; // Your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database connection failed: " . $conn->connect_error);
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

// Check if transaction_number is set in the POST request
if (!isset($_POST['transaction_number'])) {
    echo json_encode(['success' => false, 'message' => 'Transaction number not provided.']);
    $conn->close();
    exit();
}

$transactionNumber = $_POST['transaction_number'];
// Get GCash reference number from POST, if provided
$gcashReference = isset($_POST['gcash_reference_number']) ? trim($_POST['gcash_reference_number']) : null;
// Ensure empty string is treated as null if needed, or keep as empty string
if ($gcashReference === '') {
    $gcashReference = null;
}


// Start a transaction - This is crucial for atomicity (all or nothing)
$conn->begin_transaction();
$success = true;
$message = '';

try {
    // 1. Fetch ALL item details from order_items for this transaction number
    // We need product and quantity to update inventory
    $sql_fetch_items = "SELECT
                            id, -- Assuming order_items has an ID per row
                            transaction_number,
                            name,
                            category,
                            product, -- Need this to link to inventory
                            quantity, -- Need this to update inventory
                            price,
                            total_amount, -- This is the item subtotal
                            DATE(create_at) AS transaction_date_only,
                            gcash_reference_number, -- Fetch this as well, though we might use the one from POST
                            phone,
                            address,
                            delivery_date,
                            delivery_time,
                            create_at -- Fetch original creation timestamp
                        FROM
                            order_items
                        WHERE
                            transaction_number = ?";

    $stmt_fetch_items = $conn->prepare($sql_fetch_items);
    if ($stmt_fetch_items === false) {
        throw new Exception('Prepare failed for fetching items: ' . $conn->error);
    }
    $stmt_fetch_items->bind_param("s", $transactionNumber);
    $stmt_fetch_items->execute();
    $result_fetch_items = $stmt_fetch_items->get_result();
    $order_items = $result_fetch_items->fetch_all(MYSQLI_ASSOC); // Fetch all rows as associative array
    $stmt_fetch_items->close();

    if (empty($order_items)) {
        // No items found with this transaction number in order_items
        throw new Exception("Order {$transactionNumber} not found or has no items in pending orders.");
    }

    // Determine the GCash reference number to use (POST data overrides fetched data if provided)
    $finalGcashReference = ($gcashReference !== null) ? $gcashReference : $order_items[0]['gcash_reference_number'];


    // --- NEW STEP: Decrease Inventory Quantities ---
    $sql_update_inventory = "UPDATE inventory SET quantity_stocks = quantity_stocks - ? WHERE product_name = ?";
    $stmt_update_inventory = $conn->prepare($sql_update_inventory);
    if ($stmt_update_inventory === false) {
        throw new Exception('Prepare failed for updating inventory: ' . $conn->error);
    }

    foreach ($order_items as $item) {
        // Ensure quantity is a positive integer
        $quantityToDecrease = intval($item['quantity']);
        $productName = $item['product']; // Assuming 'product' column in order_items matches 'product_name' in inventory

        if ($quantityToDecrease <= 0) {
            // Skip updating inventory if quantity is zero or negative
            error_log("Skipping inventory update for product '{$productName}' with non-positive quantity {$quantityToDecrease} in transaction {$transactionNumber}.");
            continue;
        }

        // Bind quantity (integer) and product_name (string)
        $stmt_update_inventory->bind_param("is", $quantityToDecrease, $productName);

        if (!$stmt_update_inventory->execute()) {
            throw new Exception('Execute failed for updating inventory for product ' . $productName . ': ' . $stmt_update_inventory->error);
        }

        // Optional: Check if the product was found/updated in inventory
        if ($stmt_update_inventory->affected_rows === 0) {
            // This indicates a potential data mismatch - product_name in order_items didn't match any in inventory
            // Depending on requirements, you might want to log this, alert the user, or even roll back.
            error_log("Warning: Inventory update failed for product '{$productName}' (ID: " . ($item['product_id'] ?? 'N/A') . ") in transaction {$transactionNumber}. Product name might not exist in inventory.");
            // For now, we'll log and continue, but you might want to throw an exception here.
            // throw new Exception("Inventory update failed for product '{$productName}'. Product not found in inventory.");
        }
    }
    $stmt_update_inventory->close();
    // --- END NEW STEP ---


    // 3. Insert each fetched item into the remarks_orders table
    // Assuming remarks_orders has columns: transaction_number, name, category, product, quantity, price, total_amount (item subtotal), transaction_date, gcash_reference_number, phone, address, delivery_date, delivery_time, create_at, status
    $sql_insert_remarks = "INSERT INTO remarks_orders (transaction_number, name, category, product, quantity, price, total_amount, transaction_date, gcash_reference_number, phone, address, delivery_date, delivery_time, create_at, status)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'done')"; // Explicitly set status to 'done'

    $stmt_insert = $conn->prepare($sql_insert_remarks);
    if ($stmt_insert === false) {
        throw new Exception('Prepare failed for inserting into remarks_orders: ' . $conn->error);
    }

    foreach ($order_items as $item) {
        // Use data fetched from order_items, but potentially override gcash_reference_number
         // We need to format the total_amount as DECIMAL for insertion
         $itemTotalAmount = floatval($item['total_amount']); // Ensure it's a number

        // Bind parameters for each item row
        // s, s, s, s, i, d, d, s, s, s, s, s, s, s, s (string, string, string, string, integer, double, double, string, string, string, string, string, string, string, string)
        $stmt_insert->bind_param("ssssiddsssssss",
            $item['transaction_number'],
            $item['name'],
            $item['category'],
            $item['product'],
            $item['quantity'],
            $item['price'],
            $itemTotalAmount, // Use item subtotal here
            $item['transaction_date_only'], // Use transaction date from order_items
            $finalGcashReference, // Use the determined GCash ref
            $item['phone'],
            $item['address'],
            $item['delivery_date'],
            $item['delivery_time'],
            $item['create_at'] // Keep original creation timestamp
            // status is hardcoded to 'done' in the SQL query
        );

        if (!$stmt_insert->execute()) {
            throw new Exception('Execute failed for inserting item into remarks_orders: ' . $stmt_insert->error);
        }
    }
    $stmt_insert->close();


    // 4. Delete the corresponding records from the order_items table for this transaction
    $sql_delete_order_items = "DELETE FROM order_items WHERE transaction_number = ?";
    $stmt_delete = $conn->prepare($sql_delete_order_items);
    if ($stmt_delete === false) {
        throw new Exception('Prepare failed for deleting from order_items: ' . $conn->error);
    }
    $stmt_delete->bind_param("s", $transactionNumber);

    if (!$stmt_delete->execute()) {
        throw new Exception('Execute failed for deleting from order_items: ' . $stmt_delete->error);
    }
     // Check if the number of deleted rows matches the number of inserted rows
    if ($stmt_delete->affected_rows != count($order_items)) {
         // This is a warning, not a critical error that should rollback,
         // as the data was successfully moved and inventory was updated. Log it.
         error_log("Warning: Deleted " . $stmt_delete->affected_rows . " rows from order_items, but expected " . count($order_items) . " for transaction {$transactionNumber}.");
    }
    $stmt_delete->close();

    // If all operations were successful (fetch, inventory update, insert remarks, delete order_items), commit the transaction
    $conn->commit();
    $success = true;
    $message = "Order {$transactionNumber} marked as Done. Inventory updated.";
    error_log($message);

} catch (Exception $e) {
    // Rollback the transaction if any operation failed
    $conn->rollback();
    $success = false;
    $message = 'Transaction failed: ' . $e->getMessage();
    error_log("Done Order Transaction Error: " . $e->getMessage());
}

// Close the database connection
$conn->close();

// Return the result as JSON
echo json_encode(['success' => $success, 'message' => $message]);
?>