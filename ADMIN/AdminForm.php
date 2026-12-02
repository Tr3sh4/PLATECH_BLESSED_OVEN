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
                        o.transaction_number,
                        o.name,
                        DATE(o.create_at) AS transaction_date_only,
                        o.gcash_reference_number,
                        o.phone,
                        o.address,
                        o.delivery_date,
                        o.delivery_time
                    FROM
                        orders o
                    GROUP BY
                        o.transaction_number, o.name, DATE(o.create_at), o.gcash_reference_number, o.phone, o.address, o.delivery_date, o.delivery_time
                    ORDER BY
                        CASE
                            WHEN o.transaction_number IN ('2505001', '2505002') THEN 0
                            ELSE 1
                        END,
                        CASE
                             WHEN o.transaction_number = '2505001' THEN 0
                             WHEN o.transaction_number = '2505002' THEN 1
                             ELSE 2
                        END,
                        CAST(o.transaction_number AS UNSIGNED) ASC,
                        o.create_at DESC";

$result_main_orders = $conn->query($sql_main_orders);

$orders = [];

if ($result_main_orders) {
    if ($result_main_orders->num_rows > 0) {
        while($row = $result_main_orders->fetch_assoc()) {
            // Fetch total amount for each transaction number from the 'orders' table
            $sql_total_amount = "SELECT SUM(total_amount) AS total_order_amount FROM orders WHERE transaction_number = ?";
            $stmt_total = $conn->prepare($sql_total_amount);
            // Check if prepare was successful
            if ($stmt_total) {
                $stmt_total->bind_param("s", $row['transaction_number']);
                $stmt_total->execute();
                $result_total = $stmt_total->get_result();
                $total_row = $result_total->fetch_assoc();
                $row['total_order_amount'] = $total_row['total_order_amount'] ?? 0;
                $stmt_total->close();
            } else {
                error_log("Error preparing total amount query: " . $conn->error);
                $row['total_order_amount'] = 0; // Default to 0 on error
            }

            $row['total_order_amount_formatted'] = '₱' . number_format($row['total_order_amount'], 2);
            $row['transaction_date_formatted'] = $row['transaction_date_only'] ? date("m/d/Y", strtotime($row['transaction_date_only'])) : 'N/A';
            $row['total_order_amount_raw'] = $row['total_order_amount']; // Keep raw for JS calculations if needed
            $orders[] = $row;
        }
    }
} else {
    error_log("Error fetching main orders: " . $conn->error);
}

// --- Data Fetching Logic for individual order items (all at once, from 'orders' table) ---
// Fetch all individual order items from the 'orders' table
// Assuming the 'orders' table contains the item details with a link back to the main order (e.g., transaction_number)
// If your item details are in a separate table (e.g., order_items), adjust this query accordingly.
// If 'orders' table has an 'id' column for each item row, fetch that: "SELECT id, transaction_number, category, product, quantity, price, total_amount FROM orders ORDER BY create_at ASC";
// If your 'orders' table is structured such that EACH ROW IS AN ITEM, then you don't need 'order_items' table,
// and the previous save/edit logic needs to be adjusted to work directly on the 'orders' table rows.
// For now, assuming 'orders' table is the source for both summary and item details.
$sql_all_items = "SELECT transaction_number, category, product, quantity, price, total_amount FROM orders ORDER BY create_at ASC"; // Ensure total_amount is fetched if it exists per item row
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
            // Assuming total_amount is stored per item row in the 'orders' table
             $item_row['total_amount'] = $item_row['total_amount'] ?? ($item_row['quantity'] * $item_row['price']); // Calculate if not stored
            $all_order_items[$transaction_number][] = $item_row;
        }
    }
} else {
    error_log("Error fetching all order items: " . $conn->error);
}


