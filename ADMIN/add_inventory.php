<?php
// add_inventory.php

// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection failed: " . $conn->connect_error);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Database connection error.']);
    exit();
}

// Check if the request method is POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get POST data and sanitize
    $product_id = $conn->real_escape_string($_POST['product_id'] ?? '');
    $product_name = $conn->real_escape_string($_POST['product_name'] ?? '');
    $category = $conn->real_escape_string($_POST['category'] ?? '');
    // Use floatval for price and intval for quantity to ensure correct types
    $price = floatval($_POST['price'] ?? 0);
    $quantity_stocks = intval($_POST['quantity_stocks'] ?? 0);

    // Basic validation (more comprehensive validation should be done client-side as well)
    if (empty($product_id) || empty($product_name) || empty($category) || $price < 0 || $quantity_stocks < 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid input data. Please fill all required fields with valid values.']);
        $conn->close();
        exit();
    }

    // Check if product_id already exists (optional but recommended for uniqueness)
    $check_sql = "SELECT id FROM inventory WHERE product_id = ?";
    $stmt_check = $conn->prepare($check_sql);
    $stmt_check->bind_param("s", $product_id);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Product ID already exists.']);
        $stmt_check->close();
        $conn->close();
        exit();
    }
    $stmt_check->close();


    // Prepare and bind SQL statement for insertion
    $sql = "INSERT INTO inventory (product_id, product_name, category, price, quantity_stocks) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
         error_log("Prepare failed: " . $conn->error);
         header('Content-Type: application/json');
         echo json_encode(['success' => false, 'message' => 'Database error preparing insert statement.']);
         $conn->close();
         exit();
    }

    // Bind parameters: s=string, d=double (for float), i=integer
    $stmt->bind_param("sssid", $product_id, $product_name, $category, $price, $quantity_stocks);

    // Execute the statement
    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Item added successfully!']);
    } else {
        error_log("Execute failed: " . $stmt->error);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error adding item: ' . $stmt->error]);
    }

    $stmt->close();

} else {
    // Not a POST request
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}

$conn->close();
?>