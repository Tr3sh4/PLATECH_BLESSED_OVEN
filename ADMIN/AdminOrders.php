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
            // Summing the 'total_amount' field for all items in the transaction
            $sql_total_amount = "SELECT SUM(total_amount) AS total_order_amount FROM order_items WHERE transaction_number = ?";
            $stmt_total = $conn->prepare($sql_total_amount);
            $stmt_total->bind_param("s", $row['transaction_number']);
            $stmt_total->execute();
            $result_total = $stmt_total->get_result();
            $total_row = $result_total->fetch_assoc();
            $row['total_order_amount'] = $total_row['total_order_amount'] ?? 0;
            $stmt_total->close();

            $row['total_order_amount_formatted'] = '₱' . number_format($row['total_order_amount'], 2);
            $row['transaction_date_formatted'] = $row['transaction_date_only'] ? date("m/d/Y", strtotime($row['transaction_date_only'])) : 'N/A';
            $row['total_order_amount_raw'] = $row['total_order_amount']; // Keep raw for JS calculations if needed
            $orders[] = $row;
        }
    }
} else {
    error_log("Error fetching main orders: " . $conn->error);
}

// --- Data Fetching Logic for individual order items (all at once, from 'order_items' table) ---
// Fetch all individual order items from the 'order_items' table
// IMPORTANT: Select the 'id' column for each item. This is crucial for updates/deletions.
$sql_all_items = "SELECT id, transaction_number, category, product, quantity, price, total_amount FROM order_items ORDER BY create_at ASC"; // Order by creation date or another relevant column
$result_all_items = $conn->query($sql_all_items);

$all_order_items = [];

if ($result_all_items) {
    if ($result_all_items->num_rows > 0) {
        while($item_row = $result_all_items->fetch_assoc()) {
            // Organize items by transaction number
            $transaction_number = $item_row['transaction_number'];
            if (!isset($all_order_items[$transaction_number])) {
                $all_order_items[$transaction_number] = [];
            }
            // Store the entire row, including the 'id'
            $all_order_items[$transaction_number][] = $item_row;
        }
    }
} else {
    error_log("Error fetching all order items: " . $conn->error);
}

// --- Data Fetching Logic for Inventory (from 'inventory' table) ---
// Fetch all categories and products with prices from the 'inventory' table
$sql_inventory = "SELECT category, product_name, price FROM inventory ORDER BY category, product_name";
$result_inventory = $conn->query($sql_inventory);

$inventory_categories = [];
$inventory_products_by_category = [];

if ($result_inventory) {
    if ($result_inventory->num_rows > 0) {
        while ($row = $result_inventory->fetch_assoc()) {
            $category = $row['category'];
            $product_name = $row['product_name'];
            $price = $row['price'];

            // Store distinct categories
            if (!in_array($category, $inventory_categories)) {
                $inventory_categories[] = $category;
            }

            // Store products grouped by category
            if (!isset($inventory_products_by_category[$category])) {
                $inventory_products_by_category[$category] = [];
            }
            $inventory_products_by_category[$category][] = [
                'name' => $product_name,
                'price' => $price
            ];
        }
         // Sort categories alphabetically
        sort($inventory_categories);
         // Sort products within each category alphabetically
        foreach ($inventory_products_by_category as &$products) {
             usort($products, function($a, $b) {
                 return strcmp($a['name'], $b['name']);
             });
        }
         unset($products); // Unset the reference
    }
} else {
    error_log("Error fetching inventory: " . $conn->error);
}


$orders_json = json_encode($orders);
$all_order_items_json = json_encode($all_order_items); // Encode all items, grouped by transaction number
$inventory_categories_json = json_encode($inventory_categories); // Encode categories from inventory
$inventory_products_by_category_json = json_encode($inventory_products_by_category); // Encode products grouped by category from inventory


