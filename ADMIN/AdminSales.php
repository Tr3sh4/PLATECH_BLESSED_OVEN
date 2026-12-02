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

$sql = "
    SELECT
        transaction_number,
        name,
        transaction_date,
        status,
        SUM(total_amount) AS total_transaction_amount,
        GROUP_CONCAT(CONCAT(product, ' x', quantity) SEPARATOR ', ') AS product_list
    FROM
        remarks_orders
    GROUP BY
        transaction_number, name, transaction_date, status -- Group by all non-aggregated columns
    ORDER BY
        transaction_date DESC, transaction_number DESC -- Order by date and transaction number
";

$result = $conn->query($sql);

// Initialize total sales (calculated on the fetched data)
// This initial calculation will sum the total_transaction_amount for ALL grouped rows
$totalSales = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Sales Report</title>
    <link rel="stylesheet" href="AdminSales.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Add this style to make the body scrollable */
        body {
            overflow-y: auto;
        }

        /* Added CSS to style the header area containing the title and total sales */
        .sales-report-header {
            display: flex; /* Use Flexbox */
            justify-content: space-between; /* Distribute space between items */
            align-items: center; /* Vertically align items */
            margin-bottom: 20px; /* Add space below the header */
        }

        .sales-report-header h2 {
            margin: 0; /* Remove default margin */
        }

        /* Style for the total sales container */
        .total-sales-container {
            background-color: #f0f0f0; /* Optional: Add a background */
            padding: 10px 15px; /* Adjust padding */
            border-radius: 8px; /* Rounded corners */
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); /* Add a subtle shadow */
            text-align: right; /* Align text to the right */
        }

        .total-sales-container h3 {
             margin: 0; /* Remove default margin from h3 */
             font-size: 1em; /* Adjust font size for the label */
             color: #333; /* Darker text color */
             display: inline-block; /* Keep the label and amount on the same line */
             margin-right: 10px; /* Add space between label and amount */
        }

        .total-sales-container span {
             font-size: 1.2em; /* Make the amount larger */
             font-weight: bold;
             color: #28a745; /* Example: Green color for sales amount */
             display: inline-block; /* Keep the label and amount on the same line */
        }

        /* Adjust spacing for the filter section */
        .filter-section {
            margin-top: 20px; /* Add space below the header/total sales area */
            display: flex; /* Use flexbox for filter items */
            gap: 20px; /* Add space between filter items */
            align-items: center; /* Vertically align filter items */
        }

        .filter-item, .search-section {
            /* Adjust width or flex properties as needed */
        }

        /* Style for the "No data found" row */
        .no-data-row td {
            font-style: italic;
            color: #666;
        }

    </style>
</head>
<body>

<!-- Header -->
<div class="header">
  <div class="user-info">
    <i class="fa fa-user"></i>
    <span>Hello Admin</span>
  </div>
</div>

<!-- Navbar -->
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

<!-- Sales Report -->
<div class="sales-report">

  <!-- Sales Report Header (Title and Total Sales) -->
  <div class="sales-report-header">
      <h2>Sales Report</h2>
      <!-- Total Sales - Placed inside the header -->
      <div class="total-sales-container">
        <h3>Total Sales:</h3>
        <span id="total-sales-amount">₱<?php echo number_format($totalSales, 2); ?></span>
      </div>
  </div>


  <!-- Filter Options -->
  <div class="filter-section">
    <div class="filter-item">
      <label for="date-filter">Filter by Date:</label>
      <input type="date" id="date-filter" name="date-filter" onchange="applyFilters()">
    </div>

    <div class="search-section">
      <label for="search-bar">Search:</label>
      <input type="text" id="search-bar" placeholder="Search by ID, Name, Product, or Remarks" oninput="applyFilters()">
    </div>
  </div>

  <!-- Sales Table -->
  <table class="sales-table">
    <thead>
      <tr>
        <th>Transaction ID</th>
        <th>Name</th>
        <th>Date</th>
        <th>Products Sold</th>
        <th>Total Transaction Amount</th>
        <th>Remarks</th>
      </tr>
    </thead>
    <tbody id="sales-table-body">
      <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['transaction_number']); ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <!-- Format the date to MM/DD/YYYY -->
            <td><?php echo htmlspecialchars(date('m/d/Y', strtotime($row['transaction_date']))); ?></td>
            <td><?php echo htmlspecialchars($row['product_list']); ?></td>
            <td>₱<?php echo number_format($row['total_transaction_amount'], 2); ?></td>
            <td><?php echo htmlspecialchars($row['status']); ?></td>
          </tr>
          <?php
            // PHP calculates the total of ALL grouped rows fetched initially
            $totalSales += $row['total_transaction_amount'];
          ?>
        <?php endwhile; ?>
      <?php else: ?>
        <tr class="no-data-row"><td colspan="6" style="text-align: center;">No sales data available.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

</div>

