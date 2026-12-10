
// =====================================
// DASHBOARD - LOAD MYSQL DATA
// =====================================

async function loadDashboard() {
    const stats = document.querySelectorAll(".stat-card h2");
    const recentTable = document.querySelector(".recent-orders tbody");
    const popularList = document.querySelector(".popular-list");

    if (!stats.length) return;

    try {
        const response = await fetch("../backend/admin_dashboard.php");
        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || "Dashboard loading failed");
        }

        // UPDATE STATISTICS
        stats[0].textContent =
            "₹" + Number(data.stats.revenue).toLocaleString("en-IN");

        stats[1].textContent = data.stats.orders;
        stats[2].textContent = data.stats.reservations;
        stats[3].textContent = data.stats.products;

        // UPDATE RECENT ORDERS
        if (recentTable) {
            recentTable.innerHTML = "";

            if (data.recentOrders.length === 0) {
                recentTable.innerHTML =
                    '<tr><td colspan="5">No orders yet.</td></tr>';
            }

            data.recentOrders.forEach(order => {
                const row = document.createElement("tr");

                const values = [
                    "#" + order.order_id,
                    order.customer_name || "Guest",
                    order.drinks || "No items",
                    "₹" + Number(order.total_amount).toLocaleString("en-IN")
                ];

                values.forEach(value => {
                    const cell = document.createElement("td");
                    cell.textContent = value;
                    row.appendChild(cell);
                });

                const statusCell = document.createElement("td");
                const status = document.createElement("span");

                status.className = "status " +
                    String(order.order_status).toLowerCase();

                status.textContent = order.order_status;
                statusCell.appendChild(status);
                row.appendChild(statusCell);

                recentTable.appendChild(row);
            });
        }

        // UPDATE POPULAR DRINKS
        if (popularList) {
            popularList.innerHTML = "";

            if (data.popularDrinks.length === 0) {
                popularList.textContent = "No sales data yet.";
            }

            data.popularDrinks.forEach((drink, index) => {
                const item = document.createElement("div");
                item.className = "popular-item";

                const number = document.createElement("div");
                number.className = "drink-number";
                number.textContent = String(index + 1).padStart(2, "0");

                const info = document.createElement("div");
                info.className = "drink-info";

                const heading = document.createElement("h3");
                heading.textContent = drink.product_name;

                const description = document.createElement("p");
                description.textContent = "Customer favourite";

                info.appendChild(heading);
                info.appendChild(description);

                const sold = document.createElement("strong");
                sold.textContent = drink.total_sold + " sold";

                item.appendChild(number);
                item.appendChild(info);
                item.appendChild(sold);

                popularList.appendChild(item);
            });
        }

    } catch (error) {
        console.error("Dashboard error:", error);
    }
}


// =====================================
// SEARCH TABLE
// =====================================

function searchTable() {
    const input = document.getElementById("tableSearch");
    const table = document.getElementById("adminTable");

    if (!input || !table) return;

    const search = input.value.toLowerCase();
    const rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {
        rows[i].style.display =
            rows[i].innerText.toLowerCase().includes(search) ? "" : "none";
    }
}


// =====================================
// ADD PRODUCT - EXISTING DEMO
// =====================================

function addProduct() {
    const name = prompt("Enter the new product name:");
    if (!name || !name.trim()) return;

    const price = prompt("Enter the product price:");

    if (!price || isNaN(price) || Number(price) <= 0) {
        alert("Please enter a valid price.");
        return;
    }

    const table = document.querySelector("#adminTable tbody");

    if (table) {
        const row = table.insertRow();

        const nameCell = row.insertCell();
        const categoryCell = row.insertCell();
        const priceCell = row.insertCell();
        const availabilityCell = row.insertCell();
        const actionCell = row.insertCell();

        nameCell.textContent = name;
        categoryCell.textContent = "New Category";
        priceCell.textContent = "₹" + Number(price);
        availabilityCell.textContent = "Available";

        const button = document.createElement("button");
        button.className = "admin-btn";
        button.textContent = "Edit";
        button.onclick = function() {
            editItem(this);
        };

        actionCell.appendChild(button);

        alert("Product added successfully! ♡");
    }
}


// =====================================
// EDIT PRODUCT - EXISTING DEMO
// =====================================

function editItem(button) {
    const row = button.closest("tr");
    const oldName = row.cells[0].innerText;
    const newName = prompt("Edit product name:", oldName);

    if (newName && newName.trim()) {
        row.cells[0].innerText = newName;
        alert("Product updated successfully!");
    }
}


// =====================================
// ADD STOCK - EXISTING DEMO
// =====================================

function addStock() {
    const ingredient = prompt("Enter ingredient name:");
    if (!ingredient || !ingredient.trim()) return;

    const quantity = prompt("Enter quantity to add:");

    if (!quantity || isNaN(quantity) || Number(quantity) <= 0) {
        alert("Please enter a valid quantity.");
        return;
    }

    alert(quantity + " units of " + ingredient + " added to inventory! ♡");
}


// =====================================
// INITIALIZE ADMIN
// =====================================

document.addEventListener("DOMContentLoaded", function() {
    loadDashboard();
});