$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Admin Orders</title>
    <link rel="stylesheet" href="AdminForm.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
            /* Basic styling for the overlay content */
    .overlay-content .order-item {
        margin-bottom: 10px;
        border-bottom: 1px solid #eee;
        padding-bottom: 5px;
    }
    .overlay-content .order-item label {
        font-weight: bold;
        margin-right: 5px;
    }

     /* Styles for the delivery info containers in the overlay */
     .overlay-content .order-info-section {
         display: flex;
         flex-wrap: wrap;
         justify-content: space-between;
         margin-bottom: 15px;
         padding-bottom: 15px;
         border-bottom: 1px solid #eee;
     }
     .overlay-content .delivery-address-container,
     .overlay-content .delivery-date-container,
     .overlay-content .delivery-time-container {
         flex: 1;
         min-width: 150px;
         margin-right: 10px;
     }
     .overlay-content .delivery-address-container:last-child,
      .overlay-content .delivery-date-container:last-child,
      .delivery_time_container:last_child {
          margin-right: 0;
      }

     @media (max-width: 768px) {
         .overlay-content .order-info-section {
             flex-direction: column;
         }
         .overlay_content .delivery_address_container,
         .overlay_content .delivery_date_container,
         .delivery_time_container {
             margin-right: 0;
             margin-bottom: 10px;
         }
     }

     /* Overlay styles */
    .overlay {
        display: none;
        position: fixed;
        width: 100%;
        height: 100%;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0,0,0,0.5);
        z-index: 2;
        cursor: pointer;
        justify-content: center;
        align-items: center;
        overflow-y: auto;
        padding: 20px;
    }

    .overlay-content {
        background-color: #fefefe;
        margin: auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 700px; /* Increased max-width slightly */
        box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2),0 6px 20px 0 rgba(0,0,0,0.19);
        position: relative;
        border-radius: 8px;
    }

    .close-btn {
        position: absolute;
        top: 10px;
        right: 20px;
        color: #aaa;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }

    .close-btn:hover,
    .close-btn:focus {
        color: black;
        text-decoration: none;
        cursor: pointer;
    }

    /* Styles for the order items table */
     .order-items-table {
         width: 100%;
         border-collapse: collapse;
         margin-top: 15px;
         margin-bottom: 15px;
     }

     .order-items-table th,
     .order-items-table td {
         border: 1px solid #ddd;
         padding: 8px;
         text-align: left;
     }

     .order-items-table th {
         background-color: #f2f2f2;
         font-weight: bold;
     }

     .order-items-table tbody tr:nth-child(even) {
         background-color: #f9f9f9;
     }

     /* Input fields within the table in edit mode */
     .order-items-table td input[type="text"],
     .order-items-table td input[type="number"],
     .order-items-table td select {
         width: 100%;
         padding: 4px;
         box-sizing: border-box; /* Include padding in width */
         border: 1px solid #ccc;
         border-radius: 4px;
     }

     /* Hide view elements in edit mode */
     .edit-mode .view-text {
         display: none;
     }

     /* Hide edit elements in view mode */
     .view-mode .edit-input,
     .view-mode .remove-item-btn {
         display: none;
     }

     /* Styles for the action buttons in the overlay */
     .overlay-actions {
         text-align: right;
         margin-top: 20px;
     }

     .overlay-actions button {
         padding: 10px 15px;
         margin-left: 10px;
         border: none;
         border-radius: 4px;
         cursor: pointer;
         font-size: 14px;
     }

     /* --- Control button visibility based on mode --- */

     /* In view mode, hide Add, Save, Cancel */
     .view-mode .add-item-btn,
     .view-mode .save-btn,
     .view-mode .cancel-btn {
         display: none;
     }

     /* In edit mode, hide Edit */
     .edit-mode .edit-btn {
         display: none;
     }

     /* In edit mode, show Add, Save, Cancel (overriding default hidden state if any) */
     .edit-mode .add-item-btn,
     .edit-mode .save-btn,
     .edit-mode .cancel-btn {
         display: inline-block; /* Or flex, etc. based on desired layout */
     }


     .overlay-actions .edit-btn {
         background-color: #007bff; /* Blue */
         color: white;
     }
     .overlay-actions .edit-btn:hover {
          background-color: #0056b3;
     }

     .overlay-actions .add-item-btn {
         background-color: #28a745; /* Green */
         color: white;
     }
     .overlay-actions .add-item-btn:hover {
         background-color: #218838;
     }

     .overlay-actions .save-btn {
         background-color: #ffc107; /* Yellow/Orange */
         color: black;
     }
     .overlay-actions .save-btn:hover {
         background-color: #e0a800;
     }

     .overlay-actions .cancel-btn {
         background-color: #dc3545; /* Red */
         color: white;
     }
     .overlay-actions .cancel-btn:hover {
         background-color: #c82333;
     }

     /* Styles for the Remove Item button within the table */
     .remove-item-btn {
         background-color: #dc3545; /* Red */
         color: white;
         border: none;
         padding: 4px 8px;
         text-align: center;
         text-decoration: none;
         display: inline-block;
         font-size: 12px;
         margin: 0;
         cursor: pointer;
         border-radius: 4px;
     }
     .remove-item-btn:hover {
         background-color: #c82333;
     }


     /* --- Added CSS for the Done button --- */
     .done-btn {
         background-color: #4CAF50; /* Green background */
         color: white; /* White text */
         border: none;
         padding: 8px 15px;
         text-align: center;
         text-decoration: none;
         display: inline-block;
         font-size: 14px;
         margin: 4px 2px;
         cursor: pointer;
         border-radius: 4px; /* Slightly rounded corners */
     }

     /* Optional: Add hover effect */
     .done-btn:hover {
         background-color: #45a049; /* Darker green on hover */
     }

     /* Style for the new duplicated button (RED) */
     .done-btn-duplicate {
         background-color: #dc3545; /* Red background */
         color: white;
         border: none;
         padding: 8px 15px;
         text-align: center;
         text-decoration: none;
         display: inline-block;
         font-size: 14px;
         margin: 4px 2px;
         cursor: pointer;
         border-radius: 4px;
     }

     .done-btn-duplicate:hover {
         background-color: #c82333; /* Darker red on hover */
     }

     /* Style to contain both buttons in the same cell */
     .action-buttons-container {
         display: flex;
         gap: 5px; /* Space between buttons */
         justify-content: center; /* Center the buttons if needed */
     }

    </style>
</head>
<body>

<!-- Header Section with Admin Name -->
<div class="header">
    <div class="user-info">
        <i class="fas fa-user"></i>
        <span>Hello, Admin</span>
    </div>
</div>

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

<div class="main-content">
    <h2>Approved Order Details</h2> <!-- Title might need adjustment based on what this page *really* shows now -->

    <div class="top-controls">
        <div class="filter-section">
            <label for="filter-date">Filter by Date:</label>
            <input type="date" id="filter-date">
        </div>

        <div class="search-section">
            <label for="search-bar">Search:</label>
            <input type="text" id="search-bar" placeholder="Search by Name, ID, Contact, or GCash Ref.">
        </div>
    </div>

    <table class="customer-table">
        <thead>
            <tr>
                <th>Transaction ID</th>
                <th>Name</th>
                <th>Order Summary</th>
                <th>Total Amount</th>
                <th>Transaction Date</th>
                <th>GCash Reference Number</th>
                <th>Contact</th>
                <th>Action</th> <!-- Changed from Status to Action -->
            </tr>
        </thead>
        <tbody id="order-table-body">
            <!-- Table rows will be populated by JavaScript -->
        </tbody>
    </table>
</div>

<!-- Overlay Box for Customer Order Details -->
<div id="overlay" class="overlay">
    <div class="overlay-content view-mode"> <!-- Add view-mode class initially -->
        <span id="close-overlay" class="close-btn">×</span>
        <h3>Order Details for <span id="customer-name">Loading...</span></h3>

        <!-- Hidden input to store transaction number -->
        <input type="hidden" id="overlay-transaction-number" value="">

        <div class="order-info-section">
            <div class="delivery-address-container">
                <p><strong>Address:</strong> <span id="customer-address">Loading...</span></p>
            </div>
            <div class="delivery-date-container">
                <p><strong>Delivery Date:</strong> <span id="delivery-date">Loading...</span></p>
            </div>
            <div class="delivery-time-container">
                <p><strong>Delivery Time:</strong> <span id="delivery-time">Loading...</span></p>
             </div>
             <!-- Removed GCash Ref and Phone from overlay -->
        </div>

        <!-- This is the container for the order items table -->
        <div id="order-details-container">
             <!-- The order items table will be inserted here by the JavaScript -->
        </div>

        <p><strong>Total Order Amount:</strong> ₱<span id="total-payment">0.00</span></p>

        <!-- Action Buttons for the overlay -->
        <div class="overlay-actions">
            <button class="edit-btn">Edit Order</button>
            <button class="add-item-btn">Add Item</button>
            <button class="save-btn">Save Changes</button>
            <button class="cancel-btn">Cancel</button>
        </div>

    </div>
</div>

<!-- Bootstrap JS and jQuery (optional) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<!-- Your JavaScript goes here -->
<script>
// Pass the PHP fetched orders data and all item data to JavaScript
const allOrders = <?php echo $orders_json; ?>; // These are the main order summaries (from 'order_items' table)
const allOrderItems = <?php echo $all_order_items_json; ?>; // All individual items from 'order_items' table, grouped by transaction number
// Use the inventory data fetched from the 'inventory' table
const inventoryCategories = <?php echo $inventory_categories_json; ?>;
const inventoryProductsByCategory = <?php echo $inventory_products_by_category_json; ?>;


let displayedOrders = []; // Initialize as empty, will be filled on DOMContentLoaded

console.log("Script loaded. allOrders (from 'order_items' table):", allOrders);
console.log("Script loaded. allOrderItems (grouped from 'order_items' table):", allOrderItems);
console.log("Script loaded. inventoryCategories:", inventoryCategories);
console.log("Script loaded. inventoryProductsByCategory:", inventoryProductsByCategory);


// Function to display orders in the table
function displayOrders(ordersToDisplay) {
    console.log("displayOrders called with:", ordersToDisplay.length, "orders");
    const tableBody = document.getElementById('order-table-body');
    if (!tableBody) {
        console.error("Error: Table body element '#order-table-body' not found!");
        return;
    }

    tableBody.innerHTML = ''; // Clear existing table rows

    if (ordersToDisplay.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No pending orders found.</td></tr>';
        console.log("No pending orders to display.");
        return;
    }

    let rowsHtml = '';
    ordersToDisplay.forEach(order => {
        rowsHtml += `
            <tr data-transaction-number="${order.transaction_number}">
                <td>${order.transaction_number}</td>
                <td>${order.name}</td>
                <td>
                    <a href="javascript:void(0);" class="view-btn"
                       data-transaction-number="${order.transaction_number || ''}"
                       data-name="${order.name || ''}"
                       data-address="${order.address || ''}"
                       data-delivery-date="${order.delivery_date || ''}"
                       data-delivery-time="${order.delivery_time || ''}"
                       data-total-amount="${order.total_order_amount_raw || 0}"
                       data-gcash-reference="${order.gcash_reference_number || ''}"
                       data-phone="${order.phone || ''}"
                       >VIEW</a>
                </td>
                <td>${order.total_order_amount_formatted || '₱0.00'}</td>
                <td>${order.transaction_date_formatted || 'N/A'}</td>
                <td>${order.gcash_reference_number || 'N/A'}</td>
                <td>${order.phone || 'N/A'}</td>
                <td>
                    <div class="action-buttons-container">
                        <button class="done-btn" data-transaction-number="${order.transaction_number}">Done</button>
                        <button class="done-btn-duplicate" data-transaction-number="${order.transaction_number}">Cancel</button>
                    </div>
                </td>
            </tr>
        `;
    });

    tableBody.innerHTML = rowsHtml;

    console.log("Table body updated. Calling attachActionListeners...");
    attachActionListeners(); // Attach listeners after adding rows
}

// Function to filter orders based on search and date inputs
function filterOrders() {
    console.log("filterOrders called.");
    const searchTermInput = document.getElementById('search-bar');
    const filterDateInput = document.getElementById('filter-date');

    if (!searchTermInput || !filterDateInput) {
        console.error("Error: Search or Date filter input element not found!");
        return;
    }

    const searchTerm = searchTermInput.value.toLowerCase();
    const filterDate = filterDateInput.value; // YYYY-MM-DD format

    const filtered = allOrders.filter(order => {
        const transactionNumber = order.transaction_number ? String(order.transaction_number).toLowerCase() : '';
        const name = order.name ? order.name.toLowerCase() : '';
        const phone = order.phone ? order.phone.toLowerCase() : '';
        const gcashRef = order.gcash_reference_number ? order.gcash_reference_number.toLowerCase() : '';
        const transactionDateFormatted = order.transaction_date_formatted || '';

        const matchesSearch =
            transactionNumber.includes(searchTerm) ||
            name.includes(searchTerm) ||
            phone.includes(searchTerm) ||
            gcashRef.includes(searchTerm);

        const matchesDate = filterDate === '' || transactionDateFormatted === formatDateForDisplay(filterDate);

        return matchesSearch && matchesDate;
    });

    displayedOrders = filtered;
    console.log("Filter applied. Displaying", displayedOrders.length, "orders.");
    displayOrders(displayedOrders);
}

// Helper function to format YYYY-MM-DD date to MM/DD/YYYY for comparison
function formatDateForDisplay(dateString) {
    if (!dateString) return '';
     if (!/^\d{4}-\d{2}-\d{2}$/.test(dateString)) {
        console.warn("formatDateForDisplay received unexpected date format:", dateString);
        return '';
    }
    const [year, month, day] = dateString.split('-');
    return `${month}/${day}/${year}`;
}


// Function to attach event listeners to the 'VIEW' and 'Done' buttons
function attachActionListeners() {
    console.log("attachActionListeners called.");

    // Attach View button listeners
    const viewButtons = document.querySelectorAll('#order-table-body .view-btn');
    console.log("Found", viewButtons.length, "view buttons.");
    viewButtons.forEach(button => {
        button.removeEventListener('click', handleViewButtonClick); // Prevent duplicates
        button.addEventListener('click', handleViewButtonClick);
    });

    // Attach Done button listeners (original)
    const doneButtons = document.querySelectorAll('#order-table-body .done-btn');
    console.log("Found", doneButtons.length, "done buttons.");
    doneButtons.forEach(button => {
        button.removeEventListener('click', handleDoneButtonClick); // Prevent duplicates
        button.addEventListener('click', handleDoneButtonClick);
    });

    // Attach duplicated Cancel button listeners (using the class 'done-btn-duplicate')
    const cancelDuplicateButtons = document.querySelectorAll('#order-table-body .done-btn-duplicate');
    console.log("Found", cancelDuplicateButtons.length, "duplicated cancel buttons.");
    cancelDuplicateButtons.forEach(button => {
        button.removeEventListener('click', handleCancelDuplicateButtonClick); // Prevent duplicates
        button.addEventListener('click', handleCancelDuplicateButtonClick);
    });


    console.log("Finished attaching action listeners.");
}

// Handler for the 'VIEW' button click
function handleViewButtonClick(event) {
    console.log("View button clicked!");
    event.preventDefault();

    const button = event.target;
    const transactionNumber = button.dataset.transactionNumber;

    const customerName = button.dataset.name;
    const customerAddress = button.dataset.address;
    const deliveryDate = button.dataset.deliveryDate;
    const deliveryTime = button.dataset.deliveryTime;
    const totalAmount = button.dataset.totalAmount;
     // We still retrieve these from the data attributes, but won't display them in the overlay
    const gcashReference = button.dataset.gcashReference;
    const phone = button.dataset.phone;


    console.log("Clicked button data:", {
        transactionNumber,
        customerName,
        customerAddress,
        deliveryDate,
        deliveryTime,
        totalAmount,
         // You can keep these in the console log for debugging if needed
        gcashReference,
        phone
    });

    if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing or empty from data attribute!");
        alert("Could not retrieve transaction details due to missing ID.");
        return;
    }

    // Get the items for this specific transaction number from the pre-fetched data
    const itemsForTransaction = allOrderItems[transactionNumber] || [];
    console.log(`Found ${itemsForTransaction.length} items for transaction ${transactionNumber}`);

    // Display the overlay with the fetched items (GCash Ref and Phone are NOT passed to displayOrderItemsOverlay)
    displayOrderItemsOverlay(transactionNumber, customerName, customerAddress, deliveryDate, deliveryTime, totalAmount, itemsForTransaction);
}

