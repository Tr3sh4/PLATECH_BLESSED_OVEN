// List of products and prices
const products = {
    cakes: [
        { name: "Black Forest Cake", price: 600.00 },
        { name: "Ube Cake", price: 650.00 },
        { name: "Red Velvet Cake", price: 700.00 }
    ],
    cupcakes: [
        { name: "Red Velvet Cupcakes", price: 300.00 },
        { name: "Ube Cupcakes", price: 350.00 },
        { name: "Chocolate Cupcakes", price: 320.00 }
    ],
    pies: [
        { name: "Classic Apple Pie", price: 75.00 },
        { name: "Lemon Meringue Pie", price: 85.00 },
        { name: "Pumpkin Pie", price: 80.00 }
    ],
    donuts: [
        { name: "Glazed Donuts", price: 150.00 },
        { name: "Chocolate Donuts", price: 180.00 },
        { name: "Cinnamon Sugar Donuts", price: 160.00 }
    ],
    cookies: [
        { name: "Chocolate Chip Cookies", price: 200.00 },
        { name: "Oatmeal Raisin Cookies", price: 220.00 },
        { name: "Double Chocolate Cookies", price: 230.00 }
    ]
};

// Format price to two decimal places
function formatPrice(price) {
    return price.toFixed(2);  // Ensures two decimal places
}

// Get the overlay and close button elements
const overlay = document.getElementById('overlay');
const closeOverlayBtn = document.getElementById('close-overlay');

// Get the "Edit Order" and "Save Changes" buttons
const editOrderBtn = document.getElementById('edit-order');
const saveChangesBtn = document.getElementById('save-changes');

// Get all the "VIEW" links
const viewButtons = document.querySelectorAll('.view-btn');

