<?php
// Database connection
$host = 'localhost';
$user = 'root';
$password = ''; // Default for XAMPP
$database = 'blessed_oven';

$conn = new mysqli($host, $user, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Fetch Dashboard Data ---

// 1. Total Customers
// Display the last_number from transaction_counters
$sql_total_customers = "SELECT last_number FROM transaction_counters LIMIT 1"; // Assuming there's only one row or you need the first
$result_total_customers = $conn->query($sql_total_customers);
$totalCustomers = 0; // Default value
if ($result_total_customers && $result_total_customers->num_rows > 0) {
    $row = $result_total_customers->fetch_assoc();
    $totalCustomers = $row['last_number'];
} else {
    // Handle the case where the transaction_counters table is empty or the column doesn't exist
    error_log("Could not retrieve last_number from transaction_counters table."); // Log an error
    $totalCustomers = "N/A"; // Display N/A or a placeholder if data isn't found
}


// 2. Total Sales
// Sum of total_amount from remarks_orders
$sql_total_sales = "SELECT SUM(total_amount) AS total_sales FROM remarks_orders";
$result_total_sales = $conn->query($sql_total_sales);
$totalSales = 0;
if ($result_total_sales && $result_total_sales->num_rows > 0) {
    $row = $result_total_sales->fetch_assoc();
    // Handle potential null sum if no sales data
    $totalSales = $row['total_sales'] ?? 0;
}

// 3. TOTAL Unique Orders (This will count each transaction number once)
// Count distinct transaction numbers from remarks_orders
$sql_total_orders = "SELECT COUNT(DISTINCT transaction_number) AS total_unique_orders FROM remarks_orders";
$result_total_orders = $conn->query($sql_total_orders);
$totalOrders = 0; // Initialize
if ($result_total_orders && $result_total_orders->num_rows > 0) {
    $row = $result_total_orders->fetch_assoc();
    $totalOrders = $row['total_unique_orders'];
}

// 5. Cancelled Orders (Keeping this separate to show cancelled orders specifically)
$sql_cancelled_orders = "SELECT COUNT(DISTINCT transaction_number) AS cancelled_orders FROM remarks_orders WHERE status = 'Cancelled'";
$result_cancelled_orders = $conn->query($sql_cancelled_orders);
$cancelledOrders = 0; // Initialize
if ($result_cancelled_orders && $result_cancelled_orders->num_rows > 0) {
    $row = $result_cancelled_orders->fetch_assoc();
    $cancelledOrders = $row['cancelled_orders'];
}

// 6. Total Products
// Count rows in the 'inventory' table
$sql_total_products = "SELECT COUNT(*) AS total_products FROM inventory";
$result_total_products = $conn->query($sql_total_products);
$totalProducts = 0; // Initialize
if ($result_total_products && $result_total_products->num_rows > 0) {
    $row = $result_total_products->fetch_assoc();
    $totalProducts = $row['total_products'];
}


// Close the database connection after fetching data
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Dashboard</title>
    <link rel="stylesheet" href="AdminForm.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Optional: Add some basic styling for the cards if not already in AdminDashboard.css */
        .dashboard-row {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap; /* Allow cards to wrap on smaller screens */
            gap: 10px; /* Space between cards */
        }

        .card-custom {
            background-color: #f5f5f5;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            width: 200px; /* Adjust width as needed */
            text-align: center;
            /* Added styles for card appearance */
            transition: transform 0.3s ease, box-shadow 0.3s ease; /* Add smooth transition on hover */
            margin: 20px auto; /* Center the block and add vertical margin */
        }

        .card-custom:hover {
            transform: translateY(-5px); /* Lift the card slightly on hover */
            box-shadow: 0 4px 10px rgba(0,0,0,0.2); /* Enhance shadow on hover */
        }


        .card-icon {
            color: #000; /* Black color for icons */
        }

        .card-title {
            font-size: 1.1em;
            margin-top: 10px;
            color: #555;
        }

        .card-value {
            font-size: 1.8em;
            font-weight: bold;
            color: #333;
            margin-top: 5px;
        }

        /* Styles for the welcome card */
        .welcome-card {
            background-color: #FBC02D; /* Light background */
            border-radius: 8px;
            padding: 10px 300px; /* More padding */
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 600px; /* Limit width for better readability */
            margin: 20px auto; /* Center the block and add vertical margin */
        }

        .welcome-card .card-title {
            font-size: 2em; /* Larger title */
            font-weight: bold;
            color: #333;
            margin-bottom: 5px; /* Space between title and subtitle */
        }

        .welcome-card .card-subtitle {
            font-size: 1.2em; /* Slightly larger subtitle */
            color: #666;
            margin-top: 0;
        }

        /* Ensure the main content area allows for centering */
        .main-content {
            padding: 20px; /* Add some padding around the content */
        }

        .main-content .text-center {
            text-align: center; /* Ensure outer container is centered */
        }

    </style>
</head>
<body>

<!-- Navbar Section -->
<div class="navbar">
    <img src="Admin-SwiftEnrollLogo.png" alt="Logo" class="logo">
    <a href="AdminDashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
    <a href="AdminForm.php"><i class="fas fa-user-graduate"></i>Customers</a>
    <a href="AdminOrders.php"><i class="fas fa-book"></i>Orders</a>
    <a href="AdminInventory.php"><i class="fas fa-box"></i>Inventory</a>
    <a href="AdminSales.php"><i class="fas fa-wallet"></i> Sales</a>

    <div class="logout">
        <a href="javascript:void(0);" onclick="confirmLogout();"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<!-- Header Section with Admin Name -->
<div class="header">
    <div class="user-info">
        <i class="fa fa-user"></i>
        <span>Hello, Admin</span>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="text-center mt-5">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <p class="card-title">Admin</p>
            <p class="card-subtitle">Your dashboard overview is here.</p>
        </div>

        <!-- Dashboard Stats Cards -->
        <div class="dashboard-row mt-5">
            <!-- Total Customers Card -->
            <div class="card-custom text-center">
                <div class="card-icon">
                    <i class="fas fa-users fa-3x"></i>
                </div>
                <p class="card-title mt-3">Total Customers</p>
                <p class="card-value">
                    <?php echo $totalCustomers; ?>
                </p>
            </div>

            <!-- Total Sales Card -->
            <div class="card-custom text-center">
                <div class="card-icon">
                    <i class="fas fa-wallet fa-3x"></i> <!-- Changed icon to dollar sign for sales -->
                </div>
                <p class="card-title mt-3">Total Sales</p>
                <p class="card-value">
                    ₱<?php echo number_format($totalSales, 2); ?>
                </p>
            </div>

            <!-- TOTAL Unique Orders Card (This replaces the previous "TOTAL Done Orders" card for the overall count) -->
            <div class="card-custom text-center">
                <div class="card-icon">
                    <i class="fas fa-list-alt fa-3x"></i> <!-- Icon for total orders -->
                </div>
                <p class="card-title mt-3">Done Orders</p> <!-- Updated title -->
                <p class="card-value">
                    <?php echo $totalOrders; ?>
                </p>
            </div>

            <!-- Cancelled Orders Card (Still for 'Cancelled' status) -->
            <div class="card-custom text-center">
                <div class="card-icon">
                    <i class="fas fa-times-circle fa-3x"></i> <!-- Changed icon to times circle -->
                </div>
                <p class="card-title mt-3">Cancelled Orders</p>
                <p class="card-value">
                    <?php echo $cancelledOrders; ?>
                </p>
            </div>

            <!-- Total Product Card -->
            <div class="card-custom text-center">
                <div class="card-icon">
                    <i class="fas fa-box-open fa-3x"></i> <!-- Changed icon to box open for products -->
                </div>
                <p class="card-title mt-3">Total Products</p>
                <p class="card-value">
                    <?php echo $totalProducts; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="AdminDashboard.js"></script> <!-- Assuming you have a separate JS file -->

<script>
function confirmLogout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = 'AdminLogin.php'; // create this PHP script for actual logout
    }
}

</script>

</body>
</html>