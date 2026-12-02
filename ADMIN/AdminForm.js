// Get the overlay and close button elements
const overlay = document.getElementById('overlay');
const closeOverlayBtn = document.getElementById('close-overlay');

// Get all the "VIEW" links
const viewButtons = document.querySelectorAll('.view-btn');

// Add event listeners to all "VIEW" buttons
viewButtons.forEach(button => {
    button.addEventListener('click', function() {
        // Get the customer name from the data-name attribute of the clicked button
        const customerName = button.getAttribute('data-name');
        
        // Get the order details from the data-order attribute (JSON string)
        const orderDetails = JSON.parse(button.getAttribute('data-order'));
        
        // Get the address and delivery date from the data attributes
        const customerAddress = button.getAttribute('data-address');
        const deliveryDate = button.getAttribute('data-delivery');
        const deliveryTime = button.getAttribute('data-time'); // Added delivery time

        // Set the customer name inside the overlay
        document.getElementById('customer-name').textContent = customerName;

        // Build the HTML for the order details
        let orderDetailsHTML = `<table>
            <thead>
                <tr>
                    <th>Category</th> <!-- Added category header -->
                    <th>Product</th> <!-- Changed Item to Product -->
                    <th>Quantity</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>`;

        // Variable to store the total payment
        let totalPayment = 0;

        // Loop through each item in the order and add a row to the table
        orderDetails.forEach(item => {
            orderDetailsHTML += `
                <tr>
                    <td>${item.category}</td> <!-- Display category -->
                    <td>${item.product}</td> <!-- Changed item to product -->
                    <td>${item.quantity}</td>
                    <td>₱${item.amount}</td>
                </tr>
            `;
            // Add the amount to the total payment
            totalPayment += item.amount;
        });

        // Close the table tag
        orderDetailsHTML += '</tbody></table>';

        // Set the order details inside the overlay
        document.getElementById('order-details').innerHTML = orderDetailsHTML;

        // Set the address, delivery date, and delivery time in the overlay
        document.getElementById('customer-address').textContent = customerAddress;
        document.getElementById('delivery-date').textContent = deliveryDate;
        document.getElementById('delivery-time').textContent = deliveryTime; // Set delivery time

        // Set the total payment in the overlay
        document.getElementById('total-payment').textContent = totalPayment;

        // Display the overlay
        overlay.style.display = 'flex';
    });
});

// Add event listener to close the overlay when the close button is clicked
closeOverlayBtn.addEventListener('click', function() {
    overlay.style.display = 'none';
});

// Close the overlay if the user clicks outside of the overlay content
window.addEventListener('click', function(event) {
    if (event.target === overlay) {
        overlay.style.display = 'none';
    }
});

// Add event listeners to all "Reject" buttons
const rejectButtons = document.querySelectorAll('.reject-btn');

rejectButtons.forEach(button => {
    button.addEventListener('click', function() {
        // Ask for confirmation
        const isConfirmed = confirm('Are you sure you want to reject this request?');

        if (isConfirmed) {
            // Get the parent row of the clicked reject button
            const row = button.closest('tr');
            
            // Remove the row from the table
            row.remove();

            // Show rejection alert
            alert('Order rejected.');
        } else {
            // Show cancellation alert
            alert('Cancelled.');
        }
    });
});

// Add event listeners to all "Approve" buttons
const approveButtons = document.querySelectorAll('.approve-btn');

approveButtons.forEach(button => {
    button.addEventListener('click', function () {
        // Show confirmation alert
        const isConfirmed = confirm("Are you sure you want to approve this order?");
        
        if (!isConfirmed) {
            return; // Stop if admin clicks Cancel
        }

        // Show approved alert
        alert("Order approved.");

        // Get the row of the clicked approve button
        const row = button.closest('tr');

        // Extract data from the row
        const orderData = {
            orderId: row.querySelector('td:nth-child(1)').textContent,
            customerName: row.querySelector('td:nth-child(2)').textContent,
            totalAmount: row.querySelector('td:nth-child(4)').textContent,
            transactionDate: row.querySelector('td:nth-child(5)').textContent,
            gcashRefNumber: row.querySelector('td:nth-child(6)').textContent,
            contact: row.querySelector('td:nth-child(7)').textContent
        };

        // Store the data in sessionStorage
        sessionStorage.setItem('orderData', JSON.stringify(orderData));

        // Redirect to AdminOrders.html
        window.location.href = 'AdminOrders.html';
    });
});

// Wait for the document to load
document.addEventListener("DOMContentLoaded", function() {
    // Get the filter date input field
    const filterDate = document.getElementById("filter-date");

    // Get all table rows that we need to filter
    const rows = document.querySelectorAll(".customer-table tbody tr");

    // Add an event listener for the filter date change
    filterDate.addEventListener("change", function() {
        const selectedDate = filterDate.value; // The date in MM/DD/YYYY format
        const formattedDate = formatDate(selectedDate); // Format to MM/DD/YYYY

        // Filter rows based on the selected date
        rows.forEach(row => {
            const transactionDate = row.cells[4].textContent.trim(); // Get the transaction date from the 5th column

            // Compare formatted dates (both MM/DD/YYYY)
            if (transactionDate === formattedDate || selectedDate === "") {
                row.style.display = ""; // Show row if it matches the date or if no date is selected
            } else {
                row.style.display = "none"; // Hide row if it doesn't match
            }
        });
    });
});

// Function to format the date (MM/DD/YYYY)
function formatDate(date) {
    const dateObj = new Date(date);
    const month = (dateObj.getMonth() + 1).toString().padStart(2, '0'); // Get month and pad it with leading zero if needed
    const day = dateObj.getDate().toString().padStart(2, '0'); // Get day and pad it with leading zero if needed
    const year = dateObj.getFullYear(); // Get full year

    return `${month}/${day}/${year}`; // Return formatted date as MM/DD/YYYY
}

function filterOrders() {
    const searchTerm = document.getElementById('search-bar').value.toLowerCase();
    
    // Get all the rows in the table
    const rows = document.querySelectorAll('.customer-table tbody tr');
    
    // Loop through each row and check if any of the cells match the search term
    rows.forEach(row => {
        const columns = row.querySelectorAll('td');
        
        // Get the content of the columns we want to filter by
        const orderId = columns[0].textContent.toLowerCase();
        const customerName = columns[1].textContent.toLowerCase();
        const gcashRef = columns[5].textContent.toLowerCase();
        const contactNumber = columns[6].textContent.toLowerCase();
        
        // If the search term matches any column (Order ID, Customer Name, GCash Ref, Contact Number), show the row
        if (orderId.includes(searchTerm) || customerName.includes(searchTerm) || gcashRef.includes(searchTerm) || contactNumber.includes(searchTerm)) {
            row.style.display = ''; // Show the row
        } else {
            row.style.display = 'none'; // Hide the row
        }
    });
}

function releaseTimeSlot(date, time) {
    let bookings = JSON.parse(localStorage.getItem("bookings")) || {};
    if (bookings[date]) {
        bookings[date] = bookings[date].filter(t => t !== time);
        if (bookings[date].length === 0) {
            delete bookings[date];
        }
        localStorage.setItem("bookings", JSON.stringify(bookings));
        alert(`Time slot ${time} on ${date} is now available again.`);
    }
}
