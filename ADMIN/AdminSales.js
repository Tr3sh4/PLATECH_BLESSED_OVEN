// Function to filter sales by date
function filterSales() {
  const dateFilter = document.getElementById("date-filter").value;
  const rows = document.querySelectorAll("#sales-table-body tr");
  let totalSales = 0;
  let visibleRows = 0;

  rows.forEach(row => {
    const saleDate = row.cells[2].textContent.trim();
    const amount = parseFloat(row.cells[4].textContent.replace('₱', '').replace(',', ''));

    // Check if the date matches the filter or if no date is selected
    if (dateFilter === "" || saleDate === formatDate(dateFilter)) {
      row.style.display = ""; // Show the row
      totalSales += amount;  // Add the amount to the total sales
      visibleRows++;
    } else {
      row.style.display = "none"; // Hide the row
    }
  });

  // Check if no visible rows after filtering
  const noDataFound = visibleRows === 0;

  // Call existing update logic
  updateTotalSales(totalSales, noDataFound);
}

// Function to filter sales by status (Done or Changed)
function filterByRemarks() {
  const statusFilter = document.getElementById("remarks-filter").value;
  const rows = document.querySelectorAll("#sales-table-body tr");
  let totalSales = 0;

  rows.forEach(row => {
      const status = row.cells[5].textContent.trim();
      const amount = parseFloat(row.cells[4].textContent.replace('₱', '').replace(',', ''));

      // Check if the status matches the filter
      if (statusFilter === "All" || status === statusFilter) {
          row.style.display = ""; // Show the row
          totalSales += amount;  // Add the amount to the total sales
      } else {
          row.style.display = "none"; // Hide the row
      }
  });

  // Update total sales after filtering
  updateTotalSales(totalSales);
}

function updateTotalSales(totalSales, noDataFound) {
  let noDataMessage = document.getElementById('no-data-message');
  const totalSalesSection = document.querySelector('.total-sales');
  const totalSalesAmount = document.getElementById('total-sales-amount');

  if (noDataFound) {
    if (!noDataMessage) {
      noDataMessage = document.createElement('div');
      noDataMessage.id = 'no-data-message';
      noDataMessage.textContent = 'No data found';
      noDataMessage.style.color = 'gray';
      document.querySelector('.sales-report').appendChild(noDataMessage);
    } else {
      noDataMessage.style.display = 'block';
    }

    if (totalSalesSection) {
      totalSalesSection.style.display = 'none';
    }
  } else {
    if (noDataMessage) {
      noDataMessage.style.display = 'none';
    }

    if (totalSalesSection) {
      totalSalesSection.style.display = 'block';
      totalSalesAmount.textContent = `₱${totalSales.toFixed(2)}`;
    }
  }
}

// Helper function to format date (MM/DD/YYYY)
function formatDate(date) {
  const dateObj = new Date(date);
  const month = (dateObj.getMonth() + 1).toString().padStart(2, '0'); // Get month and pad with zero
  const day = dateObj.getDate().toString().padStart(2, '0'); // Get day and pad with zero
  const year = dateObj.getFullYear(); // Get full year

  return `${month}/${day}/${year}`; // Return formatted date as MM/DD/YYYY
}
function filterOrders() {
  const searchTerm = document.getElementById('search-bar').value.toLowerCase();
  const statusFilter = document.getElementById("remarks-filter").value; // Get selected status

  const rows = document.querySelectorAll('.sales-table tbody tr');
  let noDataFound = true;
  let totalSales = 0;

  rows.forEach(row => {
    const columns = row.querySelectorAll('td');
    const orderId = columns[0].textContent.toLowerCase();
    const customerName = columns[1].textContent.toLowerCase();
    const totalAmount = parseFloat(columns[4].textContent.replace(/[^\d.-]/g, ''));
    const status = columns[5].textContent.trim(); // Get status (Done or Changed)

    const matchesSearch = orderId.includes(searchTerm) || customerName.includes(searchTerm);
    const matchesStatus = (statusFilter === "All" || status === statusFilter);

    if (matchesSearch && matchesStatus) {
      row.style.display = '';
      totalSales += totalAmount;
      noDataFound = false;
    } else {
      row.style.display = 'none';
    }
  });

  let noDataMessage = document.getElementById('no-data-message');
  const totalSalesSection = document.querySelector('.total-sales');
  const totalSalesAmount = document.getElementById('total-sales-amount');

  if (noDataFound) {
    if (!noDataMessage) {
      noDataMessage = document.createElement('div');
      noDataMessage.id = 'no-data-message';
      noDataMessage.textContent = 'No data found';
      noDataMessage.style.color = 'gray';
      document.querySelector('.sales-report').appendChild(noDataMessage);
    } else {
      noDataMessage.style.display = 'block';
    }

    if (totalSalesSection) {
      totalSalesSection.style.display = 'none';
    }
  } else {
    if (noDataMessage) {
      noDataMessage.style.display = 'none';
    }

    if (totalSalesSection) {
      totalSalesSection.style.display = 'block';
      totalSalesAmount.textContent = `₱${totalSales.toFixed(2)}`;
    }
  }
}
function filterByRemarks() {
  filterOrders(); // Combine filtering logic
}
