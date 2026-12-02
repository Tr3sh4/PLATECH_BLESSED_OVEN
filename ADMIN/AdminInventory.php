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

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Inventory</title>
    <link rel="stylesheet" href="AdminInventory.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Add some basic styling for the overlay */
        .overlay {
            display: none; /* Hidden by default */
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0,0,0,0.5); /* Semi-transparent black background */
            z-index: 1000; /* Ensure it's above other content */
            justify-content: center; /* Center horizontally */
            align-items: center; /* Center vertically */
            overflow-y: auto; /* Add scroll if content is too long */
            padding: 20px;
        }

        .overlay-content {
            background-color: #fefefe;
            margin: auto;
            padding: 30px; /* Increased padding */
            border: 1px solid #888;
            width: 90%; /* Adjust width as needed */
            max-width: 500px; /* Maximum width */
            box-shadow: 0 4px 8px 0 rgba(0,0,0,0.2),0 6px 20px 0 rgba(0,0,0,0.19);
            position: relative; /* For positioning the close button */
            border-radius: 8px; /* Rounded corners */
            animation: fadeIn 0.3s ease-out; /* Simple fade-in animation */
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }


        .close-btn {
            position: absolute;
            top: 10px;
            right: 20px;
            color: #aaa;
            font-size: 35px; /* Larger close button */
            font-weight: bold;
            cursor: pointer;
            transition: color 0.2s ease-in-out; /* Smooth color transition */
        }

        .close-btn:hover,
        .close-btn:focus {
            color: #777; /* Darker on hover */
            text-decoration: none;
        }

        /* Styling for the form within the overlay */
        .overlay-content h3 {
            margin-top: 0;
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        .overlay-content form label {
            display: block;
            margin-bottom: 8px; /* Increased spacing */
            font-weight: bold;
            color: #555;
        }

        .overlay-content form input[type="text"],
        .overlay-content form input[type="number"] {
            width: 100%;
            padding: 10px; /* Increased padding */
            margin-bottom: 20px; /* Increased spacing */
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box; /* Include padding and border in element's total width and height */
            font-size: 16px; /* Larger font size */
        }

         /* Style for read-only inputs */
         .overlay-content form input[readonly] {
             background-color: #e9e9e9; /* Light grey background */
             cursor: not-allowed; /* Indicate it's not editable */
         }


         .overlay-content form button {
             padding: 12px 20px; /* Increased padding */
             margin-right: 10px;
             border: none;
             border-radius: 4px;
             cursor: pointer;
             font-size: 16px; /* Larger font size */
             transition: background-color 0.2s ease-in-out; /* Smooth transition */
         }

        .overlay-content form .save-btn {
            background-color: #28a745; /* Green */
            color: white;
        }
         .overlay-content form .save-btn:hover {
             background-color: #218838;
         }

        .overlay-content form .cancel-btn {
            background-color: #dc3545; /* Red */
            color: white;
        }
        .overlay-content form .cancel-btn:hover {
            background-color: #c82333;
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
    <h2>Inventory</h2>

    <div class="top-controls">
         <div class="filter-item">
             <label for="stock-filter">Filter by Stock Status:</label>
             <select id="stock-filter" onchange="filterInventory()">
                 <option value="All">All</option>
                 <option value="In Stock">In Stock</option>
                 <option value="Low Stock">Low Stock</option>
                 <option value="Out of Stock">Out of Stock</option>
             </select>

             <div class="search-bar">
                 <input type="text" id="search" placeholder="Search Product Name or ID..." oninput="filterInventory()">
             </div>

             <div class="add-button-container">
                 <button class="add-btn" id="add-item-btn">Add New Item</button>
             </div>
         </div>
    </div>


    <table class="product-table">
        <thead>
            <tr>
                <th>ID</th> <!-- This header is for the product_id -->
                <th>Product Name</th>
                <th>Category</th> <!-- Added Category Header -->
                <th>Price</th> <!-- Added Price Header -->
                <th>Quantity Stocks</th>
                <th>Stock Level</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="product-list">
            <!-- Inventory items will be rendered by JavaScript here -->
             <tr>
                 <td colspan="7" style="text-align:center;">Loading inventory...</td> <!-- Updated colspan -->
             </tr>
        </tbody>
    </table>
</div>

<!-- Overlay for Add/Edit Inventory Item -->
<div id="inventory-overlay" class="overlay">
    <div class="overlay-content">
        <span id="close-inventory-overlay" class="close-btn">×</span>
        <h3 id="overlay-title">Add New Item</h3>
        <form id="inventory-form">
            <!-- Product ID field (visible to user) -->
            <label for="product-id-input">Product ID:</label>
            <input type="text" id="product-id-input" name="product_id" required>

            <!-- Hidden field for the database primary key (id) -->
            <!-- This is needed to know WHICH row to update/delete -->
            <input type="hidden" id="item-db-id" name="id">

            <!-- Product Name field -->
            <label for="product-name">Product Name:</label>
            <input type="text" id="product-name" name="product_name" required>

            <!-- Category field -->
            <label for="category">Category:</label>
            <input type="text" id="category" name="category" required> <!-- Assuming text input for now -->

            <!-- Price field -->
            <label for="price">Price:</label>
            <input type="number" id="price" name="price" step="0.01" min="0" required>

            <!-- Quantity Stocks field -->
            <label for="quantity-stocks">Quantity Stocks:</label>
            <input type="number" id="quantity-stocks" name="quantity_stocks" min="0" required>

            <button type="submit" class="save-btn">Save</button>
            <button type="button" class="cancel-btn" id="cancel-inventory-btn">Cancel</button>
        </form>
    </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // The inventory data will now be fetched from and sent to the database via AJAX.
    // We will use a global array to hold the currently displayed data for filtering/searching.
    // This data should now include 'id' (primary key) and 'product_id'.
    let currentInventoryItems = [];

    // Define stock level thresholds (should match PHP logic if you implement server-side logic)
    const lowStockThreshold = 5;
    const outOfStockThreshold = 0;

    // Function to determine stock level based on quantity
    function getStockLevel(quantity) {
        quantity = parseInt(quantity) || 0; // Ensure quantity is a number, default to 0
        if (quantity <= outOfStockThreshold) {
            return { level: 'Out of Stock', colorClass: 'stock-level-out-of-stock', text: 'Out of Stock' };
        } else if (quantity <= lowStockThreshold) {
            return { level: 'Low Stock', colorClass: 'stock-level-low-stock', text: 'Low Stock' };
        } else {
            return { level: 'In Stock', colorClass: 'stock-level-in-stock', text: 'In Stock' };
        }
    }

    // Function to fetch inventory data from the server
    function fetchInventory() {
        console.log("Fetching inventory from server...");
        const tableBody = document.getElementById('product-list');
        if (tableBody) {
            tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">Loading inventory...</td></tr>'; // Updated colspan
        }

        $.ajax({
            url: 'get_inventory.php', // The PHP script to fetch data
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                console.log("Inventory fetched successfully:", data);
                 // Make sure data is an array, even if empty
                currentInventoryItems = Array.isArray(data) ? data : [];
                filterInventory(); // Render the table using the fetched data and current filters
            },
            error: function(xhr, status, error) {
                console.error("Error fetching inventory:", status, error);
                if (tableBody) {
                    tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center; color: red;">Error loading inventory.</td></tr>'; // Updated colspan
                }
                alert("Error fetching inventory. Please try again.");
            }
        });
    }

    // Function to render the inventory table rows (uses currentInventoryItems)
    function renderInventoryTable(itemsToDisplay) {
        const tableBody = document.getElementById('product-list');
        if (!tableBody) {
            console.error("Table body element '#product-list' not found!");
            return;
        }
        tableBody.innerHTML = ''; // Clear existing rows

        if (!itemsToDisplay || itemsToDisplay.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center;">No inventory items found matching criteria.</td></tr>'; // Updated colspan
            console.log("No items to display after filtering or initial load.");
            return;
        }

        let rowsHtml = '';
        itemsToDisplay.forEach(item => {
            const { level, colorClass, text } = getStockLevel(item.quantity_stocks);
            // Use item.product_id for display in the first column
            // Use item.id (the primary key) for the data-id attributes on buttons
            rowsHtml += `
                <tr data-stock-level="${level.replace(' ', '-').toLowerCase()}" data-item-db-id="${escapeHTML(item.id)}">
                    <td>${escapeHTML(item.product_id)}</td> <!-- Display product_id -->
                    <td>${escapeHTML(item.product_name)}</td>
                    <td>${escapeHTML(item.category || 'N/A')}</td> <!-- Display Category -->
                    <td>₱${parseFloat(item.price || 0).toFixed(2)}</td> <!-- Display Price -->
                    <td>${escapeHTML(item.quantity_stocks)}</td>
                    <td class="${colorClass}">${text}</td>
                    <td>
                        <button class="edit-btn" data-id="${escapeHTML(item.id)}">Edit</button> <!-- Use primary key for actions -->
                        <button class="delete-btn" data-id="${escapeHTML(item.id)}">Delete</button> <!-- Use primary key for actions -->
                    </td>
                </tr>
            `;
        });
        tableBody.innerHTML = rowsHtml;
        console.log("Inventory table rendered with", itemsToDisplay.length, "items.");
        attachButtonListeners(); // Attach listeners to new buttons
    }

    // Function to filter the displayed inventory items (uses currentInventoryItems)
    function filterInventory() {
        console.log("Filtering inventory...");
        const stockFilter = document.getElementById('stock-filter').value;
        const searchTerm = document.getElementById('search').value.toLowerCase();

        // Ensure currentInventoryItems is an array before filtering
        const itemsToFilter = Array.isArray(currentInventoryItems) ? currentInventoryItems : [];

        const filteredItems = itemsToFilter.filter(item => {
            // Ensure item properties exist before accessing them
            const quantity = item.quantity_stocks; // Use original quantity for stock level
            const { level } = getStockLevel(quantity);
            const productName = item.product_name ? String(item.product_name).toLowerCase() : '';
            const productIdStr = item.product_id ? String(item.product_id).toLowerCase() : ''; // Use product_id for searching

            const matchesStock = stockFilter === 'All' || level === stockFilter;
            // Search by product_name OR product_id
            const matchesSearch = productName.includes(searchTerm) || productIdStr.includes(searchTerm);

            return matchesStock && matchesSearch;
        });

        renderInventoryTable(filteredItems);
    }

    // Function to attach event listeners to Edit and Delete buttons
    function attachButtonListeners() {
        console.log("Attaching button listeners...");
        // Remove existing listeners first to prevent duplicates
        document.querySelectorAll('.edit-btn').forEach(button => {
            button.removeEventListener('click', handleEditButtonClick);
        });
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.removeEventListener('click', handleDeleteButtonClick);
        });

        const editButtons = document.querySelectorAll('.edit-btn');
        const deleteButtons = document.querySelectorAll('.delete-btn');

        editButtons.forEach(button => {
            button.addEventListener('click', handleEditButtonClick);
        });

        deleteButtons.forEach(button => {
            button.addEventListener('click', handleDeleteButtonClick);
        });
        console.log("Edit and Delete button listeners attached.");
    }

    // Function to open the overlay
    function openOverlay(title = 'Add New Item', item = null) {
        console.log("Opening overlay:", title, item);
        document.getElementById('overlay-title').textContent = title;
        const productIdInput = document.getElementById('product-id-input');
        const itemDbIdInput = document.getElementById('item-db-id'); // Hidden primary key field
        const productNameInput = document.getElementById('product-name');
        const categoryInput = document.getElementById('category'); // Get the new Category input
        const priceInput = document.getElementById('price'); // Get the new Price input
        const quantityStocksInput = document.getElementById('quantity-stocks');


        if (item) {
            // Editing an existing item
            productIdInput.value = item.product_id;
            productIdInput.readOnly = true; // Make Product ID read-only when editing
            itemDbIdInput.value = item.id; // Store the database primary key
            productNameInput.value = item.product_name;
            productNameInput.readOnly = true; // Make Product Name read-only when editing
            categoryInput.value = item.category || ''; // Set Category value
            categoryInput.readOnly = true; // Make Category read-only when editing
            priceInput.value = parseFloat(item.price || 0).toFixed(2); // Set Price value
            priceInput.readOnly = false; // Make Price editable when editing
            quantityStocksInput.value = item.quantity_stocks;
            quantityStocksInput.readOnly = false; // Make Quantity editable when editing

        } else {
            // Adding a new item
            productIdInput.value = ''; // Clear the Product ID field
            productIdInput.readOnly = false; // Make Product ID editable when adding
            itemDbIdInput.value = ''; // Clear the hidden DB ID field
            productNameInput.value = '';
            productNameInput.readOnly = false; // Make Product Name editable when adding
            categoryInput.value = ''; // Clear the Category field
            categoryInput.readOnly = false; // Make Category editable when adding
            priceInput.value = ''; // Clear the Price field
            priceInput.readOnly = false; // Make Price editable when adding
            quantityStocksInput.value = '';
            quantityStocksInput.readOnly = false; // Make Quantity editable when adding
        }

        document.getElementById('inventory-overlay').style.display = 'flex'; // Use flex for centering
    }

    // Function to close the overlay
    function closeOverlay() {
        console.log("Closing overlay.");
        document.getElementById('inventory-overlay').style.display = 'none';
        // Reset the form and make fields editable again
        document.getElementById('inventory-form').reset();
        document.getElementById('product-id-input').readOnly = false;
        document.getElementById('item-db-id').value = ''; // Ensure hidden field is cleared
        document.getElementById('product-name').readOnly = false;
        document.getElementById('category').readOnly = false; // Make category editable
        document.getElementById('price').readOnly = false; // Make price editable
        document.getElementById('quantity-stocks').readOnly = false;
    }

    // Handler for Edit button click
    function handleEditButtonClick(event) {
        console.log("Edit button clicked.");
        // Use the primary key (data-id) to find the item
        const itemDbId = event.target.dataset.id;
        // Find the item in the currentInventoryItems array using the primary key
        const itemToEdit = currentInventoryItems.find(item => String(item.id) === itemDbId);

        if (itemToEdit) {
            openOverlay('Edit Item', itemToEdit);
        } else {
            console.error("Item not found in current data for editing:", itemDbId);
            alert("Error: Could not find item details locally. Please refresh.");
        }
    }

    // Handler for Delete button click
    function handleDeleteButtonClick(event) {
        console.log("Delete button clicked.");
         // Use the primary key (data-id) for deletion
        const itemDbId = event.target.dataset.id;

        // Find the item to show its product_id in the confirmation
        const itemToDelete = currentInventoryItems.find(item => String(item.id) === itemDbId);
        const displayId = itemToDelete ? itemToDelete.product_id : itemDbId; // Show product_id if found, else DB ID

        if (confirm(`Are you sure you want to delete item with ID "${displayId}"?`)) {
             // Send AJAX request to delete the item using the primary key
             $.ajax({
                 url: 'delete_inventory.php', // The PHP script to delete data
                 method: 'POST',
                 data: { id: itemDbId }, // Send the database primary key
                 dataType: 'json',
                 success: function(response) {
                     console.log("Delete response:", response);
                     if (response.success) {
                         alert(response.message);
                         fetchInventory(); // Re-fetch and re-render the table
                     } else {
                         alert('Error deleting item: ' + response.message);
                     }
                 },
                 error: function(xhr, status, error) {
                     console.error("Error deleting inventory item:", status, error);
                     alert("Error deleting item. Please try again.");
                 }
             });
        }
    }

    // Handler for Add New Item button click
    function handleAddItemButtonClick() {
        console.log("Add New Item button clicked.");
        openOverlay('Add New Item'); // Call openOverlay without an item to indicate 'add' mode
    }

    // Handler for Save button click in the overlay form
    document.getElementById('inventory-form').addEventListener('submit', function(event) {
        event.preventDefault(); // Prevent default form submission
        console.log("Inventory form submitted.");

        const productId = document.getElementById('product-id-input').value.trim(); // Get the displayed Product ID
        const itemDbId = document.getElementById('item-db-id').value; // Get the hidden database ID
        const productName = document.getElementById('product-name').value.trim();
        const category = document.getElementById('category').value.trim(); // Get Category value
        const price = parseFloat(document.getElementById('price').value); // Get Price value
        const quantityStocks = parseInt(document.getElementById('quantity-stocks').value);

        // Basic validation for Quantity Stocks
        if (isNaN(quantityStocks) || quantityStocks < 0) {
            alert("Please enter a valid non-negative whole number for Quantity Stocks.");
            console.warn("Quantity Stocks validation failed.");
            return; // Stop processing if quantity is invalid
        }

         // Basic validation for Price
        if (isNaN(price) || price < 0) {
            alert("Please enter a valid non-negative number for Price.");
            console.warn("Price validation failed.");
            return; // Stop processing if price is invalid
        }


        // Determine if it's an Add or Edit operation based on whether itemDbId is present
        const isEditing = !!itemDbId; // If itemDbId has a value, it's editing

        const formData = {
            quantity_stocks: quantityStocks, // Quantity is always sent
            price: price // Price is now always sent (as it's editable in edit mode)
        };

        let url, method;

        if (isEditing) {
            // Edit operation
            url = 'update_inventory.php'; // PHP script to update (will need to handle 'id', 'quantity_stocks', and 'price')
            method = 'POST';
            formData.id = itemDbId; // Send the database primary key for update
            // We are NOT sending product_id, product_name, or category in the update
            // because they are read-only in the edit form.
        } else {
            // Add operation
            url = 'add_inventory.php'; // PHP script to add (will need to handle product_id, product_name, category, price, quantity_stocks)
            method = 'POST';

            // Basic validation for Product ID, Product Name, and Category when adding
            if (!productId) {
                 alert("Please enter a valid Product ID.");
                 console.warn("Product ID validation failed during add.");
                 return;
            }
             if (!productName) {
                alert("Please enter a valid product name.");
                console.warn("Product Name validation failed during add.");
                return;
            }
            if (!category) {
                alert("Please enter a valid category.");
                console.warn("Category validation failed during add.");
                return;
            }


            // Check if Product ID already exists in the current loaded data (basic client-side check)
            // A more robust check should be done server-side
             const existingItemByProductId = currentInventoryItems.find(item => String(item.product_id).toLowerCase() === productId.toLowerCase());
             if (existingItemByProductId) {
                 alert(`Error: An item with Product ID "${productId}" already exists. Please use a different Product ID.`);
                 console.warn("Add failed: Item with this Product ID already exists.");
                 return;
             }

            // Add Product ID, Product Name, and Category to formData for adding
            formData.product_id = productId;
            formData.product_name = productName;
            formData.category = category;
            // Note: The database will generate the primary key 'id' on insert.
        }

        // Send AJAX request
        $.ajax({
            url: url,
            method: method,
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log("Server response:", response);
                if (response.success) {
                    alert(response.message);
                    closeOverlay();
                    fetchInventory(); // Re-fetch and re-render the table with updated data
                } else {
                    alert('Operation failed: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX error:", status, error);
                alert("An error occurred during the operation. Please try again.");
            }
        });
    });

    // Handler for Cancel button in the overlay form
    document.getElementById('cancel-inventory-btn').addEventListener('click', closeOverlay);

    // Handler for clicking outside the overlay content to close it
    document.getElementById('inventory-overlay').addEventListener('click', function(event) {
        // Check if the click target is the overlay element itself, not a child within the content
        if (event.target === this) {
            console.log("Clicked outside overlay content, closing overlay.");
            closeOverlay();
        }
    });


    // Helper function to escape HTML for displaying text content
    function escapeHTML(str) {
        if (typeof str !== 'string' && typeof str !== 'number') return str;
        str = String(str); // Ensure it's a string
        const div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // --- Logout Confirmation ---
    function confirmLogout() {
        if (confirm("Are you sure you want to logout?")) {
            window.location.href = "logout.php"; // Replace with your logout script path
        }
    }


    // --- Initial Setup ---
    document.addEventListener('DOMContentLoaded', () => {
        console.log("DOMContentLoaded fired for AdminInventory.");

        // Fetch inventory data from the server on page load
        fetchInventory();

        // Attach listener for the Add New Item button
        const addItemBtn = document.getElementById('add-item-btn');
        if(addItemBtn) {
             addItemBtn.addEventListener('click', handleAddItemButtonClick);
             console.log("Add New Item button listener attached.");
        } else {
            console.error("Add New Item button element '#add-item-btn' not found!");
        }

        // Attach listener for the overlay close button (the 'x')
        const closeOverlayBtn = document.getElementById('close-inventory-overlay');
        if(closeOverlayBtn) {
             closeOverlayBtn.addEventListener('click', closeOverlay);
             console.log("Overlay close button listener attached.");
        } else {
             console.error("Close overlay button element '#close-inventory-overlay' not found!");
        }

        // Event listeners for filter and search inputs are already set in the HTML with onchange/oninput
    });

</script>

</body>
</html>