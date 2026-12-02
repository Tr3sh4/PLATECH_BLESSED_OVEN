<?php
// get_inventory.php

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log the error instead of exposing it directly in production
    error_log("Database Connection failed: " . $conn->connect_error);
    // Return a more generic error to the client
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit();
}

// Fetch all inventory items
$sql = "SELECT id, product_id, product_name, category, price, quantity_stocks FROM inventory ORDER BY product_name ASC"; // Order by name or ID
$result = $conn->query($sql);

$inventoryItems = [];

if ($result) {
    if ($result->num_rows > 0) {
        // Fetch rows and add to array
        while ($row = $result->fetch_assoc()) {
            // Ensure numeric values are treated as numbers
            $row['id'] = (int)$row['id'];
            $row['price'] = (float)$row['price'];
            $row['quantity_stocks'] = (int)$row['quantity_stocks'];
            $inventoryItems[] = $row;
        }
    }
    // No rows means empty inventory, which is not an error
    header('Content-Type: application/json');
    echo json_encode($inventoryItems);

} else {
    // Handle query error
    error_log("Error fetching inventory: " . $conn->error);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error fetching inventory data.']);
}

$conn->close();
?>