// Add event listeners to all "VIEW" buttons
viewButtons.forEach(button => {
    button.addEventListener('click', function() {
        // Get the customer name from the data-name attribute of the clicked button
        const customerName = button.getAttribute('data-name');
        
        // Get the order details from the data-order attribute (JSON string)
        const orderDetails = JSON.parse(button.getAttribute('data-order'));
        
        // Get the address, delivery date, and delivery time from the data attributes
        const customerAddress = button.getAttribute('data-address');
        const deliveryDate = button.getAttribute('data-delivery');
        const deliveryTime = button.getAttribute('data-time'); // assuming the delivery time is stored in a "data-time" attribute

        // Set the customer name inside the overlay
        document.getElementById('customer-name').textContent = customerName;

        // Build the HTML for the order details
        let orderDetailsHTML = `<table>
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>`;

        // Variable to store the total payment
        let totalPayment = 0;

        // Loop through each item in the order and add a row to the table
        orderDetails.forEach(item => {
            // Get category based on item name
            const category = getCategoryByName(item.item);
            
            // Build a dropdown for the category
            let categoryDropdownHTML = `<select class="order-category" data-category="${category}" disabled>
                ${Object.keys(products).map(cat => ` 
                    <option value="${cat}" ${cat === category ? 'selected' : ''}>${cat.charAt(0).toUpperCase() + cat.slice(1)}</option>
                `).join('')}
            </select>`;

            // Build a dropdown for products in the selected category
            let productDropdownHTML = `<select class="order-item" data-category="${category}" data-index="${item.index}" disabled>
                ${products[category].map(product => `
                    <option value="${product.name}" ${product.name === item.item ? 'selected' : ''}>${product.name}</option>
                `).join('') }
            </select>`;

            // Add a row with category, product, quantity, and amount
            orderDetailsHTML += `
                <tr>
                    <td>${categoryDropdownHTML}</td>
                    <td>${productDropdownHTML}</td>
                    <td><input type="number" class="order-quantity" value="${item.quantity}" min="1" disabled></td>
                    <td><input type="text" class="order-amount" value="₱${formatPrice(item.amount)}" disabled></td>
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
        document.getElementById('delivery-time').textContent = deliveryTime; // Set the delivery time

        // Set the total payment in the overlay, formatted as two decimal places
        document.getElementById('total-payment').textContent = formatPrice(totalPayment);

        // Display the overlay
        overlay.style.display = 'flex';

        // Enable the Edit Order button
        editOrderBtn.style.display = 'inline-block';

        // Disable editing when initially viewing the order
        disableEditing();

        // Add event listeners to update amount when item or quantity changes
        updateAmounts();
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

// Function to enable the order details for editing
function enableEditing() {
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');
    const orderItems = document.querySelectorAll('.order-item');
    const orderCategories = document.querySelectorAll('.order-category');

    // Enable the input fields for quantity, amount, item selection, and category selection
    orderQuantities.forEach(input => input.disabled = false);
    orderAmounts.forEach(input => input.disabled = false);
    orderItems.forEach(select => select.disabled = false);
    orderCategories.forEach(select => select.disabled = false);

    // Hide the Edit Order button and show the Save Changes button
    editOrderBtn.style.display = 'none';
    saveChangesBtn.style.display = 'inline-block';
}

// Function to disable the order details (when viewing)
function disableEditing() {
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');
    const orderItems = document.querySelectorAll('.order-item');
    const orderCategories = document.querySelectorAll('.order-category');

    // Disable the input fields for quantity, amount, item selection, and category selection
    orderQuantities.forEach(input => input.disabled = true);
    orderAmounts.forEach(input => input.disabled = true);
    orderItems.forEach(select => select.disabled = true);
    orderCategories.forEach(select => select.disabled = true);

    // Hide the Save Changes button by default
    saveChangesBtn.style.display = 'none';
}

// Track if any changes were made during editing
let changesMade = false;

// Function to save the changes to the order details
function saveChanges() {
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');
    const orderItems = document.querySelectorAll('.order-item');
    const orderCategories = document.querySelectorAll('.order-category');

    // Calculate the updated total payment
    let totalPayment = 0;
    orderQuantities.forEach((quantityInput, index) => {
        const amountInput = orderAmounts[index];
        const itemSelect = orderItems[index];
        const categorySelect = orderCategories[index];

        const quantity = parseInt(quantityInput.value);
        const selectedItemName = itemSelect.value;
        const selectedItemCategory = categorySelect.value;
        const itemPrice = products[selectedItemCategory].find(product => product.name === selectedItemName).price;

        const amount = quantity * itemPrice;
        totalPayment += amount;

        // Check if any changes were made by comparing with original values
        const originalQuantity = parseInt(amountInput.getAttribute('data-original-quantity'));
        const originalItem = amountInput.getAttribute('data-original-item');
        const originalCategory = amountInput.getAttribute('data-original-category');
        
        if (quantity !== originalQuantity || selectedItemName !== originalItem || selectedItemCategory !== originalCategory) {
            changesMade = true;
        }

        // Update the amount input field with the new price
        amountInput.value = `₱${amount.toFixed(2)}`;
    });

    // Update the total payment displayed in the overlay
    document.getElementById('total-payment').textContent = totalPayment.toFixed(2);

    // Disable the input fields again after saving
    disableEditing();

    // Show the Edit Order button and hide the Save Changes button
    editOrderBtn.style.display = 'inline-block';
    saveChangesBtn.style.display = 'none';

    // Change the status of the order based on whether changes were made
    const orderId = document.getElementById('order-id').value;  // Assuming there's an input for order ID
    const statusCell = document.querySelector(`#sales-table-body tr[data-order-id="${orderId}"] td:last-child`);  // Target the status column for the specific row
    if (statusCell) {
        statusCell.textContent = changesMade ? 'Changed' : 'Done';  // Update the status based on whether changes were made
    }

    // Optionally, you can trigger the `filterOrders` function to refresh the table based on the new status
    filterOrders();
}

// Disable editing when "Save Changes" is clicked
saveChangesBtn.addEventListener('click', function() {
    // Display an alert instead of confirmation
    alert("Changes saved successfully!");

    saveChanges(); // Proceed with saving changes immediately
});

// Add event listener for the Edit Order button
editOrderBtn.addEventListener('click', enableEditing);

// Add event listener for the Done button
document.addEventListener("DOMContentLoaded", () => {
    const doneButtons = document.querySelectorAll(".approve-btn");

    doneButtons.forEach(button => {
        button.addEventListener("click", function() {
            // Ask for confirmation before marking the order as "Done"
            const confirmDone = confirm('Are you sure you want to mark this order as "Done"?');

            if (!confirmDone) return;  // Exit if user clicks "Cancel"

            const row = this.closest('tr');
            const orderData = {
                orderId: row.querySelector('td:nth-child(1)').textContent,
                customerName: row.querySelector('td:nth-child(2)').textContent,
                orderDetails: row.querySelector('td:nth-child(3) a').getAttribute('data-order'),
                totalAmount: row.querySelector('td:nth-child(4)').textContent,
                transactionDate: row.querySelector('td:nth-child(5)').textContent,
                gcashReference: row.querySelector('td:nth-child(6)').textContent,
                contact: row.querySelector('td:nth-child(7)').textContent
            };

            // Store the order data in localStorage
            localStorage.setItem('orderData', JSON.stringify(orderData));

            // Optionally, update the status in the table to 'Done'
            const statusCell = row.querySelector('td:nth-child(8)');
            statusCell.textContent = changesMade ? 'Changed' : 'Done';  // Set the status based on whether changes were made

            // Redirect to AdminSales.html page
            window.location.href = "AdminSales.html";
        });
    });
});

// Add event listener for the Save Changes button
saveChangesBtn.addEventListener('click', function() {
    saveChanges(); // Proceed with saving changes immediately
});


// Helper function to get the category of the item
function getCategoryByName(itemName) {
    // Loop through the categories to find the item
    for (const category in products) {
        const product = products[category].find(item => item.name === itemName);
        if (product) {
            return category;
        }
    }
    return null; // Return null if no category is found
}

// Function to update amounts dynamically when an item or quantity changes
function updateAmounts() {
    const orderItems = document.querySelectorAll('.order-item');
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');

    orderItems.forEach((itemSelect, index) => {
        itemSelect.addEventListener('change', function() {
            const selectedItemName = itemSelect.value;
            const selectedItemCategory = itemSelect.getAttribute('data-category');
            const itemPrice = products[selectedItemCategory].find(product => product.name === selectedItemName).price;

            // Update amount based on selected item and quantity
            const quantity = parseInt(orderQuantities[index].value);
            const amount = quantity * itemPrice;

            // Update the amount input field
            orderAmounts[index].value = `₱${amount.toFixed(2)}`;
            updateTotalPayment();
        });
    });

    orderQuantities.forEach((quantityInput, index) => {
        quantityInput.addEventListener('input', function() {
            const selectedItemName = orderItems[index].value;
            const selectedItemCategory = orderItems[index].getAttribute('data-category');
            const itemPrice = products[selectedItemCategory].find(product => product.name === selectedItemName).price;

            // Update amount based on selected item and quantity
            const quantity = parseInt(quantityInput.value);
            const amount = quantity * itemPrice;

            // Update the amount input field
            orderAmounts[index].value = `₱${amount.toFixed(2)}`;
            updateTotalPayment();
        });
    });
}

// Function to update the total payment after each change
function updateTotalPayment() {
    const orderAmounts = document.querySelectorAll('.order-amount');
    let totalPayment = 0;

    orderAmounts.forEach(amountInput => {
        totalPayment += parseFloat(amountInput.value.replace('₱', ''));
    });

    document.getElementById('total-payment').textContent = totalPayment.toFixed(2);
}
// Function to update product dropdown based on category
function updateProductDropdown(selectCategory) {
    const orderItems = document.querySelectorAll('.order-item');

    orderItems.forEach(itemSelect => {
        // Find the selected category
        const selectedCategory = selectCategory || itemSelect.getAttribute('data-category');

        // Get the products from the selected category
        const productsInCategory = products[selectedCategory];

        // Clear existing options in the product dropdown
        itemSelect.innerHTML = '';

        // Add new options based on the selected category
        productsInCategory.forEach(product => {
            const option = document.createElement('option');
            option.value = product.name;
            option.textContent = product.name;
            itemSelect.appendChild(option);
        });

        // Set the default product value after updating
        if (selectCategory) {
            itemSelect.value = productsInCategory[0].name; // Set the first product as default
        }
    });
}

// Event listener for category selection change
document.querySelectorAll('.order-category').forEach(selectCategory => {
    selectCategory.addEventListener('change', function() {
        const selectedCategory = selectCategory.value;
        // Update the product dropdown based on selected category
        updateProductDropdown(selectedCategory);
    });
});

// Initialize the product dropdown with default category values when overlay is displayed
window.addEventListener('DOMContentLoaded', () => {
    updateProductDropdown();
});
// Event listener for category selection change
function addCategoryChangeListener() {
    const orderCategories = document.querySelectorAll('.order-category');
    const orderItems = document.querySelectorAll('.order-item');

    orderCategories.forEach((selectCategory, index) => {
        selectCategory.addEventListener('change', function() {
            const selectedCategory = selectCategory.value;
            const itemSelect = orderItems[index];

            // Update the data-category attribute
            itemSelect.setAttribute('data-category', selectedCategory);

            // Update the product dropdown options
            itemSelect.innerHTML = '';

            products[selectedCategory].forEach(product => {
                const option = document.createElement('option');
                option.value = product.name;
                option.textContent = product.name;
                itemSelect.appendChild(option);
            });

            // Update the amount automatically based on the first product
            const quantity = parseInt(document.querySelectorAll('.order-quantity')[index].value);
            const itemPrice = products[selectedCategory][0].price;
            document.querySelectorAll('.order-amount')[index].value = `₱${(quantity * itemPrice).toFixed(2)}`;

            // Update total payment
            updateTotalPayment();
        });
    });
}
editOrderBtn.addEventListener('click', function() {
    enableEditing();
    addCategoryChangeListener(); // <<--- ADD THIS
});

// Get the "Add Product" button
const addProductBtn = document.getElementById('add-product');

// Get the "Save Changes" button
const saveChangesbtn = document.getElementById('save-changes');

// Get the "Edit Order" button
const editOrderbtn = document.getElementById('edit-order');

// Function to add a new row with editable fields
addProductBtn.addEventListener('click', function () {
    const confirmAdd = confirm('Are you sure you want to add a new product row?');
    if (!confirmAdd) return;  // Exit if user cancels

    const orderTableBody = document.querySelector('#order-details table tbody');

    // Create a new row with empty product fields
    const newRow = document.createElement('tr');

    // Create the new row HTML with a default empty product selection and remove button
    newRow.innerHTML = `
        <td>
            <select class="order-category">
                <option value="" disabled selected>Select Category</option>
                ${Object.keys(products).map(cat => `<option value="${cat}">${cat.charAt(0).toUpperCase() + cat.slice(1)}</option>`).join('')}
            </select>
        </td>
        <td>
            <select class="order-item">
                <option value="" disabled selected>Select Product</option>
            </select>
        </td>
        <td><input type="number" class="order-quantity" value="1" min="1"></td>
        <td><input type="text" class="order-amount" value="₱0.00" readonly></td>
        <td><button class="remove-row">X</button></td>
    `;

    // After inserting the new row
    const categorySelect = newRow.querySelector('.order-category');
    const productSelect = newRow.querySelector('.order-item');
    const removeButton = newRow.querySelector('.remove-row');

    // Add event listener for removing the row
    removeButton.addEventListener('click', function () {
        const confirmRemove = confirm('Are you sure you want to remove this row?');
        if (confirmRemove) {
            newRow.remove(); // Remove the row from the table
            updateTotalPayment(); // Recalculate the total after removal
        }
    });

    // When category is selected, populate the product options
    categorySelect.addEventListener('change', function () {
        const selectedCategory = this.value;
        const items = products[selectedCategory];

        // Clear previous options
        productSelect.innerHTML = '<option value="" disabled selected>Select Product</option>';

        // Populate new options without showing the price
        items.forEach(item => {
            const option = document.createElement('option');
            option.value = item.name;
            option.textContent = item.name;
            option.dataset.price = item.price;
            productSelect.appendChild(option);
        });
    });

    // Get references again
    const quantityInput = newRow.querySelector('.order-quantity');
    const amountField = newRow.querySelector('.order-amount');

    // When product is selected, calculate the amount
    productSelect.addEventListener('change', function () {
        updateRowAmount(productSelect, quantityInput, amountField);
        updateTotalPayment();  // Recalculate total payment after each change
    });

    // When quantity is changed, recalculate the amount
    quantityInput.addEventListener('input', function () {
        updateRowAmount(productSelect, quantityInput, amountField);
        updateTotalPayment();  // Recalculate total payment after each change
    });

    // Append the new row to the table
    orderTableBody.appendChild(newRow);

    // Enable the newly added fields for editing
    const newCategory = newRow.querySelector('.order-category');
    const newItem = newRow.querySelector('.order-item');
    const newQuantity = newRow.querySelector('.order-quantity');
    const newAmount = newRow.querySelector('.order-amount');

    newCategory.disabled = false;
    newItem.disabled = false;
    newQuantity.disabled = false;
    newAmount.readOnly = true;

    // Optional helper functions (if defined)
    updateProductDropdown?.();  // This should populate products in category if not already done
    updateTotalPayment?.();  // Recalculate total payment after adding new row
});

// Function to update the row's amount based on selected product and quantity
function updateRowAmount(productSelect, quantityInput, amountField) {
    const selectedOption = productSelect.options[productSelect.selectedIndex];
    if (!selectedOption || !selectedOption.dataset.price) return;

    const price = parseFloat(selectedOption.dataset.price);
    const quantity = parseInt(quantityInput.value) || 1;
    const amount = price * quantity;
    amountField.value = `₱${amount.toFixed(2)}`;
}

// Function to update total payment by summing all rows
function updateTotalPayment() {
    const orderAmounts = document.querySelectorAll('.order-amount');
    let totalPayment = 0;

    orderAmounts.forEach(amountInput => {
        const numericValue = parseFloat(amountInput.value.replace('₱', '').replace(',', '').trim());
        if (!isNaN(numericValue)) {
            totalPayment += numericValue;
        }
    });

    document.getElementById('total-payment').textContent = `${totalPayment.toFixed(2)}`;
}

// Store removed <td> cells for restoring later
const removedXCells = new Map();

// Save Changes: remove the X button cells to shrink the table
saveChangesbtn.addEventListener('click', function () {
    removedXCells.clear(); // Clear previously stored cells

    const rows = document.querySelectorAll('#order-details table tbody tr');
    rows.forEach((row, index) => {
        const xButton = row.querySelector('.remove-row');
        if (xButton) {
            const td = xButton.closest('td');
            removedXCells.set(index, td); // Store it with the row index
            td.remove(); // Remove the cell containing the 'X' button
        }
    });
    updateTotalPayment();  // Recalculate total after removing X buttons
});

// Edit Order: restore the X button cells
editOrderbtn.addEventListener('click', function () {
    const rows = document.querySelectorAll('#order-details table tbody tr');

    rows.forEach((row, index) => {
        // Only add if it was removed and isn't already back
        if (removedXCells.has(index)) {
            const td = removedXCells.get(index);
            const lastCell = row.lastElementChild;

            // Append the stored X button cell at the end of the row
            row.appendChild(td);
        }
    });
});


// Enable editing when "Edit Order" is clicked
function enableEditing() {
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');
    const orderItems = document.querySelectorAll('.order-item');
    const orderCategories = document.querySelectorAll('.order-category');

    orderQuantities.forEach(input => input.disabled = false);
    orderAmounts.forEach(input => input.readOnly = true); // Keep it read-only
    orderItems.forEach(select => select.disabled = false);
    orderCategories.forEach(select => select.disabled = false);

    editOrderBtn.style.display = 'none';
    saveChangesBtn.style.display = 'inline-block';
    addProductBtn.style.display = 'inline-block';
}

// Disable all fields when viewing
function disableEditing() {
    const orderQuantities = document.querySelectorAll('.order-quantity');
    const orderAmounts = document.querySelectorAll('.order-amount');
    const orderItems = document.querySelectorAll('.order-item');
    const orderCategories = document.querySelectorAll('.order-category');

    orderQuantities.forEach(input => input.disabled = true);
    orderAmounts.forEach(input => input.readOnly = true); // Keep it uneditable but visible
    orderItems.forEach(select => select.disabled = true);
    orderCategories.forEach(select => select.disabled = true);

    saveChangesBtn.style.display = 'none';
    addProductBtn.style.display = 'none';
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
// Function to format the date (MM/DD/YYYY)
function formatDate(date) {
    const dateObj = new Date(date);
    const month = (dateObj.getMonth() + 1).toString().padStart(2, '0'); // Get month and pad it with leading zero if needed
    const day = dateObj.getDate().toString().padStart(2, '0'); // Get day and pad it with leading zero if needed
    const year = dateObj.getFullYear(); // Get full year

    return `${month}/${day}/${year}`; // Return formatted date as MM/DD/YYYY
}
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