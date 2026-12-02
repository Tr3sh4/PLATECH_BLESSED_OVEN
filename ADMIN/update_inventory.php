<?php
header('Content-Type: application/json'); // Indicate JSON response

// Database connection details (same as in your AdminInventory.php)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get data from the POST request
    $id = $_POST['id'] ?? null;
    $quantity_stocks = $_POST['quantity_stocks'] ?? null;
    $price = $_POST['price'] ?? null; // Get the price

    // Basic validation
    if ($id === null || $quantity_stocks === null || $price === null) {
        echo json_encode(['success' => false, 'message' => 'Missing required data for update.']);
        $conn->close();
        exit();
    }

    // Validate data types and values
    $id = (int)$id; // Ensure ID is an integer
    $quantity_stocks = (int)$quantity_stocks; // Ensure quantity is an integer
    $price = (float)$price; // Ensure price is a float

    if ($id <= 0) {
         echo json_encode(['success' => false, 'message' => 'Invalid item ID.']);
         $conn->close();
         exit();
    }
    if ($quantity_stocks < 0) {
        echo json_encode(['success' => false, 'message' => 'Quantity Stocks cannot be negative.']);
        $conn->close();
        exit();
    }
     if ($price < 0) {
         echo json_encode(['success' => false, 'message' => 'Price cannot be negative.']);
         $conn->close();
         exit();
     }


    // Prepare and execute the update statement
    // Update quantity_stocks AND price
    $stmt = $conn->prepare("UPDATE inventory SET quantity_stocks = ?, price = ? WHERE id = ?");
    $stmt->bind_param("idi", $quantity_stocks, $price, $id); // 'i' for integer, 'd' for double/float

    if ($stmt->execute()) {
        // Check if any rows were actually affected
        if ($stmt->affected_rows > 0) {
            echo json_encode(['success' => true, 'message' => 'Inventory item updated successfully.']);
        } else {
            // This might happen if the ID doesn't exist or the values didn't change
            echo json_encode(['success' => false, 'message' => 'No changes made or item not found.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Error updating inventory item: ' . $stmt->error]);
    }

    $stmt->close();

} else {
    // Handle non-POST requests
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
}

$conn->close();
?>