// Handler for the original 'Done' button click
function handleDoneButtonClick(event) {
    console.log("Done button clicked!");
    const button = event.target;
    const transactionNumber = button.dataset.transactionNumber;

     if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing from data attribute for Done button!");
        alert("Could not process order due to missing ID.");
        return;
    }

    // Determine which button was clicked for the confirmation message
    const buttonText = button.textContent; // Get the text content of the button ("Done")

    if (confirm(`Are you sure you want to mark order ${transactionNumber} as ${buttonText}? This will move it to completed orders.`)) {
        // Send an AJAX request to a PHP script to handle the "Done" action
        fetch('done_order.php', { // <<< This is the PHP file
            method: 'POST',
            headers: {
                // Use standard form encoding if your PHP expects $_POST
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'transaction_number=' + encodeURIComponent(transactionNumber) // Send only the transaction number
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(data.message); // Display the success message from PHP
                 // Remove the row from the current table
                 const rowToRemove = document.querySelector(`tr[data-transaction-number="${transactionNumber}"]`);
                 if (rowToRemove) {
                     rowToRemove.remove();
                     console.log(`Row for transaction ${transactionNumber} removed from table.`);
                     // Update the displayedOrders array as well
                     displayedOrders = displayedOrders.filter(order => order.transaction_number !== transactionNumber);
                     if (displayedOrders.length === 0) {
                         const tableBody = document.getElementById('order-table-body');
                         if (tableBody) {
                              tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No pending orders found.</td></tr>';
                         }
                     }
                 } else {
                     console.warn(`Could not find table row for transaction ${transactionNumber} to remove after successful Done action.`);
                 }
            } else {
                 alert('Error marking order as Done: ' + (data.message || 'Unknown error'));
                 console.error('Marking order as Done failed:', data.message);
            }
        })
        .catch(error => {
            console.error('Error during AJAX request for Done:', error);
            alert('An error occurred while trying to mark the order as Done.');
        });
    }
}

