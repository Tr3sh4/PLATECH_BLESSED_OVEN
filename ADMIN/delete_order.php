<?php
// delete_order.php

header('Content-Type: application/json'); // Indicate that the response is JSON

require_once('db_connection.php'); // Include your database connection file

$response = ['success' => false, 'message' => 'Invalid request'];

// Check if the request method is POST and transaction_number is set
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['transaction_number'])) {
    $transaction_number = $_POST['transaction_number'];

    // Basic validation
    if (empty($transaction_number)) {
        $response['message'] = 'Transaction number is missing.';
        echo json_encode($response);
        exit;
    }

    // Use prepared statements to prevent SQL injection

    // Start a transaction (optional but recommended for multi-step deletions)
    $conn->begin_transaction();

    $delete_successful = true;

    // Delete from order_items table first (due to foreign key constraint)
    $sql_delete_items = "DELETE FROM order_items WHERE transaction_number = ?";
    $stmt_items = $conn->prepare($sql_delete_items);

    if ($stmt_items === false) {
         $response['message'] = 'Prepare statement failed for items: ' . $conn->error;
         $delete_successful = false;
    } else {
        $stmt_items->bind_param("s", $transaction_number); // 's' for string
        if (!$stmt_items->execute()) {
            $response['message'] = 'Error deleting order items: ' . $stmt_items->error;
            $delete_successful = false;
        }
         $stmt_items->close();
    }


    // If item deletion was successful (or if there were no items) proceed to delete the main order record
    if ($delete_successful) {
        // Now delete from the main orders table (or the table holding customer/order summary info)
        // Replace 'orders' with the actual name of your main orders table if it's different
        $sql_delete_order = "DELETE FROM orders WHERE transaction_number = ?"; // <<< Adjust table name if needed
        $stmt_order = $conn->prepare($sql_delete_order);

         if ($stmt_order === false) {
             $response['message'] = 'Prepare statement failed for order: ' . $conn->error;
             $delete_successful = false;
         } else {
            $stmt_order->bind_param("s", $transaction_number); // 's' for string
            if (!$stmt_order->execute()) {
                $response['message'] = 'Error deleting order: ' . $stmt_order->error;
                $delete_successful = false;
            }
             $stmt_order->close();
         }
    }

    // Commit or rollback the transaction
    if ($delete_successful) {
        $conn->commit();
        $response['success'] = true;
        $response['message'] = 'Order and items deleted successfully.';
    } else {
        $conn->rollback(); // Revert changes if any step failed
         // The error message is already set in $response['message']
    }


    $conn->close();

} else {
    $response['message'] = 'Invalid request method or parameters.';
}

echo json_encode($response);
?>