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
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    $conn->close();
    exit();
}

// Get and sanitize input data
// Note: We are now expecting more data fields
$transaction_number = isset($_POST['transaction_number']) ? $conn->real_escape_string($_POST['transaction_number']) : null;
$name = isset($_POST['name']) ? $conn->real_escape_string($_POST['name']) : null;
$address = isset($_POST['address']) ? $conn->real_escape_string($_POST['address']) : null;
$delivery_date = isset($_POST['delivery_date']) ? $conn->real_escape_string($_POST['delivery_date']) : null;
$delivery_time = isset($_POST['delivery_time']) ? $conn->real_escape_string($_POST['delivery_time']) : null;
$total_amount = isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : 0; // Cast to float
$gcash_reference_number = isset($_POST['gcash_reference_number']) ? $conn->real_escape_string($_POST['gcash_reference_number']) : null;
$phone = isset($_POST['phone']) ? $conn->real_escape_string($_POST['phone']) : null;


if ($transaction_number === null) {
    echo json_encode(['success' => false, 'message' => 'Transaction number is required.']);
    $conn->close();
    exit();
}

// Check if the transaction number already exists in remarks_orders
$sql_check = "SELECT transaction_number FROM remarks_orders WHERE transaction_number = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("s", $transaction_number);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Transaction number exists, update the existing row
    $stmt_check->close();
    $sql_update = "UPDATE remarks_orders SET
                       status = 'Cancelled', -- Set status to Cancelled
                       name = ?,
                       address = ?,
                       delivery_date = ?,
                       delivery_time = ?,
                       total_amount = ?,
                       gcash_reference_number = ?,
                       phone = ?,
                       update_at = NOW()
                   WHERE transaction_number = ?";

    $stmt_update = $conn->prepare($sql_update);
    if ($stmt_update) {
        $stmt_update->bind_param("ssssdsss", $name, $address, $delivery_date, $delivery_time, $total_amount, $gcash_reference_number, $phone, $transaction_number);
        if ($stmt_update->execute()) {
            if ($stmt_update->affected_rows > 0) {
                echo json_encode(['success' => true, 'message' => 'Order marked as Cancelled and details updated.']);
            } else {
                 echo json_encode(['success' => true, 'message' => 'Order status already Cancelled or no changes needed.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Error updating order status: ' . $stmt_update->error]);
            error_log("Error updating remarks_orders status to Cancelled: " . $stmt_update->error);
        }
        $stmt_update->close();
    } else {
         echo json_encode(['success' => false, 'message' => 'Database prepare error for update: ' . $conn->error]);
         error_log("Database prepare error for update: " . $conn->error);
    }

} else {
    // Transaction number does not exist, insert a new row
     $stmt_check->close();
    $sql_insert = "INSERT INTO remarks_orders (transaction_number, name, address, delivery_date, delivery_time, total_amount, gcash_reference_number, phone, status, create_at)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Cancelled', NOW())"; // Set status to Cancelled

    $stmt_insert = $conn->prepare($sql_insert);
    if ($stmt_insert) {
        $stmt_insert->bind_param("sssssdss", $transaction_number, $name, $address, $delivery_date, $delivery_time, $total_amount, $gcash_reference_number, $phone);
        if ($stmt_insert->execute()) {
            echo json_encode(['success' => true, 'message' => 'Order marked as Cancelled and new remarks entry created.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error creating remarks entry: ' . $stmt_insert->error]);
            error_log("Error inserting into remarks_orders (Cancelled): " . $stmt_insert->error);
        }
        $stmt_insert->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Database prepare error for insert: ' . $conn->error]);
        error_log("Database prepare error for insert: " . $conn->error);
    }
}


// --- Optional: Delete items from order_items after marking as Cancelled ---
// You might want to keep them for history, or move them to another table.
// If you want to delete:
/*
$sql_delete_items = "DELETE FROM order_items WHERE transaction_number = ?";
$stmt_delete_items = $conn->prepare($sql_delete_items);
$stmt_delete_items->bind_param("s", $transaction_number);
if ($stmt_delete_items->execute()) {
    // Items deleted successfully
    // You might want to include this in the success message
} else {
    error_log("Error deleting items from order_items for transaction " . $transaction_number . ": " . $stmt_delete_items->error);
}
$stmt_delete_items->close();
*/

$conn->close();
?>