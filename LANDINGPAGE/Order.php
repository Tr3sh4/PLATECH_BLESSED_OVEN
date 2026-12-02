<?php
// Database connection details
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "blessed_oven";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- NEW Function to generate unique transaction number using a counter table ---
// You MUST have a 'transaction_counters' table created in your database
// with columns 'prefix' (VARCHAR, PRIMARY KEY) and 'last_number' (INT).
// Create this table if you haven't:
// CREATE TABLE transaction_counters (
//     prefix VARCHAR(4) PRIMARY KEY,
//     last_number INT DEFAULT 0
// );
function generateTransactionNumber($conn) {
    $now = new DateTime();
    $prefix = $now->format('ym'); // e.g., "2505"

    // Use a database transaction for atomic operations on the counter table
    $conn->begin_transaction();

    try {
        // Select the last number for the current prefix and lock the row
        // This prevents multiple requests from getting the same 'last_number' value
        $stmt = $conn->prepare("SELECT last_number FROM transaction_counters WHERE prefix = ? FOR UPDATE");
        if ($stmt === false) {
             throw new Exception('Prepare statement failed: ' . $conn->error);
        }
        $stmt->bind_param("s", $prefix);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close(); // Close statement after fetching result

        if ($row) {
            // Prefix exists, increment the last number
            $next_number = $row['last_number'] + 1;

            // Update the counter table
            $update_stmt = $conn->prepare("UPDATE transaction_counters SET last_number = ? WHERE prefix = ?");
             if ($update_stmt === false) {
                 throw new Exception('Update statement failed: ' . $conn->error);
             }
            $update_stmt->bind_param("is", $next_number, $prefix); // i for integer, s for string
            $update_stmt->execute();
            $update_stmt->close();

        } else {
            // New prefix, start with 1
            $next_number = 1;

            // Insert a new row for the prefix
            $insert_stmt = $conn->prepare("INSERT INTO transaction_counters (prefix, last_number) VALUES (?, ?)");
             if ($insert_stmt === false) {
                 throw new Exception('Insert statement failed: ' . $conn->error);
             }
            $insert_stmt->bind_param("si", $prefix, $next_number); // s for string, i for integer
            $insert_stmt->execute();
            $insert_stmt->close();
        }

        // Commit the transaction for number generation
        $conn->commit();

        // Format the transaction number (e.g., 2505001)
        // Use 3 digits for the sequence number to match the padding requirement
        $transaction_number = $prefix . str_pad($next_number, 3, '0', STR_PAD_LEFT); // CHANGED 4 to 3 here

        return $transaction_number;

    } catch (Exception $e) {
        // Rollback the transaction in case of errors
        $conn->rollback();
        // Log the error
        error_log("Error generating transaction number: " . $e->getMessage());
        // Return false or throw an exception to indicate failure
        return false; // Indicate failure to the calling code
    }
}
// --- END NEW Function ---


// Get date 3 days from today (for min date validation)
$three_days_later = date("Y-m-d", strtotime("+3 days"));