$orders_json = json_encode($orders);
$all_order_items_json = json_encode($all_order_items); // Encode all items, grouped by transaction number

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Admin Orders</title> <!-- Changed title back to Admin Orders -->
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
            width: 90%; /* Increased width */
            max-width: 800px; /* Increased max-width */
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

        /* --- Added CSS for the Approve/Reject Buttons --- */
         .approve-btn {
             background-color: #4CAF50; /* Green */
             color: white;
             border: none;
             padding: 8px 15px;
             text-align: center;
             text-decoration: none;
             display: inline-block;
             font-size: 14px;
             /* Removed margin here, using gap in flexbox */
             cursor: pointer;
             border-radius: 4px;
         }
         .approve-btn:hover {
             background-color: #45a049;
         }

         .reject-btn {
             background-color: #f44336; /* Red */
             color: white;
             border: none;
             padding: 8px 15px;
             text-align: center;
             text-decoration: none;
             display: inline-block;
             font-size: 14px;
              /* Removed margin here, using gap in flexbox */
             cursor: pointer;
             border-radius: 4px;
         }
         .reject-btn:hover {
             background-color: #da190b;
         }

         /* Style for the Action column cell in the main table */
         .customer-table td:last-child {
             text-align: center; /* Center the flex container */
         }

          /* Style for the flex container holding the buttons */
         .customer-table td:last-child div {
             display: flex;
             justify-content: center; /* Center buttons horizontally */
             gap: 5px; /* Space between buttons */
         }


         /* --- End of Added CSS --- */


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
    <h2>Customer Orders (Pending)</h2>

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
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="order-table-body">
            <!-- Table rows will be populated by JavaScript -->
        </tbody>
    </table>
</div>

<!-- Overlay Box for Customer Order Details -->
<div id="overlay" class="overlay">
    <div class="overlay-content">
        <span id="close-overlay" class="close-btn">×</span>
        <h3>Order Details for <span id="customer-name">Loading...</span></h3>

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
        </div>

        <!-- This is the container for the order items table -->
        <div id="order-details-container">
             <!-- The order items table will be inserted here by the JavaScript -->
        </div>

        <p><strong>Total Order Amount:</strong> ₱<span id="total-payment">0.00</span></p>
    </div>
</div>

<!-- Bootstrap JS and jQuery (optional) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<!-- Your JavaScript goes here -->
<script>
// Pass the PHP fetched orders data and all item data to JavaScript
const allOrders = <?php echo $orders_json; ?>; // These are the main order summaries (from 'orders' table)
const allOrderItems = <?php echo $all_order_items_json; ?>; // All individual items from 'orders' table, grouped by transaction number

let displayedOrders = []; // Initialize as empty, will be filled on DOMContentLoaded

console.log("Script loaded. allOrders (from 'orders' table):", allOrders);
console.log("Script loaded. allOrderItems (grouped from 'orders' table):", allOrderItems);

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
                       >VIEW</a>
                </td>
                <td>${order.total_order_amount_formatted || '₱0.00'}</td>
                <td>${order.transaction_date_formatted || 'N/A'}</td>
                <td>${order.gcash_reference_number || 'N/A'}</td>
                <td>${order.phone || 'N/A'}</td>
                <td>
                    <!-- ADDED FLEX CONTAINER FOR BUTTONS -->
                    <div style="display: flex; justify-content: center; gap: 5px;">
                        <button class="approve-btn" data-transaction-number="${order.transaction_number}">Approve</button>
                        <button class="reject-btn" data-transaction-number="${order.transaction_number}">Reject</button>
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


