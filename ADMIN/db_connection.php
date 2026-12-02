<?php
// db_connection.php
$servername = "localhost";
$username = "your_db_username"; // Replace with your DB username
$password = "your_db_password"; // Replace with your DB password
$dbname = "your_database_name"; // Replace with your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set character set to utf8mb4 for better character support
$conn->set_charset("utf8mb4");

// Optional: Start session here if you need session management (e.g., for login)
// session_start();

?>