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
    error_log("Database Connection failed for get_orders_data: " . $conn->connect_error);
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit();
}

try {
    // --- Data Fetching Logic for the main table (from 'order_items' table) ---
    $sql_main_orders = "SELECT
                            oi.transaction_number,
                            oi.name,
                            DATE(oi.create_at) AS transaction_date_only,
                            oi.gcash_reference_number,
                            oi.phone,
                            oi.address,
                            oi.delivery_date,
                            oi.delivery_time
                        FROM
                            order_items oi
                        GROUP BY
                            oi.transaction_number, oi.name, DATE(oi.create_at), oi.gcash_reference_number, oi.phone, oi.address, oi.delivery_date, oi.delivery_time
                        ORDER BY
                            CASE
                                WHEN oi.transaction_number IN ('2505001', '2505002') THEN 0
                                ELSE 1
                            END,
                            CASE
                                 WHEN oi.transaction_number = '2505001' THEN 0
                                 WHEN oi.transaction_number = '2505002' THEN 1
                                 ELSE 2
                            END,
                            CAST(oi.transaction_number AS UNSIGNED) ASC,
                            oi.create_at DESC";

    $result_main_orders = $conn->query($sql_main_orders);

    $orders = [];

    if ($result_main_orders) {
        if ($result_main_orders->num_rows > 0) {
            while($row = $result_main_orders->fetch_assoc()) {
                // Fetch total amount for each transaction number from the 'order_items' table
                $sql_total_amount = "SELECT SUM(total_amount) AS total_order_amount FROM order_items WHERE transaction_number = ?";
                $stmt_total = $conn->prepare($sql_total_amount);
                 if ($stmt_total === false) {
                    throw new Exception("Prepare total amount failed: " . $conn->error);
                 }
                $stmt_total->bind_param("s", $row['transaction_number']);
                if (!$stmt_total->execute()) {
                     throw new Exception("Execute total amount failed: " . $stmt_total->error);
                }
                $result_total = $stmt_total->get_result();
                $total_row = $result_total->fetch_assoc();
                $row['total_order_amount'] = $total_row['total_order_amount'] ?? 0;
                $stmt_total->close();

                $row['total_order_amount_formatted'] = '₱' . number_format($row['total_order_amount'], 2);
                $row['transaction_date_formatted'] = $row['transaction_date_only'] ? date("m/d/Y", strtotime($row['transaction_date_only'])) : 'N/A';
                $row['total_order_amount_raw'] = $row['total_order_amount'];
                $orders[] = $row;
            }
        }
    } else {
        throw new Exception("Error fetching main orders: " . $conn->error);
    }

    // --- Data Fetching Logic for individual order items ---
    $sql_all_items = "SELECT id, transaction_number, category, product, quantity, price FROM order_items ORDER BY create_at ASC";
    $result_all_items = $conn->query($sql_all_items);

    $all_order_items = [];

    if ($result_all_items) {
        if ($result_all_items->num_rows > 0) {
            while($item_row = $result_all_items->fetch_assoc()) {
                $transaction_number = $item_row['transaction_number'];
                if (!isset($all_order_items[$transaction_number])) {
                    $all_order_items[$transaction_number] = [];
                }
                $all_order_items[$transaction_number][] = $item_row;
            }
        }
    } else {
        throw new Exception("Error fetching all order items: " . $conn->error);
    }

    // Return success response with data
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'all_order_items' => $all_order_items
    ]);

} catch (Exception $e) {
    // Handle errors during fetching
    error_log("Error in get_orders_data: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to fetch order data: ' . $e->getMessage()]);
}


$conn->close();
?>