// Handler for the duplicated 'Cancel' button click (NEW FUNCTION)
function handleCancelDuplicateButtonClick(event) {
    console.log("Cancel button clicked!"); // Log reflects the button text
    const button = event.target;
    const transactionNumber = button.dataset.transactionNumber;

     if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing from data attribute for Cancel button!");
        alert("Could not process order due to missing ID.");
        return;
    }

    // The confirmation message should reflect the "Cancel" action
    if (confirm(`Are you sure you want to cancel order ${transactionNumber}? This will mark it as cancelled.`)) {
        // Send an AJAX request to a PHP script to handle the "Cancel" action
        // You will likely need a NEW PHP file or modify your existing done_order.php
        // to handle a different status (e.g., 'cancelled' instead of 'completed').
        // For this example, I'll assume a new file `cancel_order.php`.
        fetch('cancel_inorder.php', { // <<< You NEED to create this PHP file
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'transaction_number=' + encodeURIComponent(transactionNumber) // Send only the transaction number
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(data.message); // Display the success message from PHP
                 // Remove the row from the current table
                 const rowToRemove = document.querySelector(`tr[data-transaction-number="${transactionNumber}"]`);
                 if (rowToRemove) {
                     rowToRemove.remove();
                     console.log(`Row for transaction ${transactionNumber} removed from table.`);
                     // Update the displayedOrders array as well
                     displayedOrders = displayedOrders.filter(order => order.transaction_number !== transactionNumber);
                     if (displayedOrders.length === 0) {
                         const tableBody = document.getElementById('order-table-body');
                         if (tableBody) {
                              tableBody.innerHTML = '<tr><td colspan="8" style="text-align:center;">No pending orders found.</td></tr>';
                         }
                     }
                 } else {
                     console.warn(`Could not find table row for transaction ${transactionNumber} to remove after successful Cancel action.`);
                 }
            } else {
                 alert('Error marking order as Cancelled: ' + (data.message || 'Unknown error')); // Update alert message
                 console.error('Marking order as Cancelled failed:', data.message); // Update console message
            }
        })
        .catch(error => {
            console.error('Error during AJAX request for Cancel:', error); // Update console message
            alert('An error occurred while trying to mark the order as Cancelled.'); // Update alert message
        });
    }
}


// Function to display order items in the overlay as a table, grouping by category and product in view mode
function displayOrderItemsOverlay(transactionNumber, customerName, customerAddress, deliveryDate, deliveryTime, totalAmount, items) {
    console.log("displayOrderItemsOverlay called for transaction:", transactionNumber);

    // Set general order info
    document.getElementById('customer-name').textContent = customerName || 'N/A';
    document.getElementById('customer-address').textContent = customerAddress || 'N/A';
    document.getElementById('delivery-date').textContent = deliveryDate || 'N/A';
    document.getElementById('delivery-time').textContent = deliveryTime || 'N/A';
    document.getElementById('total-payment').textContent = parseFloat(totalAmount || 0).toFixed(2);

    // Store the transaction number in the hidden input
    document.getElementById('overlay-transaction-number').value = transactionNumber;

    const orderDetailsContainer = document.getElementById('order-details-container');
    const overlayContent = document.querySelector('#overlay .overlay-content');

    if (!orderDetailsContainer || !overlayContent) {
         console.error("Error: '#order-details-container' or '.overlay-content' not found for order items!");
         return;
    }

    orderDetailsContainer.innerHTML = ''; // Clear previous content

    if (!items || items.length === 0) {
        orderDetailsContainer.innerHTML = '<p>No items found for this order.</p>';
    } else {
        // Store the raw items data in the container for easy access in edit mode
        orderDetailsContainer.dataset.rawItems = JSON.stringify(items);

        // Initially display the grouped view
        renderGroupedItemsTable(items);
    }

    // Set the overlay to view mode initially
    overlayContent.classList.remove('edit-mode');
    overlayContent.classList.add('view-mode');

    // Show the overlay
    const overlayElement = document.getElementById('overlay');
     if (overlayElement) {
         overlayElement.style.display = 'flex'; // Use flex to center content
         console.log("Overlay displayed in view mode.");
     } else {
         console.error("Error: Overlay element '#overlay' not found!");
     }
}