<!-- JavaScript -->
<script>
    // Array to store the cloned table rows for client-side filtering
    // This will be populated after the DOM is ready.
    let allTableRows = [];
    const salesTableBody = document.getElementById('sales-table-body'); // Get the tbody element
    const totalSalesAmountSpan = document.getElementById('total-sales-amount');

    // Function to apply all filters
    function applyFilters() {
        const dateFilter = document.getElementById('date-filter').value; // YYYY-MM-DD format
        const searchTerm = document.getElementById('search-bar').value.toLowerCase();
        let currentTotalSales = 0;
        let visibleRowCount = 0; // Counter for visible rows

        // Clear the current tbody content before adding filtered rows
        salesTableBody.innerHTML = '';

        if (allTableRows.length === 0) {
             // If there were no rows initially (meaning no grouped transactions),
             // display the "No data found" message.
             const noDataRowHtml = `
                <tr class="no-data-row">
                    <td colspan="6" style="text-align: center;">No data found.</td>
                </tr>
            `;
             salesTableBody.innerHTML = noDataRowHtml;
             totalSalesAmountSpan.textContent = '₱0.00'; // Set total to 0
             return; // Exit the function
        }


        allTableRows.forEach(originalRow => {
             // Create a copy of the original row to work with
             const row = originalRow.cloneNode(true);

            // Ensure it's a data row with the expected number of cells (now 6)
            if (row.cells.length >= 6) {
                const transactionIdCell = row.cells[0]; // Transaction ID is the 1st column (index 0)
                const nameCell = row.cells[1]; // Name is the 2nd column (index 1)
                const dateCell = row.cells[2]; // Date is the 3rd column (index 2)
                const productListCell = row.cells[3]; // Products Sold is the 4th column (index 3)
                const totalTransactionAmountCell = row.cells[4]; // Total Transaction Amount is the 5th column (index 4)
                const statusCell = row.cells[5]; // Remarks (Status) is the 6th column (index 5)


                const rowDateFormatted = dateCell.textContent.trim(); // MM/DD/YYYY
                const transactionId = transactionIdCell.textContent.toLowerCase();
                const name = nameCell.textContent.toLowerCase();
                const productList = productListCell.textContent.toLowerCase(); // Get products list text
                const status = statusCell.textContent.toLowerCase(); // Get remarks/status text

                // Attempt to convert MM/DD/YYYY to YYYY-MM-DD for comparison with input[type="date"] value
                let rowDateForComparison = '';
                const parts = rowDateFormatted.split('/');
                if (parts.length === 3) {
                    // Note: Month and Day might need leading zeros if not already present
                    // The input type="date" expects YYYY-MM-DD with leading zeros
                    const year = parts[2];
                    const month = parts[0].padStart(2, '0'); // Add leading zero if needed
                    const day = parts[1].padStart(2, '0');   // Add leading zero if needed
                    rowDateForComparison = `${year}-${month}-${day}`;
                }


                // Safely parse the total amount, handling potential errors
                let totalAmount = 0;
                const totalAmountText = totalTransactionAmountCell.textContent.trim();
                 if (totalAmountText) {
                     try {
                         totalAmount = parseFloat(totalAmountText.replace('₱', '').replace(/,/g, ''));
                     } catch (e) {
                         console.error("Error parsing total amount:", totalAmountText, e);
                         // If parsing fails, treat as 0 for calculation
                         totalAmount = 0;
                     }
                 }


                // Apply Date Filter
                // Compare the parsed date (YYYY-MM-DD) with the filter date (YYYY-MM-DD)
                const dateMatch = (dateFilter === '' || rowDateForComparison === dateFilter);


                // Apply Search Filter - Check Transaction ID, Name, Product List, OR Status
                const searchMatch = (searchTerm === '' || transactionId.includes(searchTerm) || name.includes(searchTerm) || productList.includes(searchTerm) || status.includes(searchTerm));

                // Show the row if all filters match
                if (dateMatch && searchMatch) {
                    salesTableBody.appendChild(row); // Add the row to the tbody
                    visibleRowCount++; // Increment counter for visible rows
                    // Add to total sales only if the row is visible
                    currentTotalSales += totalAmount;
                }
            }
        });

        // Check if any rows were added after filtering
        if (visibleRowCount === 0) {
            // No data found, add a row indicating this
            const noDataRowHtml = `
                <tr class="no-data-row">
                    <td colspan="6" style="text-align: center;">No data found.</td>
                </tr>
            `;
             salesTableBody.innerHTML = noDataRowHtml; // Replace tbody content with the message
             currentTotalSales = 0; // Total sales is 0 if no data is found
        }


        // Update the displayed total sales
        totalSalesAmountSpan.textContent = '₱' + currentTotalSales.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Function to confirm logout
    function confirmLogout() {
        if (confirm("Are you sure you want to logout?")) {
            window.location.href = "AdminLogin.html"; // Redirect to logout page
        }
    }

     // Wait for the DOM to be fully loaded before cloning rows and applying initial filters
     document.addEventListener('DOMContentLoaded', (event) => {
         console.log('DOM fully loaded and parsed');
         // Get the initial rows *after* the DOM is ready
         const initialRows = Array.from(document.querySelectorAll('#sales-table-body tr'));

         // Populate allTableRows, excluding the "No data available" row if it exists initially
         allTableRows = initialRows.filter(row =>
             row.cells.length > 1 && !row.classList.contains('no-data-row')
         ).map(row => row.cloneNode(true));

         console.log("Initial data rows cloned:", allTableRows.length);

         // Apply filters initially to display the correct total based on the initial data
         // and to handle the case where there might be no data.
         applyFilters();
     });

</script>

</body>
</html>

<?php
$conn->close();
?>