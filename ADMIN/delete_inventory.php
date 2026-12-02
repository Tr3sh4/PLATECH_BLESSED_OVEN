<?php
// delete_inventory.php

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
    // Use intval for id to ensure correct type
    $id = intval($_POST['id'] ?? 0); // The database primary key

    // Basic validation
    if ($id <= 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid item ID for deletion.']);
        $conn->close();
        exit();
    }

    // Prepare and bind SQL statement for deletion
    $sql = "DELETE FROM inventory WHERE id = ?";
    $stmt = $conn->prepare($sql);

     if ($stmt === false) {
         error_log("Prepare failed: " . $conn->error);
         header('Content-Type: application/json');
         echo json_encode(['success' => false, 'message' => 'Database error preparing delete statement.']);
         $conn->close();
         exit();
    }

    // Bind parameters: i=integer
    $stmt->bind_param("i", $id);

    // Execute the statement
    if ($stmt->execute()) {
        // Check if any row was actually deleted
        if ($stmt->affected_rows > 0) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Item deleted successfully!']);
        } else {
            // This might happen if the ID doesn't exist
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'No item found with the specified ID.']);
        }
    } else {
        error_log("Execute failed: " . $stmt->error);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error deleting item: ' . $stmt->error]);
    }

    $stmt->close();

} else {
    // Not a POST request
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}

$conn->close();
?>