// Function to render the order items table in the grouped view mode
function renderGroupedItemsTable(items) {
     console.log("Rendering grouped items table...");
    const orderDetailsContainer = document.getElementById('order-details-container');
    if (!orderDetailsContainer) {
        console.error("Error: '#order-details-container' not found for rendering grouped table!");
        return;
    }

    // --- Group items by Category and Product ---
    const groupedItems = items.reduce((acc, item) => {
        const key = `${item.category}-${item.product}`; // Create a unique key
        if (!acc[key]) {
            acc[key] = {
                category: item.category,
                product: item.product,
                quantity: 0,
                price: parseFloat(item.price || 0), // Assuming price is consistent for same product
                total_amount: 0 // Will sum up total_amount
            };
        }
        acc[key].quantity += parseInt(item.quantity || 0);
        acc[key].total_amount += parseFloat(item.total_amount || 0); // Sum individual item total_amounts
        return acc;
    }, {});

    // Convert grouped items back to an array for easier iteration
    const itemsToDisplay = Object.values(groupedItems);
    console.log("Grouped items for display:", itemsToDisplay);

    // --- Generate the table HTML for grouped view ---
    let tableHtml = `
        <table class="order-items-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price (Per Item)</th>
                     <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
    `;

    itemsToDisplay.forEach(item => { // Iterate over the grouped items
        const category = item.category || 'N/A';
        const product = item.product || 'N/A';
        const quantity = item.quantity || 0; // Use the summed quantity
        const price = parseFloat(item.price || 0); // Use the price from one of the original items (assuming it's consistent)
        const subtotal = parseFloat(item.total_amount || 0); // Use the summed total amount

        tableHtml += `
            <tr>
                <td>${escapeHTML(category)}</td> <!-- Escape HTML for safety -->
                <td>${escapeHTML(product)}</td> <!-- Escape HTML for safety -->
                <td>${quantity}</td> <!-- Display the summed quantity -->
                <td>₱${price.toFixed(2)}</td>
                <td>₱${subtotal.toFixed(2)}</td>
            </tr>
        `;
    });

    tableHtml += `
            </tbody>
        </table>
    `;
    // --- End of table creation ---

    orderDetailsContainer.innerHTML = tableHtml;
     console.log("Grouped items table rendered.");
}

// Function to render the order items table in the edit mode (individual rows)
function renderEditItemsTable(items) {
     console.log("Rendering edit items table...");
    const orderDetailsContainer = document.getElementById('order-details-container');
    if (!orderDetailsContainer) {
        console.error("Error: '#order-details-container' not found for rendering edit table!");
        return;
    }

    // --- Generate the table HTML for edit mode ---
    let tableHtml = `
        <table class="order-items-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                    <th>Total</th>
                    <th class="edit-input">Action</th> <!-- Add action column in edit mode -->
                </tr>
            </thead>
            <tbody>
    `;

    items.forEach(item => {
        const itemId = item.id; // Get the item ID
        const category = item.category || '';
        const product = item.product || '';
        const quantity = item.quantity || 0;
        const price = parseFloat(item.price || 0).toFixed(2); // Use item's price for initial display
        const totalItemAmount = parseFloat(item.total_amount || 0).toFixed(2);


        tableHtml += `
            <tr data-item-id="${itemId}">
                <td>
                    <span class="view-text">${category || 'N/A'}</span>
                    <select class="edit-input item-category">
                        <option value="">Select Category</option>
                        ${inventoryCategories.map(cat => `<option value="${cat}" ${cat === category ? 'selected' : ''}>${escapeHTML(cat)}</option>`).join('')}
                    </select>
                </td>
                <td>
                    <span class="view-text">${product || 'N/A'}</span>
                     <select class="edit-input item-product">
                        <option value="">Select Product</option>
                         <!-- Options will be populated by JavaScript when category changes -->
                     </select>
                </td>
                <td>
                    <span class="view-text">${quantity}</span>
                    <input type="number" class="edit-input item-quantity" value="${quantity}" min="1">
                </td>
                <td>
                    <span class="view-text">₱${price}</span>
                     <!-- Price input is read-only and updated based on product selection -->
                    <input type="text" class="edit-input item-price" value="${price}" readonly>
                </td>
                 <td>
                     <span class="view-text">₱${totalItemAmount}</span>
                     <!-- Total input is read-only -->
                     <input type="text" class="edit-input item-total" value="${totalItemAmount}" readonly>
                 </td>
                <td class="edit-input">
                    <button class="remove-item-btn">Remove</button>
                </td>
            </tr>
        `;
    });

    tableHtml += `
            </tbody>
        </table>
    `;
    // --- End of table creation ---

    orderDetailsContainer.innerHTML = tableHtml;
    console.log("Edit items table rendered.");

     // *** Populate product dropdowns for existing items and attach listeners ***
     orderDetailsContainer.querySelectorAll('tbody tr').forEach(row => {
        const categorySelect = row.querySelector('.item-category');
        // Need to get the original product name for this row from the items array passed to the function
        const itemId = row.dataset.itemId;
         // Find the corresponding item in the original items array
        const originalItem = items.find(item => String(item.id) === itemId);
        const originalProduct = originalItem ? originalItem.product : '';
        const originalPrice = originalItem ? parseFloat(originalItem.price || 0) : 0; // Get original price

        if (categorySelect) {
             // Populate product dropdown based on the selected/existing category
             // Pass the original product name AND the original price
            populateProductDropdown(categorySelect, originalProduct, originalPrice);
             // Attach listener to this row's category dropdown
             categorySelect.addEventListener('change', handleCategoryChange);
        } else {
             console.warn("Category select not found for row with item ID:", itemId);
        }

        // Attach listeners to this row's other elements (product, quantity, remove)
         const productSelect = row.querySelector('.item-product');
         const quantityInput = row.querySelector('.item-quantity');
         const removeButton = row.querySelector('.remove-item-btn');

         if (productSelect) productSelect.addEventListener('change', updateItemPriceAndTotal);
         if (quantityInput) quantityInput.addEventListener('input', updateItemTotal);
         if (removeButton) removeButton.addEventListener('click', handleRemoveItemButtonClick);
     });

     // Calculate and display the initial total when the edit table is shown
     // This is important even for edit mode to reflect the total of items *currently* in the table
     calculateOverallTotal();
     console.log("Listeners attached to edit table rows.");
}


