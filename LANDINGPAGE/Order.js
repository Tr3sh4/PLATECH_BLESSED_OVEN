const productOptions = {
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


// Update product options based on selected category
function updateProducts() {
    const categorySelect = document.getElementById("category");
    const productSelect = document.getElementById("product");
    const priceInput = document.getElementById("price");


    const selectedCategory = categorySelect.value;
    productSelect.innerHTML = '<option value="" disabled selected>Select a product</option>';


    if (productOptions[selectedCategory]) {
        productOptions[selectedCategory].forEach((product) => {
            const option = document.createElement("option");
            option.value = product.name;
            option.textContent = product.name;
            option.setAttribute("data-price", product.price);
            productSelect.appendChild(option);
        });
    }


    priceInput.value = 0;
}
// Update price when a product is selected
document.getElementById("product").addEventListener("change", function () {
    const selectedOption = this.options[this.selectedIndex];
    const price = parseFloat(selectedOption.getAttribute("data-price") || 0);
    document.getElementById("price").value = price.toFixed(2); // Ensures two decimal places


    updateTotalAmount(); // Update the total price
});


// Update total and downpayment when quantity is changed
document.getElementById("quantity").addEventListener("input", updateTotalAmount);


// Function to update total and downpayment for the products
function updateTotalAmount() {
    let total = 0;
    const priceInputs = document.querySelectorAll("input[name='price']");
    const quantityInputs = document.querySelectorAll("input[name='quantity']");

    // Calculate the total amount and downpayment (50% of total)
    for (let i = 0; i < priceInputs.length; i++) {
        const price = parseFloat(priceInputs[i].value) || 0;  // Ensure price defaults to 0 if empty or invalid
        const quantity = parseInt(quantityInputs[i].value) || 1;  // Ensure quantity defaults to 1 if empty or invalid
        total += price * quantity;
    }

    const downpayment = total * 0.5;  // 50% of the total amount

    // Update total and downpayment fields
    document.getElementById("total-amount").value = total.toFixed(2);  // Two decimal places
    document.getElementById("downpayment").value = downpayment.toFixed(2);  // Two decimal places
}

// Call the updateTotalAmount function on page load to initialize values
window.onload = updateTotalAmount;



// Add and remove product rows dynamically
document.addEventListener("DOMContentLoaded", function () {
    // Add product row
    document.getElementById("add-product-btn").addEventListener("click", function () {
        const container = document.getElementById("products-container");
        const productGroups = container.querySelectorAll(".product-group");
        const lastGroup = productGroups[productGroups.length - 1];
        const clone = lastGroup.cloneNode(true);

        // Reset form values in the cloned element
        clone.querySelectorAll("select, input").forEach((input) => {
            if (input.tagName === "SELECT") {
                input.selectedIndex = 0;  // Reset the category and product selection
            } else {
                input.value = input.name === "price[]" ? "0" : "1";  // Initialize quantity to 1
            }
        });

        // Add event listener for quantity change in the newly added product row
        const newQuantityInput = clone.querySelector("input[name='quantity']");
        newQuantityInput.addEventListener("input", function () {
            updateTotalAmount();  // Recalculate total when quantity changes
            updateRowTotal(clone); // Optionally, update row total as well
        });

        // Append the cloned product group to the container
        container.appendChild(clone);

        updateTotalAmount(); // Recalculate total after adding a new product row
        updateRowTotal(clone); // Immediately update the row total for the new row
    });
});

// Function to update total and downpayment for the products
function updateTotalAmount() {
    let total = 0;
    const priceInputs = document.querySelectorAll("input[name='price']");
    const quantityInputs = document.querySelectorAll("input[name='quantity']");

    // Calculate the total amount and downpayment (50% of total)
    for (let i = 0; i < priceInputs.length; i++) {
        const price = parseFloat(priceInputs[i].value || 0);
        const quantity = parseInt(quantityInputs[i].value || 1);
        total += price * quantity;
    }

    const downpayment = total * 0.5;  // 50% of the total amount

    // Update total and downpayment fields
    document.getElementById("total-amount").value = total.toFixed(2);  // Two decimal places
    document.getElementById("downpayment").value = downpayment.toFixed(2);  // Two decimal places
}

// Function to update the total for each row
function updateRowTotal(row) {
    const priceInput = row.querySelector("input[name='price']");
    const quantityInput = row.querySelector("input[name='quantity']");
    let rowTotal = row.querySelector(".row-total"); // This is where we'll show the product's total

    // If the row doesn't have a total element, add one
    if (!rowTotal) {
        rowTotal = document.createElement("div");
        rowTotal.classList.add("row-total");
        rowTotal.classList.add("col-md-4");
        row.appendChild(rowTotal);
    }

    const price = parseFloat(priceInput.value || 0);
    const quantity = parseInt(quantityInput.value || 1);
    const rowTotalAmount = price * quantity;

    // Recalculate the grand total after updating the row total
    updateTotalAmount();
}
// Function to update product options based on the selected category
function updateProductOptions(selectElement) {
    const productSelect = selectElement.closest('.product-row').querySelector('select[name="product"]');
    const category = selectElement.value;

    const productOptions = {
        cakes: ["Chocolate Cake", "Vanilla Cake", "Red Velvet Cake"],
        cupcakes: ["Vanilla Cupcake", "Chocolate Cupcake", "Ube Cupcake"],
        pies: ["Apple Pie", "Lemon Meringue Pie", "Pumpkin Pie"],
        donuts: ["Glazed Donut", "Chocolate Donut", "Cinnamon Donut"],
        cookies: ["Chocolate Chip Cookie", "Oatmeal Cookie", "Peanut Butter Cookie"]
    };

    productSelect.innerHTML = '<option value="" disabled selected>Select a product</option>';

    if (productOptions[category]) {
        productOptions[category].forEach(product => {
            const option = document.createElement("option");
            option.value = product;
            option.textContent = product;
            productSelect.appendChild(option);
        });
    }

    // Enable the product select dropdown after selecting a category
    productSelect.disabled = false;
}

// Update price when a product is selected
document.addEventListener("change", function(event) {
    if (event.target && event.target.matches("select[name='product']")) {
        const selectedOption = event.target.options[event.target.selectedIndex];
        const price = getPriceByProduct(selectedOption.value);
        const priceInput = event.target.closest('.product-row').querySelector('input[name="price"]');
        priceInput.value = price.toFixed(2);  // Ensures two decimal places
        updateRowTotal(event.target.closest('.product-row')); // Recalculate the row total
    }

    if (event.target && event.target.matches("input[name='quantity']")) {
        updateRowTotal(event.target.closest('.product-row')); // Recalculate the row total when quantity changes
    }
});

// Get price by product name (based on the product options defined earlier)
function getPriceByProduct(productName) {
    const prices = {
        "Chocolate Cake": 600,
        "Vanilla Cake": 550,
        "Red Velvet Cake": 650,
        "Vanilla Cupcake": 300,
        "Chocolate Cupcake": 320,
        "Ube Cupcake": 350,
        "Apple Pie": 75,
        "Lemon Meringue Pie": 85,
        "Pumpkin Pie": 80,
        "Glazed Donut": 150,
        "Chocolate Donut": 180,
        "Cinnamon Donut": 160,
        "Chocolate Chip Cookie": 200,
        "Oatmeal Cookie": 220,
        "Peanut Butter Cookie": 230
    };

    return prices[productName] || 0;
}

// Add new product row
document.getElementById("add-product-btn").addEventListener("click", function () {
    const productsContainer = document.getElementById("products-container");

    // Show the container
    productsContainer.style.display = "block";

    // Create one product row
    const productRow = document.createElement("div");
    productRow.classList.add("row", "product-row", "mb-4");

    productRow.innerHTML = `        
        <div class="col-md-12 mb-3">
            <label for="category">Select Category</label>
            <select class="form-control" name="category" onchange="updateProductOptions(this)" required>
                <option value="" disabled selected>Select a category</option>
                <option value="cakes">Cakes</option>
                <option value="cupcakes">Cupcakes</option>
                <option value="pies">Pies</option>
                <option value="donuts">Donuts</option>
                <option value="cookies">Cookies</option>
            </select>
        </div>

        <div class="col-md-4 mb-3">
            <label for="product">Select Product</label>
            <select class="form-control" name="product" required>
                <option value="" disabled selected>Select a product</option>
            </select>
        </div>

        <div class="col-md-4 mb-3">
            <label for="quantity">Quantity</label>
            <input type="number" class="form-control" name="quantity" min="1" value="1" required>
        </div>

        <div class="col-md-4 mb-3">
            <label for="price">Price</label>
            <div class="d-flex justify-content-between align-items-center">
                <input type="text" class="form-control" name="price" readonly value="0">
                <button type="button" class="btn btn-danger remove-product" onclick="removeProduct(this)" style="margin-left: 10px;">
                    X
                </button>
            </div>
        </div>
    `;

    productsContainer.appendChild(productRow);
});

// Function to remove the product row when clicking the "X" button
function removeProduct(button) {
    const productRow = button.closest('.product-row');
    const previousProductRow = productRow.previousElementSibling; // Get the previous product row

    // Remove the current product row
    productRow.remove();

    // If there is a previous product row, scroll to it
    if (previousProductRow) {
        previousProductRow.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Recalculate the total and downpayment after removal
    updateTotalAmount();
}


let transactionCounter = parseInt(localStorage.getItem('transactionCounter') || '1');


function generateTransactionNumber() {
    const now = new Date();
    const year = now.getFullYear().toString().slice(2); // Last two digits of year (e.g., 2025 -> "25")
    const month = (now.getMonth() + 1).toString().padStart(2, '0'); // Month with leading 0


    const currentMonthKey = `${year}${month}`; // e.g., "2505"


    // Get stored values
    const lastMonthKey = localStorage.getItem('lastTransactionMonth');
    let transactionCounter = parseInt(localStorage.getItem('transactionCounter')) || 1;


    // If it's a new month, reset counter
    if (lastMonthKey !== currentMonthKey) {
        transactionCounter = 1;
    }


    const sequentialId = transactionCounter.toString().padStart(3, '0'); // "001", "002", etc.
    const transactionNumber = `${currentMonthKey}${sequentialId}`; // e.g., "2505001"


    // Save updated values
    transactionCounter++;
    localStorage.setItem('transactionCounter', transactionCounter);
    localStorage.setItem('lastTransactionMonth', currentMonthKey);


    return transactionNumber;
}


// Handle form submission and display transaction number
document.querySelector("form").addEventListener("submit", function (e) {
    e.preventDefault(); // prevent actual form submission

    const productRows = document.querySelectorAll(".product-row");
    let allValid = true;

    productRows.forEach((row) => {
        const category = row.querySelector("select[name='category']");
        const product = row.querySelector("select[name='product']");
        const quantity = row.querySelector("input[name='quantity']");
        const price = row.querySelector("input[name='price']");

        if (!category.value || !product.value || quantity.value <= 0 || price.value === "0") {
            allValid = false;
            row.classList.add("has-error");
        } else {
            row.classList.remove("has-error");
        }
    });

    const total = parseFloat(document.getElementById("total-amount").value || 0);
    const requiredDownpayment = total * 0.5;
    const downpaymentField = document.getElementById("downpayment-amount");
    const enteredDownpayment = parseFloat(downpaymentField.value || 0);

    if (enteredDownpayment < requiredDownpayment) {
        allValid = false;
        alert("Downpayment must be at least 50% of the total amount.");
        downpaymentField.scrollIntoView({ behavior: "smooth", block: "center" });
        downpaymentField.focus();
    } else if (enteredDownpayment > total) {
        allValid = false;
        alert("Downpayment cannot be greater than the total amount.");
        downpaymentField.scrollIntoView({ behavior: "smooth", block: "center" });
        downpaymentField.focus();
    } else {
        alert("Order placed! Please wait for the approval through your provided contact number. Thank you!");
        this.reset();
        document.getElementById("total-amount").value = "";
        document.getElementById("downpayment-amount").value = "";

        // Clear all product rows
        document.getElementById("products-container").innerHTML = "";
        document.getElementById("products-container").style.display = "none";
    }

    if (allValid) {
        const transactionNumber = generateTransactionNumber();
        const transactionNumberElement = document.getElementById("transaction-number");
        transactionNumberElement.innerText = transactionNumber;

        const existingMessage = document.querySelector(".approval-message");
        if (existingMessage) existingMessage.remove();

        const approvalMessageElement = document.createElement("p");
        approvalMessageElement.innerText = "Please wait for order approval.";
        approvalMessageElement.classList.add("approval-message");
        transactionNumberElement.parentNode.appendChild(approvalMessageElement);

        transactionNumberElement.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
});

// Ensure the GCash reference number is formatted as '#### ### ######' (13 digits with spaces)
document.getElementById('gcash-reference-number').addEventListener('input', function() {
    let value = this.value.replace(/\D/g, ''); // Remove non-numeric characters


    // Format the number as #### ### ######
    if (value.length > 4) {
        value = value.slice(0, 4) + ' ' + value.slice(4);
    }
    if (value.length > 8) {
        value = value.slice(0, 8) + ' ' + value.slice(8);
    }


    // Limit the value to 13 digits with the format
    if (value.length > 15) {
        value = value.slice(0, 15);
    }


    this.value = value; // Update the input value


    // Optionally, add feedback if the number is not yet 13 digits
    if (value.length < 15) {
        this.setCustomValidity("GCash reference number must be 13 digits.");
    } else {
        this.setCustomValidity(""); // Clear custom validity
    }
});
let formSubmitted = false; // Track if form has been submitted


const chosenDateTimeSet = new Set();


// Event listeners for changes in date and time
document.getElementById("delivery-date").addEventListener("change", updateChosenDateTime);
document.getElementById("delivery-time").addEventListener("change", updateChosenDateTime);


// Set the minimum date for the date picker to 3 days from today
document.addEventListener("DOMContentLoaded", function() {
    const today = new Date();
    const threeDaysFromNow = new Date(today);
    threeDaysFromNow.setDate(today.getDate() + 3);
   
    // Format the date as YYYY-MM-DD to use in the input field
    const minDate = threeDaysFromNow.toISOString().split("T")[0];
    document.getElementById("delivery-date").setAttribute("min", minDate);
});


// Update the chosen date and time
function updateChosenDateTime() {
    const date = document.getElementById("delivery-date").value;
    const time = document.getElementById("delivery-time").value;
    const chosenTimesDiv = document.getElementById("chosen-times");


    if (date && time) {
        const dateTimeKey = `${date} ${time}`;


        // Check if the date and time are already selected
        if (chosenDateTimeSet.has(dateTimeKey)) {
            alert("This date and time has already been selected. Please choose a different time or date.");
            document.getElementById("delivery-time").value = "";  // Reset time selection
            return;
        }


        // Show the selected date and time
        chosenTimesDiv.innerHTML = `
            <div class="alert alert-info mt-3">
                Selected Delivery: <strong>${formatDate(date)}</strong> at <strong>${formatTime(time)}</strong>
            </div>
        `;


        // Enable the Place Order button once a valid date and time are selected
        document.getElementById("place-order-btn").disabled = false;
    }
}


// Format the date to MM/DD/YYYY
function formatDate(dateStr) {
    const [year, month, day] = dateStr.split("-");
    return `${month}/${day}/${year}`;
}


// Place Order button click handler
document.getElementById("place-order-btn").addEventListener("click", function() {
    const date = document.getElementById("delivery-date").value;
    const time = document.getElementById("delivery-time").value;
    const orderPlacedAlert = document.getElementById("order-placed-alert");
    const chosenTimesDiv = document.getElementById("chosen-times");


    if (!date || !time) {
        alert("Please select a valid delivery date and time.");
        return;
    }


    const dateTimeKey = `${date} ${time}`;
    if (!chosenDateTimeSet.has(dateTimeKey)) {
        // If the selected date and time are not already booked, proceed with the order
        chosenDateTimeSet.add(dateTimeKey);


        // Display 'Order Placed' alert
        orderPlacedAlert.style.display = "block";  // Make the alert visible


        // Hide the selected delivery info by setting the display to 'none'
        chosenTimesDiv.style.display = "none";  // Hide the chosen times


        // Optionally hide the alert after a few seconds
        setTimeout(function() {
            orderPlacedAlert.style.display = "none";  // Hide the alert again
        }, 3000); // Alert hides after 3 seconds
    }
});
