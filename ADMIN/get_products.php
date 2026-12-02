<?php
// Database connection details (adjust as needed)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}

$products = [];

// Fetch categories and products (assuming you have 'categories' and 'products' tables)
// Adjust the SQL query based on your actual database schema
$sql = "SELECT c.category_name, p.product_id, p.product_name, p.price
        FROM categories c
        JOIN products p ON c.category_id = p.category_id
        ORDER BY c.category_name, p.product_name";

$result = $conn->query($sql);

if ($result) {
    while($row = $result->fetch_assoc()) {
        $category = $row['category_name'];
        if (!isset($products[$category])) {
            $products[$category] = [];
        }
        $products[$category][] = [
            'id' => $row['product_id'],
            'name' => $row['product_name'],
            'price' => $row['price']
        ];
    }
} else {
    error_log("Error fetching products: " . $conn->error);
    echo json_encode(["error" => "Error fetching products: " . $conn->error]);
    $conn->close();
    exit();
}

$conn->close();

header('Content-Type: application/json');
echo json_encode($products);
?>