// Function to populate the product dropdown based on selected category (MODIFIED again)
function populateProductDropdown(categorySelectElement, selectedProductName = '', originalPrice = 0) {
    const productSelectElement = categorySelectElement.closest('tr').querySelector('.item-product');
    const itemPriceInput = categorySelectElement.closest('tr').querySelector('.item-price');
    const itemTotalInput = categorySelectElement.closest('tr').querySelector('.item-total');


    if (!productSelectElement || !itemPriceInput || !itemTotalInput) {
        console.error("Required elements (product select, price input, total input) not found in row.");
        return;
    }

    // Clear existing options
    productSelectElement.innerHTML = '<option value="">Select Product</option>';

    const selectedCategory = categorySelectElement.value;

    // Get the products for the selected category from the inventory data
    const productsForCategory = inventoryProductsByCategory[selectedCategory] || [];
    console.log(`Populating products for category "${selectedCategory}":`, productsForCategory);


    let foundMatchingProduct = false; // Flag to track if the original product was found in the new list

    productsForCategory.forEach(product => {
         const option = document.createElement('option');
         option.value = product.name;
         option.textContent = escapeHTML(product.name); // Escape HTML for safety
         option.dataset.price = product.price; // Store price in data attribute
          // Select the option if it matches the selectedProductName
         if (product.name === selectedProductName) {
             option.selected = true;
             foundMatchingProduct = true; // Mark that the original product was found
         }
         productSelectElement.appendChild(option);
     });

     // --- Handle Price and Total Initialization ---
     // If this is for an *existing* item and the original product was found in the new dropdown list:
     // Keep the original price and total initially. The user can trigger recalculation by changing quantity/product.
     if (selectedProductName !== '' && foundMatchingProduct) {
         // The price input was already set to the original price in renderEditItemsTable
         // No need to change it here unless the selectedProductName wasn't found.
         console.log(`Existing product "${selectedProductName}" found. Keeping original price.`);
         // The total will also be correct initially based on the original price and quantity.
     } else if (selectedProductName !== '' && !foundMatchingProduct) {
         // This scenario means the original product for this item is NOT in the current inventory
         // under the selected category. This is an edge case, but we should handle it.
         // Maybe keep the original price/total but highlight that the product isn't current?
         // For now, let's just leave the original price/total as rendered by renderEditItemsTable.
         // If the user changes the category, the product dropdown will reset and price/total will go to 0.
          console.warn(`Original product "${selectedProductName}" not found in inventory for category "${selectedCategory}".`);
         // The price and total inputs will retain their initial values from renderEditItemsTable.
     }
     else {
         // This is for a *new* item row OR an existing item where the category was changed.
         // Reset the price and total inputs to 0.00 because no product is selected yet.
         console.log("No product selected initially (new item or category changed). Resetting price/total.");
         itemPriceInput.value = '0.00';
         itemTotalInput.value = '0.00';
          // Recalculate overall total to reflect the 0.00 for this row
          calculateOverallTotal();
     }


     // Attach change listener to the product select AFTER populating options
     // This listener *will* trigger updateItemPriceAndTotal when the user manually changes the product.
     productSelectElement.addEventListener('change', updateItemPriceAndTotal);

}


// Handler for Category dropdown change (STILL MODIFIED)
function handleCategoryChange(event) {
    console.log("Category dropdown changed.");
    const categorySelectElement = event.target;
    // When category changes, repopulate the product dropdown.
    // We don't pass a selectedProductName or originalPrice here because the user is changing the category.
    // The product dropdown will reset to "Select Product", and the price/total will reset to 0.00
    // This is handled within populateProductDropdown when selectedProductName is empty.
    populateProductDropdown(categorySelectElement);
     // populateProductDropdown will handle resetting price/total and recalculating total
}


// Function to update item price and total when product changes (SAME)
function updateItemPriceAndTotal(event) {
     console.log("Product dropdown changed.");
    const selectElement = event.target;
    const selectedOption = selectElement.options[selectElement.selectedIndex]; // Get the selected option element
    const itemRow = selectElement.closest('tr'); // Get the parent row
    const itemPriceInput = itemRow.querySelector('.item-price');
    const itemQuantityInput = itemRow.querySelector('.item-quantity');
    const itemTotalInput = itemRow.querySelector('.item-total');

    // Get the price from the data attribute of the selected option
    // Use 0 if no option is selected or data-price is missing/invalid
    const price = selectedOption && selectedOption.dataset.price ? parseFloat(selectedOption.dataset.price) : 0;
    const quantity = parseInt(itemQuantityInput.value) || 0;
    const total = price * quantity;

    if (itemPriceInput) itemPriceInput.value = price.toFixed(2);
    if (itemTotalInput) itemTotalInput.value = total.toFixed(2);

     // Recalculate overall total
     calculateOverallTotal();
     console.log(`Item total updated: ${total.toFixed(2)}. Recalculating overall total.`);
}

// Function to update item total when quantity changes (SAME)
function updateItemTotal(event) {
     console.log("Quantity input changed.");
    const quantityInput = event.target;
    const itemRow = quantityInput.closest('tr'); // Get the parent row
    const itemPriceInput = itemRow.querySelector('.item-price');
    const itemTotalInput = itemRow.querySelector('.item-total');

    const quantity = parseInt(quantityInput.value) || 0;
    const price = parseFloat(itemPriceInput.value) || 0; // Use the value from the price input
    const total = price * quantity;

    if (itemTotalInput) itemTotalInput.value = total.toFixed(2);

     // Recalculate overall total
     calculateOverallTotal();
     console.log(`Item total updated: ${total.toFixed(2)}. Recalculating overall total.`);
}

// Function to calculate and update the overall total in the overlay (SAME)
function calculateOverallTotal() {
     console.log("Calculating overall total...");
    const itemTotalInputs = document.querySelectorAll('#order-details-container .item-total');
    let overallTotal = 0;
    itemTotalInputs.forEach(input => {
         // Only include totals from visible rows (not marked for removal)
         if (!input.closest('tr').classList.contains('removed-item')) {
             overallTotal += parseFloat(input.value) || 0;
         }
    });
    document.getElementById('total-payment').textContent = overallTotal.toFixed(2);
     console.log("Overall total updated:", overallTotal.toFixed(2));
}