// Function to attach event listeners to the 'VIEW', 'Approve', and 'Reject' buttons
function attachActionListeners() {
    console.log("attachActionListeners called.");

    // Attach View button listeners
    const viewButtons = document.querySelectorAll('#order-table-body .view-btn');
    console.log("Found", viewButtons.length, "view buttons.");
    viewButtons.forEach(button => {
        button.removeEventListener('click', handleViewButtonClick); // Prevent duplicates
        button.addEventListener('click', handleViewButtonClick);
    });

    // Attach Approve button listeners
    const approveButtons = document.querySelectorAll('#order-table-body .approve-btn');
    console.log("Found", approveButtons.length, "approve buttons.");
    approveButtons.forEach(button => {
        button.removeEventListener('click', handleApproveButtonClick); // Prevent duplicates
        button.addEventListener('click', handleApproveButtonClick);
    });

    // Attach Reject button listeners
    const rejectButtons = document.querySelectorAll('#order-table-body .reject-btn');
    console.log("Found", rejectButtons.length, "reject buttons.");
    rejectButtons.forEach(button => {
        button.removeEventListener('click', handleRejectButtonClick); // Prevent duplicates
        button.addEventListener('click', handleRejectButtonClick);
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

    console.log("Clicked button data:", {
        transactionNumber,
        customerName,
        customerAddress,
        deliveryDate,
        deliveryTime,
        totalAmount
    });

    if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing or empty from data attribute!");
        alert("Could not retrieve transaction details due to missing ID.");
        return;
    }

    // Get the items for this specific transaction number from the pre-fetched data
    const itemsForTransaction = allOrderItems[transactionNumber] || [];
    console.log(`Found ${itemsForTransaction.length} items for transaction ${transactionNumber}`);

    // Display the overlay with the fetched items
    displayOrderItemsOverlay(transactionNumber, customerName, customerAddress, deliveryDate, deliveryTime, totalAmount, itemsForTransaction);
}

// Handler for the 'Approve' button click
function handleApproveButtonClick(event) {
    console.log("Approve button clicked!");
    const button = event.target;
    const transactionNumber = button.dataset.transactionNumber;

    if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing from data attribute for Approve button!");
        alert("Could not approve order due to missing ID.");
        return;
    }

    if (confirm(`Are you sure you want to approve order ${transactionNumber}?`)) {
        // Send an AJAX request to a PHP script to handle approval (move to approved_orders)
        fetch('approve_order.php', { // Create this PHP file
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'transaction_number=' + encodeURIComponent(transactionNumber)
        })
        .then(response => {
             if (!response.ok) {
                // Log the HTTP status and response text for debugging
                return response.text().then(text => {
                     console.error(`HTTP error! status: ${response.status}, response: ${text}`);
                    throw new Error(`HTTP error! status: ${response.status}`);
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(`Order ${transactionNumber} approved and moved to approved orders!`);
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
                    console.warn(`Could not find table row for transaction ${transactionNumber} to remove.`);
                }
                // The order should now appear in AdminOrders.php (which fetches from approved_orders)
            } else {
                alert('Error approving order: ' + (data.message || 'Unknown error'));
                console.error('Approve order failed:', data.message);
            }
        })
        .catch(error => {
            console.error('Error during AJAX request for approve:', error);
            alert('An error occurred while trying to approve the order.');
        });
    }
}

// Handler for the 'Reject' button click
function handleRejectButtonClick(event) {
    console.log("Reject button clicked!");
    const button = event.target;
    const transactionNumber = button.dataset.transactionNumber;

     if (!transactionNumber || transactionNumber.trim() === '') {
        console.error("Transaction number is missing from data attribute for Reject button!");
        alert("Could not reject order due to missing ID.");
        return;
    }

    if (confirm(`Are you sure you want to reject and delete order ${transactionNumber}? This action cannot be undone.`)) {
        // Send an AJAX request to a PHP script to handle rejection/deletion
        fetch('reject_order.php', { // Create this PHP file
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'transaction_number=' + encodeURIComponent(transactionNumber)
        })
        .then(response => {
             if (!response.ok) {
                // Log the HTTP status and response text for debugging
                return response.text().then(text => {
                     console.error(`HTTP error! status: ${response.status}, response: ${text}`);
                    throw new Error(`HTTP error! status: ${response.status}`);
                });
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(`Order ${transactionNumber} rejected and deleted successfully!`);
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
                     console.warn(`Could not find table row for transaction ${transactionNumber} to remove.`);
                 }
            } else {
                 alert('Error rejecting order: ' + (data.message || 'Unknown error'));
                 console.error('Reject order failed:', data.message);
            }
        })
        .catch(error => {
            console.error('Error during AJAX request for reject:', error);
            alert('An error occurred while trying to reject the order.');
        });
    }
}


