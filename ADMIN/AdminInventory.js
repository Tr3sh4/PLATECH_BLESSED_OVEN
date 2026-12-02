document.addEventListener("DOMContentLoaded", function () {
    const addBtn = document.querySelector(".add-btn");
    const tableBody = document.querySelector(".product-table tbody");

    addBtn.addEventListener("click", function () {
        const newRow = document.createElement("tr");

        newRow.innerHTML = `
            <td><input type="text" class="edit-input" placeholder="Enter product ID"></td>
            <td><input type="text" class="edit-input" placeholder="Enter product name"></td>
            <td><input type="number" class="edit-input" min="0" value="0"></td>
            <td><span class="stock-level" style="color: green;">In Stock</span></td>
            <td>
                <button class="save-btn">Save</button>
                <button class="cancel-btn">Cancel</button>
            </td>
        `;

        tableBody.appendChild(newRow);
        newRow.scrollIntoView({ behavior: "smooth", block: "center" });
        attachRowEvents(newRow);
    });

    const allRows = document.querySelectorAll(".product-table tbody tr");
    allRows.forEach(row => attachRowEvents(row));

    function attachRowEvents(row) {
        const saveBtn = row.querySelector(".save-btn");
        const cancelBtn = row.querySelector(".cancel-btn");
        const editBtn = row.querySelector(".edit-btn");
        const deleteBtn = row.querySelector(".delete-btn");
        const qtyInput = row.querySelector("input[type='number']");

        if (editBtn) {
            editBtn.addEventListener("click", () => enterEditMode(row));
        }

        if (deleteBtn) {
            deleteBtn.addEventListener("click", () => {
                if (confirm("Are you sure you want to delete this product?")) {
                    row.remove();
                }
            });
        }

        if (saveBtn) {
            saveBtn.addEventListener("click", () => {
                const idInputElement = row.querySelector("td:nth-child(1) input");
                const nameInputElement = row.querySelector("td:nth-child(2) input");
                const qtyInputElement = row.querySelector("td:nth-child(3) input");
        
                // Convert ID to number
                const productId = idInputElement ? Number(idInputElement.value.trim()) : Number(row.cells[0].textContent);
        
                const nameInput = nameInputElement ? nameInputElement.value.trim() : row.cells[1].textContent;
                const qtyInput = qtyInputElement ? parseInt(qtyInputElement.value.trim()) : parseInt(row.cells[2].textContent);
        
                // Validate productId as a number
                if (isNaN(productId) || productId <= 0 || !nameInput || isNaN(qtyInput) || qtyInput < 0) {
                    alert("Please fill in all fields correctly: ID (must be a valid number), product name, and a valid quantity.");
                    return;
                }
        
                const confirmSave = confirm("Are you sure you want to save changes?");
                if (confirmSave) {
                    const { stockLevel, color } = calculateStockLevel(qtyInput);
        
                    row.innerHTML = `
                        <td>${productId}</td>
                        <td>${nameInput}</td>
                        <td>${qtyInput}</td>
                        <td><span class="stock-level" style="color: ${color};">${stockLevel}</span></td>
                        <td>
                            <button class="edit-btn">Edit</button>
                            <button class="delete-btn">Delete</button>
                        </td>
                    `;
                    attachRowEvents(row);
                }
            });
        }
        
        if (cancelBtn) {
            cancelBtn.addEventListener("click", () => {
                const confirmCancel = confirm("Are you sure you want to cancel? Unsaved changes will be lost.");
                if (confirmCancel) {
                    if (row.dataset.originalName && row.dataset.originalQty) {
                        revertToOriginalState(row);
                    } else {
                        row.remove();
                    }
                }
            });
        }

        if (qtyInput) {
            qtyInput.addEventListener("input", () => {
                const qty = parseInt(qtyInput.value);
                const { stockLevel, color } = calculateStockLevel(qty);
                const stockSpan = row.querySelector(".stock-level");
                stockSpan.textContent = stockLevel;
                stockSpan.style.color = color;
            });
        }
    }

    function enterEditMode(row) {
        const productId = row.cells[0].textContent.trim();
        const name = row.cells[1].textContent.trim();
        const qty = row.cells[2].textContent.trim();
        const stockLevel = row.cells[3].textContent.trim();

        row.dataset.originalId = productId;
        row.dataset.originalName = name;
        row.dataset.originalQty = qty;
        row.dataset.originalStockLevel = stockLevel;

        row.innerHTML = `
            <td>${productId}</td>
            <td>${name}</td>
            <td><input type="number" class="edit-input" min="0" value="${qty}"></td>
            <td><span class="stock-level">${stockLevel}</span></td>
            <td>
                <button class="save-btn">Save</button>
                <button class="cancel-btn">Cancel</button>
            </td>
        `;
        attachRowEvents(row);
    }

    function revertToOriginalState(row) {
        row.innerHTML = `
            <td>${row.dataset.originalId}</td>
            <td>${row.dataset.originalName}</td>
            <td>${row.dataset.originalQty}</td>
            <td>${row.dataset.originalStockLevel}</td>
            <td>
                <button class="edit-btn">Edit</button>
                <button class="delete-btn">Delete</button>
            </td>
        `;
        attachRowEvents(row);
    }

    function calculateStockLevel(qty) {
        let stockLevel = "";
        let color = "";

        if (qty === 0) {
            stockLevel = "Out of Stock";
            color = "red";
        } else if (qty > 0 && qty < 5) {
            stockLevel = "Low Stock";
            color = "orange";
        } else {
            stockLevel = "In Stock";
            color = "green";
        }

        return { stockLevel, color };
    }
});

function filterInventory() {
    const statusFilter = document.getElementById("stock-filter").value; // Get selected stock status

    const rows = document.querySelectorAll('.product-table tbody tr');
    let noDataFound = true;

    rows.forEach(row => {
        const columns = row.querySelectorAll('td');
        const stockStatus = columns[3].textContent.trim(); // Get the stock status text (In Stock, Low Stock, Out of Stock)

        const matchesStatus = (statusFilter === "All" || stockStatus === statusFilter);

        if (matchesStatus) {
            row.style.display = '';
            noDataFound = false;
        } else {
            row.style.display = 'none';
        }
    });
}
function filterInventory() {
    const stockFilter = document.getElementById('stock-filter').value.toLowerCase();
    const searchQuery = document.getElementById('search').value.toLowerCase();
  
    const rows = document.querySelectorAll('#product-list tr');
  
    rows.forEach(row => {
      const stockStatus = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
      const name = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
      const idText = row.querySelector('td:nth-child(1)').textContent.trim(); // Get product ID text
      
      // Convert ID to a number, if it's a valid number
      const id = isNaN(idText) ? '' : Number(idText);
  
      // Check if the row matches the stock status, search query, and product ID
      const matchesStock = (stockFilter === 'all') || (stockStatus.includes(stockFilter));
      const matchesSearch = name.includes(searchQuery) || id.toString().includes(searchQuery); // Include search by ID as number
  
      // Show or hide the row based on the filters
      if (matchesStock && matchesSearch) {
        row.style.display = ''; // Show
      } else {
        row.style.display = 'none'; // Hide
      }
    });
}