// Function to close the overlay (SAME)
function closeOverlay() {
    console.log("closeOverlay called.");
    const overlayElement = document.getElementById('overlay');
    if (overlayElement) {
        overlayElement.style.display = 'none';
        // Reset overlay to view mode when closed
        const overlayContent = document.querySelector('#overlay .overlay-content');
        if (overlayContent) {
             overlayContent.classList.remove('edit-mode');
             overlayContent.classList.add('view-mode');
        }
         // Clear the hidden transaction number and stored raw items
         document.getElementById('overlay-transaction-number').value = '';
         const orderDetailsContainer = document.getElementById('order-details-container');
         if(orderDetailsContainer) orderDetailsContainer.dataset.rawItems = ''; // Clear stored data
    } else {
        console.error("Error: Overlay element '#overlay' not found for closing!");
    }
}

// --- Overlay Action Button Handlers (SAME) ---

// Handler for the 'Edit Order' button (SAME)
function handleEditButtonClick() {
    console.log("Edit Order button clicked.");
    const overlayContent = document.querySelector('#overlay .overlay-content');
    const orderDetailsContainer = document.getElementById('order-details-container');

    if (!overlayContent || !orderDetailsContainer) {
         console.error("Overlay content or details container not found to switch mode.");
         return;
    }

    // Retrieve the raw item data stored when the overlay was opened
    const rawItemsJson = orderDetailsContainer.dataset.rawItems;
    if (!rawItemsJson) {
         console.error("Raw item data not found for editing.");
         alert("Could not load order details for editing.");
         return;
    }
    const rawItems = JSON.parse(rawItemsJson);

    // Render the table in edit mode with individual rows
    renderEditItemsTable(rawItems);

    // Switch overlay class to edit mode
    overlayContent.classList.remove('view-mode');
    overlayContent.classList.add('edit-mode');
    console.log("Overlay switched to edit mode.");

    // Listeners for edit mode are attached within renderEditItemsTable
}

// Handler for the 'Add Item' button (SAME)
function handleAddItemButtonClick() {
    console.log("Add Item button clicked.");
    const tableBody = document.querySelector('#order-details-container .order-items-table tbody');
    if (!tableBody) {
        console.error("Order items table body not found for adding item.");
        return;
    }

    // Create a new row HTML with inputs and a remove button
    const newRowHtml = `
        <tr class="new-item"> <!-- Add a class to identify new items -->
             <td>
                <select class="edit-input item-category">
                    <option value="">Select Category</option>
                    ${inventoryCategories.map(cat => `<option value="${cat}">${escapeHTML(cat)}</option>`).join('')}
                </select>
            </td>
            <td>
                 <select class="edit-input item-product">
                    <option value="">Select Product</option>
                     <!-- Options will be populated by JavaScript when category changes -->
                 </select>
            </td>
            <td>
                <input type="number" class="edit-input item-quantity" value="1" min="1">
            </td>
            <td>
                 <input type="text" class="edit-input item-price" value="0.00" readonly>
            </td>
             <td>
                 <input type="text" class="edit-input item-total" value="0.00" readonly>
             </td>
            <td class="edit-input">
                <button class="remove-item-btn">Remove</button>
            </td>
        </tr>
    `;

    // Append the new row to the table body
    tableBody.insertAdjacentHTML('beforeend', newRowHtml);
    console.log("New item row added.");

    // Attach listeners to the new row's inputs and remove button
    const newRow = tableBody.lastElementChild; // Get the newly added row
     if (newRow) {
        const categorySelect = newRow.querySelector('.item-category');
        const productSelect = newRow.querySelector('.item-product');
        const quantityInput = newRow.querySelector('.item-quantity');
        const removeButton = newRow.querySelector('.remove-item-btn');

        // Note: We don't need to pass originalPrice/selectedProductName for a NEW item
        if (categorySelect) categorySelect.addEventListener('change', handleCategoryChange);
        // Product select listener is attached within populateProductDropdown
        if (quantityInput) quantityInput.addEventListener('input', updateItemTotal);
        if (removeButton) removeButton.addEventListener('click', handleRemoveItemButtonClick);

         console.log("Attached listeners to new item row.");
         // Manually trigger change on category select to populate product dropdown
         if(categorySelect) {
             // Use a timeout to ensure listeners are attached before triggering
             setTimeout(() => {
                  const event = new Event('change');
                  categorySelect.dispatchEvent(event);
             }, 0);
         }
     } else {
         console.error("Could not find the newly added row to attach listeners.");
     }

     // Recalculate total after adding an item (initially 0, but good practice)
     calculateOverallTotal();
}