// Function to display order items in the overlay as a table, grouping by category and product
function displayOrderItemsOverlay(transactionNumber, customerName, customerAddress, deliveryDate, deliveryTime, totalAmount, items) {
    console.log("displayOrderItemsOverlay called for transaction:", transactionNumber);

    // Set general order info
    document.getElementById('customer-name').textContent = customerName || 'N/A';
    // Assuming you want the Transaction ID in the overlay title as well
    const overlayTitle = document.querySelector('.overlay-content h3');
    let transactionIdSpan = document.getElementById('overlay-transaction-id');
     if (!transactionIdSpan) {
         // If the span doesn't exist, create it and add it to the title
         transactionIdSpan = document.createElement('span');
         transactionIdSpan.id = 'overlay-transaction-id';
         const nameSpan = document.getElementById('customer-name');
         if (overlayTitle && nameSpan) {
              // Insert the transaction ID span after the customer name span
             nameSpan.parentNode.insertBefore(document.createTextNode(' (ID: '), nameSpan.nextSibling);
             nameSpan.parentNode.insertBefore(transactionIdSpan, nameSpan.nextSibling.nextSibling);
             nameSpan.parentNode.insertBefore(document.createTextNode(')'), transactionIdSpan.nextSibling);
         }
     }
     if (transactionIdSpan) {
        transactionIdSpan.textContent = transactionNumber || 'N/A';
     }


    document.getElementById('customer-address').textContent = customerAddress || 'N/A';
    document.getElementById('delivery-date').textContent = deliveryDate || 'N/A';
    document.getElementById('delivery-time').textContent = deliveryTime || 'N/A';
    document.getElementById('total-payment').textContent = parseFloat(totalAmount || 0).toFixed(2);

    const orderDetailsContainer = document.getElementById('order-details-container');

    if (!orderDetailsContainer) {
         console.error("Error: '#order-details-container' not found for order items!");
         return;
    }

    orderDetailsContainer.innerHTML = ''; // Clear previous content

    if (!items || items.length === 0) {
        orderDetailsContainer.innerHTML = '<p>No items found for this order.</p>';
    } else {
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

        // --- This is where the table is created ---
        let tableHtml = `
            <table class="order-items-table">
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Product</th>
                        <th>Quantity</th>
                        <th>Price (Per Item)</th> <!-- Clarified Price column header -->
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
    }

    const overlayElement = document.getElementById('overlay');
     if (overlayElement) {
         overlayElement.style.display = 'flex'; // Use flex to center
         console.log("Overlay displayed.");
     } else {
         console.error("Error: Overlay element '#overlay' not found!");
     }
}

// Helper function to escape HTML for displaying text content
function escapeHTML(str) {
    if (typeof str !== 'string') return str;
    const div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}


// Function to close the overlay
function closeOverlay() {
    console.log("closeOverlay called.");
    const overlayElement = document.getElementById('overlay');
    if (overlayElement) {
        overlayElement.style.display = 'none';
         // Clear overlay content
         document.getElementById('order-details-container').innerHTML = '';
         document.getElementById('customer-name').textContent = 'Loading...';
         const transactionIdSpan = document.getElementById('overlay-transaction-id');
         if(transactionIdSpan) transactionIdSpan.textContent = 'Loading...';
         document.getElementById('customer-address').textContent = 'Loading...';
         document.getElementById('delivery-date').textContent = 'Loading...';
         document.getElementById('delivery-time').textContent = 'Loading...';
         document.getElementById('total-payment').textContent = '0.00';

    } else {
        console.error("Error: Overlay element '#overlay' not found for closing!");
    }
}

// --- Logout Confirmation ---
function confirmLogout() {
    if (confirm("Are you sure you want to logout?")) {
        window.location.href = "logout.php"; // Replace with your logout script path
    }
}


// --- Initial Setup ---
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
             if (event.target === overlayElement) {
                 console.log("Clicked outside overlay content, closing.");
                 closeOverlay();
             }
         });
         console.log("Overlay click-outside listener attached.");
     } else {
         console.error("Overlay element '#overlay' not found for click-outside listener!");
     }

     // Ensure the Transaction ID span exists in the overlay title
     const overlayTitle = document.querySelector('.overlay-content h3');
     if (overlayTitle && !document.getElementById('overlay-transaction-id')) {
         overlayTitle.innerHTML = 'Order Details for <span id="customer-name">Loading...</span> (ID: <span id="overlay-transaction-id">Loading...</span>)';
     }


});

</script>
</body>
</html>