// Variables to hold messages and scripts to be displayed *after* the HTML
$alert_message = "";
$clear_fields_script = "";
// Initial display state for transaction number
$transaction_number_display = "Waiting for transaction...";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // ... (Your existing code for retrieving POST data) ...
     $categories = $_POST['category'];
    $products = $_POST['product'];
    $quantities = $_POST['quantity'];
    $prices = $_POST['price'];
    $downpayment_amount_paid = isset($_POST['downpayment_amount']) ? floatval($_POST['downpayment_amount']) : 0;
    $gcash_reference_number = $_POST['gcash_reference_number'];
    $delivery_date = $_POST['delivery_date'];
    $delivery_time = $_POST['delivery_time'];
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];

    // Server-side recalculation of total and required downpayment
    $total_order_calculated = 0;
    $order_items_for_validation = []; // Array to hold items for stock check
    foreach ($categories as $i => $cat) {
         // Basic validation: Check if index exists and values are numeric
        if (isset($quantities[$i]) && isset($prices[$i]) && is_numeric($quantities[$i]) && is_numeric($prices[$i])) {
            $quantity = floatval($quantities[$i]);
            $price = floatval($prices[$i]);
             $total_order_calculated += $quantity * $price;

             // Store product and quantity for later stock check
             if (isset($products[$i]) && $products[$i] !== '' && $quantity > 0) {
                 $order_items_for_validation[] = [
                     'product' => $products[$i],
                     'quantity' => $quantity
                 ];
             }

        } else {
             // Handle invalid input - set alert and stop processing
             $alert_message = 'Invalid quantity or price data for one or more items.';
             goto end_processing; // Jump to the end of the processing block
        }
    }
    $required_total_downpayment = $total_order_calculated * 0.5;


    // --- Server-side Validation (before insertion) ---
    // ... (Your existing validation checks) ...
     // 1. Check if required fields are empty (including checking if any valid items were added)
    if (empty($name) || empty($phone) || empty($address) || empty($delivery_date) || empty($delivery_time) || count($order_items_for_validation) === 0 || $total_order_calculated <= 0 || empty($gcash_reference_number)) {
         $alert_message = 'Please fill in all required fields and add at least one product with a valid quantity and price.';
         goto end_processing;
    }

    // 2. Validate downpayment amount paid against REQUIRED downpayment (50%)
    if ($downpayment_amount_paid < $required_total_downpayment) {
        $alert_message = 'The entered downpayment amount (₱' . number_format($downpayment_amount_paid, 2) . ') is less than the required 50% of the total order (₱' . number_format($required_total_downpayment, 2) . '). Please enter the correct amount.';
        goto end_processing;
    }

    // 3. Validate downpayment amount paid against TOTAL amount
    if ($downpayment_amount_paid > $total_order_calculated) {
        $alert_message = 'The entered downpayment amount (₱' . number_format($downpayment_amount_paid, 2) . ') cannot exceed the total order amount (₱' . number_format($total_order_calculated, 2) . ').';
        goto end_processing;
    }

    // 4. Validate GCash Reference Number (Server-side)
    $cleaned_gcash_ref = preg_replace('/\D/', '', $gcash_reference_number);
    if (strlen($cleaned_gcash_ref) !== 13) {
        $alert_message = 'GCash Reference Number must be exactly 13 digits long.';
        goto end_processing;
    }

    // 5. Validate Delivery Date (Server-side - against the 3-day rule)
     $min_delivery_date = date("Y-m-d", strtotime("+3 days"));
     if ($delivery_date < $min_delivery_date) {
         $alert_message = 'Delivery date must be at least 3 days from today (' . date("F j, Y", strtotime($min_delivery_date)) . ').';
         goto end_processing;
     }

     // 6. Validate Phone Number Format (Server-side) - Assuming 11 digits starting with 09
     // Adjust regex if your required format is different
     if (!preg_match('/^09\d{9}$/', $phone)) {
         $alert_message = 'Phone number must be exactly 11 digits long and start with 09.';
         goto end_processing;
     }


        // 7. Check if delivery date/time already booked in EITHER 'orders' OR 'remarks_orders'
    // Use a UNION ALL query to check both tables for conflicts
    $sql_check_booking = "
        SELECT 1 FROM orders WHERE delivery_date = ? AND delivery_time = ?
        UNION ALL
        SELECT 1 FROM remarks_orders WHERE delivery_date = ? AND delivery_time = ?
        LIMIT 1
    ";
    $stmt_check_booking = $conn->prepare($sql_check_booking);
    if ($stmt_check_booking === false) {
         error_log('Booking check prepare failed: ' . $conn->error);
         $alert_message = 'An internal error occurred during booking check. Please try again.';
         goto end_processing;
    }
    // Bind the same date and time parameters twice for the UNION ALL query
    $stmt_check_booking->bind_param("ssss", $delivery_date, $delivery_time, $delivery_date, $delivery_time);
    $stmt_check_booking->execute();
    $result_check_booking = $stmt_check_booking->get_result();

    if ($result_check_booking->num_rows > 0) {
        $alert_message = 'The selected delivery date and time is already booked. Please choose a different date or time.';
        // Set the script to clear *only* the date and time fields
        $clear_fields_script = "
            document.getElementById('delivery_date').value = '';
            document.getElementById('delivery_time').value = '';
        ";
        $stmt_check_booking->close();
        goto end_processing; // Stop further processing but allow HTML to render
    }
    $stmt_check_booking->close();


    // --- Inventory Stock Check (Existing code) ---
    $outOfStockProducts = []; // Array to store products that are out of stock

    // Prepare statement to check inventory
    $sql_check_inventory = "SELECT quantity_stocks FROM inventory WHERE product_name = ?";
    $stmt_check_inventory = $conn->prepare($sql_check_inventory);
    if ($stmt_check_inventory === false) {
        error_log('Inventory check prepare failed: ' . $conn->error);
        $alert_message = 'An internal error occurred during stock check. Please try again.';
        goto end_processing;
    }

    // Loop through the validated order items to check stock
    foreach ($order_items_for_validation as $item) {
        $productName = $item['product'];
        $orderedQuantity = intval($item['quantity']); // Ensure quantity is integer for comparison

        // Check stock only if ordered quantity is positive
        if ($orderedQuantity > 0) {
            $stmt_check_inventory->bind_param("s", $productName);
            $stmt_check_inventory->execute();
            $result_check = $stmt_check_inventory->get_result();
            $inventory_row = $result_check->fetch_assoc();

            if (!$inventory_row) {
                // Product not found in inventory
                 $outOfStockProducts[] = "{$productName} (Not found)";
                 error_log("Warning: Product '{$productName}' not found in inventory during order placement.");
                 // Collect this and report as out of stock for user feedback
            } else {
                $currentStock = $inventory_row['quantity_stocks'];
                // Check if current stock is zero or less, or less than ordered quantity
                if ($currentStock <= 0) {
                     $outOfStockProducts[] = "{$productName} (Currently Out of Stock)";
                } elseif ($currentStock < $orderedQuantity) {
                     $outOfStockProducts[] = "{$productName} (Insufficient Stock: {$currentStock} available)";
                }
            }
        }
    }
    $stmt_check_inventory->close(); // Close the inventory check statement

    // If any products are out of stock, set an alert and stop processing
    if (!empty($outOfStockProducts)) {
        $alert_message = "Cannot place order due to insufficient stock or items being out of stock: " . implode(", ", $outOfStockProducts);
        goto end_processing;
    }
    // --- END Inventory Stock Check ---


    // --- If all validations (including stock check) pass, proceed with insertion ---

    // --- GENERATE TRANSACTION NUMBER HERE (AFTER VALIDATION) ---
    $transaction_number = generateTransactionNumber($conn);

    // Check if transaction number generation failed
    if ($transaction_number === false) {
         $alert_message = 'Could not generate a unique transaction number. Please try again.';
         $transaction_number_display = "Error generating number."; // Update display
         goto end_processing;
    }

    // Set the display variable with the generated number
    $transaction_number_display = htmlspecialchars($transaction_number);

    // Start transaction for order insertion (separate from the counter transaction)
    $conn->begin_transaction();
    $insertion_successful = true; // Flag to track success

    // Loop through all products and insert each as a row
    // We can re-use the original loops since we already validated the data and checked stock
    for ($i=0; $i<count($categories); $i++) {
        // Re-validate basic data structure integrity before insertion (redundant but safe)
         if (!isset($categories[$i]) || !isset($products[$i]) || !isset($quantities[$i]) || !isset($prices[$i])) {
             $conn->rollback(); // Rollback the main insertion transaction
             error_log("Data structure mismatch during final insertion loop.");
             $alert_message = 'Internal data error during order processing. Please try again.';
             $insertion_successful = false;
             break; // Exit loop
         }

        $category = $categories[$i];
        $product = $products[$i];
        $quantity = floatval($quantities[$i]);
        $price = floatval($prices[$i]);
        $total_item = $quantity * $price;
        $downpayment_required_item = $total_item * 0.5; // 50% of total for *this item*

        // Skip insertion if quantity is zero or negative (already handled by order_items_for_validation check)
        if ($quantity <= 0) {
            continue;
        }


        // Prepare the INSERT statement
        $stmt = $conn->prepare("INSERT INTO orders (category, product, quantity, price, total_amount, downpayment, downpayment_amount, gcash_reference_number, delivery_date, delivery_time, name, phone, address, transaction_number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        // Bind parameters
        // Adjusted types based on your previous code and common database types
        // s: string, d: double/float
        $stmt->bind_param(
            "ssddddssssssss", // 14 parameters
            $category,              // s
            $product,               // s
            $quantity,              // d (DECIMAL/FLOAT)
            $price,                 // d (DECIMAL/FLOAT)
            $total_item,            // d (DECIMAL/FLOAT)
            $downpayment_required_item, // d (DECIMAL/FLOAT)
            $downpayment_amount_paid,   // d (DECIMAL/FLOAT)
            $gcash_reference_number,    // s
            $delivery_date,         // s (DATE)
            $delivery_time,         // s (TIME)
            $name,                  // s
            $phone,                 // s
            $address,               // s
            $transaction_number     // s
        );

        // Execute the statement for this item
        if (!$stmt->execute()) {
            $conn->rollback(); // Rollback the main insertion transaction
            error_log("Error inserting order item (TXN: " . $transaction_number . "): " . $stmt->error);
            $alert_message = 'There was an error placing your order. Please try again.';
            $insertion_successful = false;
            $stmt->close();
            break; // Stop inserting other items if one fails
        }

        $stmt->close();
    }

    // If all items were inserted successfully, commit the main transaction
    if ($insertion_successful) {
        $conn->commit();
        // Update alert message to include the generated transaction number
        $alert_message = 'Order placed! Your Transaction Number is ' . $transaction_number_display . '. Please wait for the approval through your contact number.';
        // Optional: You might want to clear the *entire form* on success
        // $clear_fields_script = "document.getElementById('orderForm').reset();";
         // If you reset the form, you might also want to re-add the initial product row if needed.
    } else {
         // If insertion failed, the alert message is already set by the error handling inside the loop
         // The transaction_number_display is already set to the generated number even if insertion failed,
         // but we can set it to an error state if needed. Let's keep it as the generated number
         // because the number *was* generated, the insertion just failed.
         // $transaction_number_display = "Order failed. Please try again."; // Alternative if you prefer
    }

    end_processing:; // Label to jump to
} // End of POST request handling

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Blessed Oven | Order Now</title>
<link rel="stylesheet" href="Order.css" />
<link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet" />
<style>
        /* --- CSS Reset or Body Reset --- */
        body {
            margin: 0;
            padding: 0;
        }
        /* --- End of Reset --- */

        .product-input-width {
            width: 250px; /* Adjust this value as needed */
            /* Or use percentage: */
            /* width: 80%; */
        }
        /* Style for the transaction number section */
        .transaction-number-section {
            background-color: #f8f9fa; /* Light gray background */
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        .transaction-number-section h5 {
            margin-bottom: 5px;
            color: #343a40; /* Darker text */
        }
        .transaction-number-section p {
            font-size: 1.2em;
            font-weight: bold;
            color: #007bff; /* Primary color */
        }

        .navbar {
            position: static;
            width: 100%;
            height: 60px;
            background-color: #3E2723;
            color: white;
            padding: 10px 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px; 
        }

        .sales-report {
            padding: 20px;
        }

        .header {
        }

    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
    <img src="https://icon-library.com/images/cake-icon/cake-icon-9.jpg" alt="Logo" class="navbar-logo">
    <div class="nav-links">
        <a href="LandingPage.php">Home</a>
        <a href="Products.php">Products</a>
        <a href="About.php">About</a>
        <a href="Contact.php">Contact</a>
        <a href="Reviews.php">Reviews</a>
    </div>
    <div class="auth-buttons">
        <a href="Order.php">
            <button class="Order-btn">Order Now</button>
        </a>
    </div>
</nav>

<div class="container order-container">
    <h2>Order Now</h2>
    <form id="orderForm" method="POST" action=""> <!-- Added id="orderForm" -->
        <!-- Transaction Number Display -->
        <div class="form-group">
            <div class="col-md-12 text-center transaction-number-section">
                <h5>Your Transaction Number:</h5>
                <!-- This will display the generated number after a successful POST -->
                <p id="transaction-number-display" class="mb-0"><?php echo $transaction_number_display; ?></p>
            </div>
        </div>

 <!-- Product Rows Container & Add Button -->
<div class="mt-3 mb-3">
    <button type="button" class="btn btn-secondary" id="addProductBtn">Add Product</button>
</div>
<div id="product-rows-container">
    <!-- Initial Product Row -->
    <div class="product-row d-flex mb-2 align-items-end justify-content-between">

        <!-- Category Group -->
        <div class="d-flex flex-column">
            <label for="category_0">Category</label>
            <select class="form-control category-select py-1 product-input-width" name="category[]"
                onchange="categoryChanged(this)" required id="category_0">
                <option value="" disabled selected>Select category</option>
                <option value="cakes">Cakes</option>
                <option value="cupcakes">Cupcakes</option>
                <option value="pies">Pies</option>
                <option value="donuts">Donuts</option>
                <option value="cookies">Cookies</option>
            </select>
        </div>

        <!-- Product Group -->
        <div class="d-flex flex-column ml-2">
            <label for="product_0">Product</label>
            <select class="form-control product-select py-1 product-input-width" name="product[]"
                onchange="updatePrice(this)" required id="product_0">
                <option value="" disabled selected>Select a product</option>
            </select>
        </div>

        <!-- Quantity Group -->
        <div class="d-flex flex-column ml-2">
            <label for="quantity_0">Quantity</label>
            <input type="number" name="quantity[]" class="form-control quantity-input py-1 product-input-width" value="1" min="1" oninput="calculateTotal()" required placeholder="Qty" id="quantity_0">
        </div>

        <!-- Price Group -->
        <div class="d-flex flex-column ml-2">
            <label for="price_0">Price</label>
            <input type="text" name="price[]" class="form-control price-input py-1 product-input-width" readonly value="0.00" required id="price_0"/>
        </div>

        <!-- Remove Button -->
        <div class="d-flex align-items-end ml-2">
             <button type="button" class="btn btn-danger remove-btn" onclick="removeRow(this)">−</button>
        </div>
    </div>
</div>

        <!-- Total and Downpayment -->
        <div class="form-group row">
            <div class="col-md-4">
                <label for="total-amount">Total Amount</label>
                <input type="text" id="total-amount" name="total_amount" readonly class="form-control" value="0.00"/>
            </div>
            <div class="col-md-4">
                <label for="downpayment">50% Downpayment Required</label>
                <input type="text" id="downpayment" name="downpayment" readonly class="form-control" value="0.00"/>
            </div>
            <div class="col-md-4">
                <label for="downpayment-amount">Your Downpayment Amount</label>
                <input type="number" id="downpayment-amount" name="downpayment_amount" step="0.01" required placeholder="Enter downpayment" class="form-control" min="0" value=""/>
            </div>
        </div>

        <!-- GCash Reference -->
        <div class="form-group">
            <label for="gcash_reference_number">GCash Reference Number:</label>
            <!-- Updated maxlength and pattern -->
            <input type="text" id="gcash_reference_number" name="gcash_reference_number" class="form-control" required maxlength="15" pattern="^\d{4} ?\d{3} ?\d{6}$" title="Please enter the 13-digit GCash reference number in the format XXXX XXX XXXXXX." placeholder="Enter gcash reference number"/>
            <small class="form-text text-muted">Enter the 13-digit GCash reference number (e.g., 1234 567 891235).</small>
        </div>

        <!-- Delivery Date & Time -->
        <div class="form-row">
            <div class="form-group">
                <label for="delivery_date">Delivery Date:</label>
                <input type="date" id="delivery_date" name="delivery_date" min="<?php echo $three_days_later; ?>" required class="form-control" />
            </div>
            <div class="form-group">
                <label for="delivery_time">Select Delivery Time:</label>
                <select id="delivery_time" name="delivery_time" required class="form-control">
                    <option value="">-- Choose time --</option>
                    <option value="09:00">09:00 AM</option>
                    <option value="10:00">10:00 AM</option>
                    <option value="11:00">11:00 AM</option>
                    <option value="12:00">12:00 PM</option>
                    <option value="13:00">01:00 PM</option>
                    <option value="14:00">02:00 PM</option>
                    <option value="15:00">03:00 PM</option>
                    <option value="16:00">04:00 PM</option>
                </select>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="form-group">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name" required placeholder="Enter name" class="form-control" />
        </div>
        <div class="form-group">
            <label for="phone">Phone:</label>
            <input type="text" id="phone" name="phone" required placeholder="Enter phone number" class="form-control" />
        </div>
        <div class="form-group">
            <label for="address">Address:</label>
            <input type="text" id="address" name="address" required placeholder="Enter address" class="form-control" />
        </div>

        <!-- Submit Button -->
        <div class="row mt-4">
            <div class="col-md-12 text-center">
                <button type="submit" class="btn btn-primary">Place Order</button>
            </div>
        </div>
        <p id="message" style="color:red; margin-top:1em;"></p>
    </form>
</div>

<!-- Footer -->
<footer class="footer">
<div class="footer-container">
    <!-- Logo & Description -->
    <div class="footer-logo">
        <img src="" alt="Blessed Oven Logo" />
        <p>Your Favorite Bakeshop in Pasig City.<br />Delicious freshly baked goods made with love every day.</p>
    </div>
    <!-- Menu -->
    <div class="footer-links">
        <h4>MENU</h4>
        <ul>
            <li><a href="LandingPage.html">Home</a></li>
            <li><a href="Products.html">Products</a></li>
            <li><a href="About.html">AboutUs</a></li>
            <li><a href="Contact.html">Contact</a></li>
            <li><a href="Reviews.html">Reviews</a></li>
        </ul>
    </div>
    <!-- Contact -->
    <div class="footer-contact">
        <h4>CONTACT US</h4>
        <p>Email: info@blessedoven.com</p>
        <p>Phone: +1 (123) 456-7890</p>
        <p>Address: 123 Blessed Avenue, Pasig City</p>
    </div>
    <!-- Social -->
    <div class="footer-social">
        <h4>FOLLOW US</h4>
        <div class="social-icons">
            <a href="#"><img src="facebook-icon.png" alt="Facebook" /></a>
            <a href="#"><img src="twitter-icon.png" alt="Twitter" /></a>
            <a href="#"><img src="instagram-icon.png" alt="Instagram" /></a>
        </div>
    </div>
</div>
<div class="footer-bottom">
    <p>© 2024 Blessed Oven. All rights reserved.</p>
</div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

<script>
// Product data for dynamic options
const productsData = {
    cakes: [
        { name: "Black Forest Cake", price: 600 },
        { name: "Ube Cake", price: 650 },
        { name: "Red Velvet Cake", price: 700 }
    ],
    cupcakes: [
        { name: "Red Velvet Cupcakes", price: 300 },
        { name: "Ube Cupcakes", price: 350 },
        { name: "Chocolate Cupcakes", price: 320 }
    ],
    pies: [
        { name: "Classic Apple Pie", price: 75 },
        { name: "Lemon Meringue Pie", price: 85 },
        { name: "Pumpkin Pie", price: 80 }
    ],
    donuts: [
        { name: "Glazed Donuts", price: 150 },
        { name: "Chocolate Donuts", price: 180 },
        { name: "Cinnamon Sugar Donuts", price: 160 }
    ],
    cookies: [
        { name: "Chocolate Chip Cookies", price: 200 },
        { name: "Oatmeal Raisin Cookies", price: 220 },
        { name: "Double Chocolate Cookies", price: 230 }
    ]
};


function populateProductOptions(selectEl, category) {
    selectEl.innerHTML = '';
    const defaultOpt = document.createElement('option');
    defaultOpt.value = '';
    defaultOpt.disabled = true;
    defaultOpt.selected = true;
    defaultOpt.textContent = 'Select a product';
    selectEl.appendChild(defaultOpt);

    if (category && productsData[category]) {
        productsData[category].forEach(p => {
            const opt = document.createElement('option');
            opt.value = p.name;
            opt.setAttribute('data-price', p.price); // Keep data-price for calculation
            opt.textContent = p.name; // Only show the product name
            selectEl.appendChild(opt);
        });
    }
}

function categoryChanged(select) {
    const category = select.value;
    const row = select.closest('.product-row');
    const productSelect = row.querySelector('.product-select');
    populateProductOptions(productSelect, category);
    // Reset product, quantity, and price when category changes
    productSelect.value = '';
    row.querySelector('.quantity-input').value = 1; // Reset quantity to 1
    row.querySelector('.price-input').value = '0.00'; // Reset price display
    calculateTotal();
}

function updatePrice(select) {
    const selectedOption = select.options[select.selectedIndex];
    const price = selectedOption ? selectedOption.getAttribute('data-price') : 0;
    select.closest('.product-row').querySelector('.price-input').value = parseFloat(price).toFixed(2) || '0.00';
    calculateTotal(); // Recalculate total after price updates
}

function calculateTotal() {
    let total = 0;
    document.querySelectorAll('.product-row').forEach(row => {
        const qtyInput = row.querySelector('.quantity-input');
        const priceInput = row.querySelector('.price-input');

        // Ensure inputs exist and have valid values
        if (qtyInput && priceInput) {
            let qty = parseFloat(qtyInput.value);
            const price = parseFloat(priceInput.value);

            // Ensure quantity is at least 1 for calculation if invalid
            if (isNaN(qty) || qty < 1) {
                 qty = 1; // Use 1 for the current calculation
                 // DO NOT set qtyInput.value = 1 here. Let the user type.
            }

            if (!isNaN(price) && price >= 0) {
                total += qty * price;
            }
        }
    });
    document.getElementById('total-amount').value = total.toFixed(2);
    const requiredDownpayment = total * 0.5;
    document.getElementById('downpayment').value = requiredDownpayment.toFixed(2);

     // Update the min attribute of the downpayment input based on the calculated required amount
    const requiredDownpaymentValue = parseFloat(document.getElementById('downpayment').value);
    document.getElementById('downpayment-amount').min = requiredDownpaymentValue.toFixed(2);
}

function removeRow(btn) {
    const container = document.getElementById('product-rows-container');
    const rows = container.querySelectorAll('.product-row');
    // Prevent removing the last row
    if (rows.length > 1) {
        btn.closest('.product-row').remove();
        calculateTotal();
        reindexProductRows(); // Re-index IDs and labels after removal
    } else {
        alert("You must have at least one product in your order.");
    }
}

// Function to re-index IDs and labels after a row is removed
function reindexProductRows() {
    const container = document.getElementById('product-rows-container');
    const rows = container.querySelectorAll('.product-row');
    rows.forEach((row, index) => {
        row.querySelectorAll('[id]').forEach(element => {
            const oldId = element.id;
            // Check if the ID ends with an underscore and digits
            if (oldId && /_\d+$/.test(oldId)) {
                const newId = oldId.replace(/_\d+$/, '_' + index);
                element.id = newId;

                // Update the 'for' attribute of the corresponding label
                const label = row.querySelector(`label[for="${oldId}"]`);
                 if (label) {
                     label.setAttribute('for', newId);
                 }
            }
        });
        // Also update the name attributes for arrays like name="category[]"
        row.querySelectorAll('[name]').forEach(element => {
            const oldName = element.name;
            // Check if the name is an array name like "category[]"
            if (oldName && oldName.endsWith('[]')) {
                 // No need to change the name attribute itself (e.g., category[], product[]).
                 // The array notation handles multiple values.
                 // This reindex function is primarily for unique IDs and their labels.
            }
        });
    });
}


// Function to attach event listeners to a single product row
function attachRowEventListeners(row) {
    const categorySelect = row.querySelector('.category-select');
    const productSelect = row.querySelector('.product-select');
    const quantityInput = row.querySelector('.quantity-input');
    const removeBtn = row.querySelector('.remove-btn');

    if (categorySelect) categorySelect.onchange = () => categoryChanged(categorySelect);
    if (productSelect) productSelect.onchange = () => updatePrice(productSelect);
    if (quantityInput) {
        quantityInput.addEventListener('input', calculateTotal);
        quantityInput.addEventListener('change', calculateTotal);
    }
    if (removeBtn) removeBtn.onclick = () => removeRow(removeBtn);
}


// Add new product row
document.getElementById('addProductBtn').addEventListener('click', () => {
    const container = document.getElementById('product-rows-container');
    const original = container.querySelector('.product-row');
     if (!original) {
         console.error("Cannot clone product row: No initial row found.");
         return;
     }
    const clone = original.cloneNode(true);

    const rowCount = container.querySelectorAll('.product-row').length;
    const newRowIndex = rowCount;

    // Update IDs and 'for' attributes in the cloned row
    clone.querySelectorAll('[id]').forEach(element => {
        const oldId = element.id;
        if (oldId && /_\d+$/.test(oldId)) {
            const newId = oldId.replace(/_\d+$/, '_' + newRowIndex);
            element.id = newId;

            const label = clone.querySelector(`label[for="${oldId}"]`);
             if (label) {
                 label.setAttribute('for', newId);
             }
        }
    });

    // Reset fields in the clone
    const categorySelect = clone.querySelector('.category-select');
    const productSelect = clone.querySelector('.product-select');
    const quantityInput = clone.querySelector('.quantity-input');
    const priceInput = clone.querySelector('.price-input');
    const removeBtn = clone.querySelector('.remove-btn');


    if (categorySelect) {
        categorySelect.value = '';
        categorySelect.required = true;
    }
    if (productSelect) {
        // Clear product options and set default
        populateProductOptions(productSelect, ''); // Populate with empty options
        productSelect.value = ''; // Reset to default "Select product"
        productSelect.required = true;
    }
    if (quantityInput) {
        quantityInput.value = 1; // Set the quantity value to 1 for new rows
        quantityInput.placeholder = "Qty";
        quantityInput.required = true;
    }
    if (priceInput) {
        priceInput.value = '0.00'; // Reset price display
    }
    if (removeBtn) {
         // Ensure the remove button exists and is visible
         removeBtn.style.display = ''; // Or 'inline-block', etc.
    }


    // Attach event listeners to the new row using the dedicated function
    attachRowEventListeners(clone);

    container.appendChild(clone);
    calculateTotal(); // Recalculate total after adding a row
});

// --- JS Logic: Handle GCash Reference Number Input ---
function formatGcashReference(input) {
    const cursor = input.selectionStart;
    const old_value = input.value;

    let value = input.value.replace(/\D/g, '');
    let formattedValue = '';

    for (let i = 0; i < value.length; i++) {
        if (i === 4 || i === 7) {
            formattedValue += ' ';
        }
        formattedValue += value[i];
    }

    // Ensure we don't exceed the visual length (13 digits + 2 spaces = 15 total characters)
    if (formattedValue.length > 15) {
        formattedValue = formattedValue.slice(0, 15);
    }

    input.value = formattedValue;

    // Attempt to maintain cursor position
    let new_cursor = cursor;
    const added_spaces = formattedValue.slice(0, cursor).split(' ').length - 1;
    const old_spaces = old_value.slice(0, cursor).split(' ').length - 1;
    new_cursor += (added_spaces - old_spaces);
    new_cursor = Math.min(new_cursor, formattedValue.length);
    input.setSelectionRange(new_cursor, new_cursor);
}


// --- Initial Setup ---
document.addEventListener('DOMContentLoaded', (event) => {
    // Populate the product dropdown for the initial row on page load
    const initialCategorySelect = document.querySelector('#product-rows-container .product-row .category-select');
    if (initialCategorySelect) {
         // If a category was pre-selected (unlikely with initial state), populate products
         if (initialCategorySelect.value) {
            const initialProductSelect = initialCategorySelect.closest('.product-row').querySelector('.product-select');
            populateProductOptions(initialProductSelect, initialCategorySelect.value);
         }
         // Attach event listener to the initial row
         attachRowEventListeners(initialCategorySelect.closest('.product-row'));
    }


    // --- JS Logic: Add event listener for downpayment amount input ---
    const downpaymentAmountInput = document.getElementById('downpayment-amount');
    if (downpaymentAmountInput) {
        downpaymentAmountInput.addEventListener('input', calculateTotal);
        downpaymentAmountInput.addEventListener('change', calculateTotal);
    }

     // --- JS Logic: Add event listener for GCash Reference Number input ---
    const gcashReferenceInput = document.getElementById('gcash_reference_number');
    if (gcashReferenceInput) {
        gcashReferenceInput.addEventListener('input', function() {
            formatGcashReference(this); // Call the formatting function on input
        });
         // Format any pre-filled value on load
         formatGcashReference(gcashReferenceInput);
    }


    // Calculate initial total on page load (in case of pre-filled values, though unlikely)
    calculateTotal();

    // Set min date for delivery date (PHP already sets this, but JS can reinforce)
    const deliveryDateInput = document.getElementById('delivery_date');
    if (deliveryDateInput) {
        const today = new Date();
        const threeDaysLater = new Date(today);
        threeDaysLater.setDate(today.getDate() + 3);
        const minDate = threeDaysLater.toISOString().split('T')[0];
        // Only set if the PHP value isn't already set and valid, or if you want JS to override
        if (!deliveryDateInput.min || deliveryDateInput.min < minDate) {
             deliveryDateInput.min = minDate;
        }
    }

    // --- Add Form Submit Listener for Client-Side Validation and Confirmation ---
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function(event) {
            // This is client-side validation. Server-side is still essential.
            // Keep the server-side validation in PHP as it's the ultimate check.
            // This JS validation provides quicker feedback to the user.

            const downpaymentAmountInput = document.getElementById('downpayment-amount');
            const totalAmountInput = document.getElementById('total-amount');
            const requiredDownpaymentInput = document.getElementById('downpayment');
            const gcashReferenceInput = document.getElementById('gcash_reference_number');
            const phoneInput = document.getElementById('phone'); // Get the phone input


            const enteredDownpayment = parseFloat(downpaymentAmountInput.value);
            const totalOrder = parseFloat(totalAmountInput.value);
            const requiredDownpayment = parseFloat(requiredDownpaymentInput.value);
            const cleanedGcashRef = gcashReferenceInput.value.replace(/\D/g, '');
            const phoneValue = phoneInput.value; // Get phone value
            // Updated regex to specifically check for exactly 11 digits.
            // You can adjust this based on the required format (e.g., allowing leading 0).
            // For a simple 11-digit check without leading zero constraint: /^\d{11}$/
            // For exactly 11 digits starting with 09 (as in your previous code): /^09\d{9}$/
            // Let's use the 09... format as you had it before.
            const phonePattern = /^09\d{9}$/;


            let clientSideErrorMessage = '';

            // Check if required fields are empty (including phone)
            if (!document.getElementById('name').value || !phoneValue || !document.getElementById('address').value || !document.getElementById('delivery_date').value || !document.getElementById('delivery_time').value) {
                 clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'Please fill in all required customer and delivery details.';
             } else {
                 // Only check phone format if the field is not empty
                 if (!phonePattern.test(phoneValue)) {
                     // Updated message to reflect the 11-digit requirement
                     clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'Phone number must be exactly 11 digits long and start with 09.';
                 }
             }


            // Validate downpayment amount
            if (isNaN(enteredDownpayment) || enteredDownpayment < requiredDownpayment) {
                clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'Downpayment must be at least 50% of the total amount.';
            } else if (enteredDownpayment > totalOrder) {
                 clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'Downpayment cannot be greater than the total amount.';
            }

            // Validate GCash reference number
            if (cleanedGcashRef.length !== 13) {
                 clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'GCash Reference Number must be exactly 13 digits long.';
            }

             // Check if at least one product row is present and has a selected product/quantity > 0
            const productRows = document.querySelectorAll('.product-row');
            let hasValidProduct = false;
             if (productRows.length > 0) {
                 productRows.forEach(row => {
                     const categorySelect = row.querySelector('.category-select');
                     const productSelect = row.querySelector('.product-select');
                     const quantityInput = row.querySelector('.quantity-input');
                     // Check if category, product, and quantity are selected/entered
                     if (categorySelect && categorySelect.value && productSelect && productSelect.value && quantityInput && parseFloat(quantityInput.value) > 0) {
                         hasValidProduct = true;
                     }
                 });
             }
             if (!hasValidProduct) {
                  clientSideErrorMessage = (clientSideErrorMessage ? clientSideErrorMessage + '\n' : '') + 'Please add at least one product with a selected category, item, and a quantity greater than 0.';
             }


            if (clientSideErrorMessage) {
                event.preventDefault(); // Stop the form from submitting
                alert(clientSideErrorMessage); // Show the alert message
            } else {
                // --- Confirmation Prompt ---
                const confirmationMessage = "Are you sure you want to place this order?";

                // If the user clicks Cancel, prevent the form submission
                if (!confirm(confirmationMessage)) {
                    event.preventDefault(); // Stop the form from submitting
                }
                // If the user clicks OK, the form will submit and the PHP code will run.
            }
        });
    }

}); // End DOMContentLoaded

// --- PHP Injected Scripts (Run after DOM is ready) ---
</script>
<?php if (!empty($alert_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            alert('<?php echo addslashes($alert_message); ?>');
        });
    </script>
<?php endif; ?>

<?php if (!empty($clear_fields_script)): ?>
     <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php echo $clear_fields_script; ?>
        });
     </script>
<?php endif; ?>

</body>
</html>