// Handler for the 'Save Changes' button (SAME)
function handleSaveButtonClick() {
    console.log("Save Changes button clicked.");

    const transactionNumber = document.getElementById('overlay-transaction-number').value;
     if (!transactionNumber) {
         alert("Cannot save changes: Transaction number is missing.");
         console.error("Transaction number missing for save operation.");
         return;
     }

    const orderItems = [];
    const rows = document.querySelectorAll('#order-details-container .order-items-table tbody tr');

    let validationPassed = true; // Flag to track validation status

    rows.forEach(row => {
        const itemId = row.dataset.itemId || null; // null for new items
        const isRemoved = row.classList.contains('removed-item');

        // Only process rows that are not marked for removal, or are existing items marked for removal
        // Validation is skipped for items marked for removal.
        if (!isRemoved || itemId !== null) {
             const categorySelect = row.querySelector('.item-category');
             const productSelect = row.querySelector('.item-product');
             const quantityInput = row.querySelector('.item-quantity');
             const priceInput = row.querySelector('.item-price'); // Get the price input value
             const totalInput = row.querySelector('.item-total'); // Get the total input value


             const itemData = {
                 id: itemId, // Pass the existing ID or null for new items
                 transaction_number: transactionNumber, // Associate with the current transaction
                 category: categorySelect ? categorySelect.value : '', // Get selected category
                 product: productSelect ? productSelect.value : '', // Get selected product
                 quantity: quantityInput ? parseInt(quantityInput.value) || 0 : 0, // Get quantity
                 price: priceInput ? parseFloat(priceInput.value) || 0 : 0, // Get price
                 total_amount: totalInput ? parseFloat(totalInput.value) || 0 : 0, // Get total amount
                 _is_removed: isRemoved // Indicate if this existing item should be removed
             };

             // Basic validation for new/updated items (skip validation for items marked for removal)
             if (!isRemoved) {
                 if (!itemData.category || itemData.category.trim() === '' || !itemData.product || itemData.product.trim() === '' || itemData.quantity <= 0 || itemData.price <= 0) {
                     alert("Please ensure all items have a selected category, product, quantity > 0, and valid price.");
                     console.error("Validation failed for item:", itemData);
                     validationPassed = false; // Set flag to false
                     // Do NOT return here, continue checking other rows to report all issues if needed
                 }
             }

             // Only push itemData if validation passed for non-removed items, or if it's an existing item marked for removal
             if (validationPassed || (isRemoved && itemId !== null)) {
                  // If validation failed overall, this check prevents adding invalid items
                  // However, we need to collect all items (including those marked for removal)
                  // to send to the backend for processing. The backend should handle the deletion
                  // of items where _is_removed is true and id is not null.
                  // So, let's push all items, but only continue if validationPassed is true overall.
                  orderItems.push(itemData);
             }
        }
    });

     // If validation failed for any item, stop the save process
    if (!validationPassed) {
        console.error("Validation failed. Save aborted.");
        return;
    }

    // Filter out items that were marked for removal and are new (they shouldn't be sent)
    const itemsToSend = orderItems.filter(item => !(item._is_removed && item.id === null));


    console.log("Data to send for save:", itemsToSend);

    // Send the data to save_order.php via AJAX
    fetch('save_order.php', { // <<< You NEED to create this PHP file
        method: 'POST',
        headers: {
            'Content-Type': 'application/json', // Send as JSON
        },
        body: JSON.stringify({ transaction_number: transactionNumber, items: itemsToSend })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Order updated successfully!');
            console.log('Save successful:', data);
            // Refresh the table or update the data locally
            // For simplicity, let's just close the overlay and suggest a page refresh or a more complex data update.
            closeOverlay();
             // A more robust solution would update the allOrderItems and allOrders arrays
             // based on the response from save_order.php and then call displayOrders(displayedOrders);
             // For now, a simple page reload is the easiest way to see changes reflected in the main table.
            location.reload(); // WARNING: This reloads the entire page and loses filter/search state
        } else {
            alert('Error saving order: ' + (data.message || 'Unknown error'));
            console.error('Save failed:', data.message);
        }
    })
    .catch(error => {
        console.error('Error during AJAX request for Save:', error);
        alert('An error occurred while trying to save the order.');
    });

}

// Handler for the 'Cancel' button (SAME)
function handleCancelButtonClick() {
    console.log("Cancel button clicked.");
    // Ask for confirmation before discarding changes
    if (confirm("Are you sure you want to discard changes?")) {
        closeOverlay(); // Simply close the overlay
        // Re-fetch or revert the data if needed, but closing and potentially reloading is often sufficient
    }
}

// Handler for the 'Remove' button next to an item (SAME)
function handleRemoveItemButtonClick(event) {
    console.log("Remove Item button clicked.");
    const button = event.target;
    const row = button.closest('tr');
    if (row) {
         // Mark the row visually (e.g., add a class)
         row.classList.add('removed-item');
         row.style.display = 'none'; // Hide the row visually

         console.log(`Item row with ID ${row.dataset.itemId || 'NEW'} marked for removal.`);

         // Recalculate the total after hiding the row
         calculateOverallTotal();
    } else {
        console.error("Could not find row for remove item button.");
    }
}

// Helper function to escape HTML for displaying text content (SAME)
function escapeHTML(str) {
    if (typeof str !== 'string') return str;
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}


// --- Overlay Button Event Listeners (attached once on DOMContentLoaded) ---
let editButton, addItemButton, saveButton, cancelButton; // Declare variables outside to access them

// --- Logout Confirmation (SAME) ---
function confirmLogout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "logout.php"; // Replace with your logout script path
    }
}


// --- Initial Setup (SAME) ---
document.addEventListener('DOMContentLoaded', () => {
    console.log("DOMContentLoaded fired.");

    // Display the initial set of orders
    displayedOrders = [...allOrders]; // Copy the initial data
    displayOrders(displayedOrders); // This populates the table and attaches action listeners

    // Attach event listeners for search and date filter inputs
    const searchInput = document.getElementById('search-bar');
    const dateInput = document.getElementById('filter-date');

    if (searchInput) {
         searchInput.addEventListener('input', filterOrders);
         console.log("Search input listener attached.");
    } else {
         console.error("Search input element not found!");
    }

    if (dateInput) {
        dateInput.addEventListener('change', filterOrders);
        console.log("Date input listener attached.");
    } else {
        console.error("Date input element not found!");
    }

    // Attach listener to the overlay close button
    const closeButton = document.getElementById('close-overlay');
    if (closeButton) {
        closeButton.addEventListener('click', closeOverlay);
        console.log("Overlay close button listener attached.");
    } else {
        console.error("Close overlay button element '#close-overlay' not found!");
    }

    // Attach listener for clicking outside the overlay
     const overlayElement = document.getElementById('overlay');
     if (overlayElement) {
         overlayElement.addEventListener('click', function(event) {
             // Check if the click target is the overlay itself, not a child element within the content
             if (event.target === overlayElement) {
                 console.log("Clicked outside overlay content, attempting to close.");
                  // Optionally, ask for confirmation if in edit mode
                 const overlayContent = document.querySelector('#overlay .overlay-content');
                 if (overlayContent && overlayContent.classList.contains('edit-mode')) {
                     if (confirm("You have unsaved changes. Discard changes and close?")) {
                        closeOverlay();
                     }
                 } else {
                    closeOverlay();
                 }
             }
         });
         console.log("Overlay click-outside listener attached.");
     } else {
         console.error("Overlay element '#overlay' not found for click-outside listener!");
     }

     // Attach event listeners to overlay action buttons (attached once)
     editButton = document.querySelector('#overlay .edit-btn');
     addItemButton = document.querySelector('#overlay .add-item-btn');
     saveButton = document.querySelector('#overlay .save-btn');
     cancelButton = document.querySelector('#overlay .cancel-btn');

     if (editButton) editButton.addEventListener('click', handleEditButtonClick);
     if (addItemButton) addItemButton.addEventListener('click', handleAddItemButtonClick);
     if (saveButton) saveButton.addEventListener('click', handleSaveButtonClick);
     if (cancelButton) cancelButton.addEventListener('click', handleCancelButtonClick);

     if (!editButton || !addItemButton || !saveButton || !cancelButton) {
         console.error("One or more overlay action buttons not found!");
     } else {
         console.log("Overlay action button listeners attached.");
     }

});

</script>
</body>
</html>