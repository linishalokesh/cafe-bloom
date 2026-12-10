function addToCart(name, price) {
    let cart = JSON.parse(localStorage.getItem("bloomCart")) || [];

    cart.push({
        name: name,
        price: Number(price)
    });

    localStorage.setItem("bloomCart", JSON.stringify(cart));

    alert(name + " added to your bag! ♡");
}


// =====================================
// DISPLAY CART ITEMS
// =====================================

function displayCart() {
    const cart = JSON.parse(localStorage.getItem("bloomCart")) || [];
    const container = document.getElementById("cartItems");
    const totalElement = document.getElementById("cartTotal");

    if (!container || !totalElement) return;

    container.innerHTML = "";

    if (cart.length === 0) {
        container.innerHTML = "<p>Your bag is empty! Add something delicious ♡</p>";
        totalElement.innerText = "₹0";
        return;
    }

    let total = 0;

    cart.forEach(function (item, index) {
        total += Number(item.price);

        const itemElement = document.createElement("div");
        itemElement.className = "cart-item";

        const details = document.createElement("div");

        const heading = document.createElement("h3");
        heading.textContent = item.name;

        const price = document.createElement("p");
        price.textContent = "₹" + item.price;

        details.appendChild(heading);
        details.appendChild(price);

        const removeButton = document.createElement("button");
        removeButton.textContent = "Remove ✕";

        removeButton.onclick = function () {
            removeFromCart(index);
        };

        itemElement.appendChild(details);
        itemElement.appendChild(removeButton);

        container.appendChild(itemElement);
    });

    totalElement.innerText = "₹" + total;
}


// =====================================
// REMOVE FROM CART
// =====================================

function removeFromCart(index) {
    let cart = JSON.parse(localStorage.getItem("bloomCart")) || [];

    cart.splice(index, 1);

    localStorage.setItem("bloomCart", JSON.stringify(cart));

    displayCart();
}


// =====================================
// LOAD PRODUCTS FROM MYSQL
// =====================================

async function loadProducts() {
    const productGrid = document.querySelector(".product-grid");

    if (!productGrid) return;

    try {
        const response = await fetch("backend/get_products.php");

        if (!response.ok) {
            throw new Error("Unable to fetch products");
        }

        const products = await response.json();

        productGrid.innerHTML = "";

        products.forEach(function (product) {
            const card = document.createElement("article");

            const category = product.category_name.toLowerCase();

            card.className = "product-card";
            card.dataset.category = category;

            const image = document.createElement("img");
            image.src = product.image;
            image.alt = product.product_name;

            const eyebrow = document.createElement("p");
            eyebrow.className = "eyebrow";
            eyebrow.textContent = category.toUpperCase() + " COLLECTION";

            const heading = document.createElement("h3");
            heading.textContent = product.product_name;

            const description = document.createElement("p");
            description.textContent = product.description;

            const bottom = document.createElement("div");
            bottom.className = "product-bottom";

            const price = document.createElement("strong");
            price.textContent = "₹" + product.price;

            const button = document.createElement("button");
            button.textContent = "Add to Bag +";

            button.onclick = function () {
                addToCart(product.product_name, product.price);
            };

            bottom.appendChild(price);
            bottom.appendChild(button);

            card.appendChild(image);
            card.appendChild(eyebrow);
            card.appendChild(heading);
            card.appendChild(description);
            card.appendChild(bottom);

            productGrid.appendChild(card);
        });

        applyFilters();

    } catch (error) {
        console.error("Product loading error:", error);
        productGrid.innerHTML =
            "<p>Unable to load drinks. Please try again.</p>";
    }
}


// =====================================
// MENU FILTER AND SEARCH
// =====================================

let activeCategory = "all";

function applyFilters() {
    const searchInput = document.getElementById("menuSearch");
    const noResults = document.getElementById("noResults");

    const productCards = document.querySelectorAll(".product-card");

    const searchText = searchInput
        ? searchInput.value.toLowerCase().trim()
        : "";

    let visibleCount = 0;

    productCards.forEach(function (card) {
        const category = card.dataset.category;
        const productText = card.textContent.toLowerCase();

        const matchesCategory =
            activeCategory === "all" || category === activeCategory;

        const matchesSearch = productText.includes(searchText);

        card.hidden = !(matchesCategory && matchesSearch);

        if (!card.hidden) {
            visibleCount++;
        }
    });

    if (noResults) {
        noResults.style.display =
            visibleCount === 0 ? "block" : "none";
    }
}


// Supports the existing inline oninput in menu.html
function checkResults() {
    applyFilters();
}


// =====================================
// INITIALIZE WEBSITE
// =====================================

document.addEventListener("DOMContentLoaded", function () {

    displayCart();

    const filterButtons = document.querySelectorAll(".menu-filters button");

    filterButtons.forEach(function (button) {
        button.addEventListener("click", function () {

            activeCategory = button.dataset.filter;

            filterButtons.forEach(function (btn) {
                btn.classList.remove("active");
            });

            button.classList.add("active");

            applyFilters();
        });
    });

    loadProducts();
});


// =====================================
// CHECKOUT DEMO
// =====================================


async function placeOrder(event) {
    event.preventDefault();

    const cart = JSON.parse(localStorage.getItem("bloomCart")) || [];

    if (cart.length === 0) {
        alert("Your cart is empty!");
        return;
    }

    const orderData = {
        customer_name: document.getElementById("customerName").value,
        customer_email: document.getElementById("customerEmail").value,
        customer_phone: document.getElementById("customerPhone").value,
        delivery_address: document.getElementById("customerAddress").value,
        payment_method: document.getElementById("paymentMethod").value,
        cart: cart
    };

    try {
        const response = await fetch("backend/place_order.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(orderData)
        });

        const result = await response.json();

        if (result.success) {
            alert(
                "Order placed successfully!\n" +
                "Order ID: " + result.order_id +
                "\nTotal: ₹" + result.total_amount
            );

            localStorage.removeItem("bloomCart");

            window.location.href = "index.html";
        } else {
            alert(result.message);
        }

    } catch (error) {
        console.error("Order error:", error);
        alert("Something went wrong. Please try again.");
    }
}


// =====================================
// TABLE RESERVATION DEMO
// =====================================


async function bookTable(event) {
    event.preventDefault();

    const form = event.target;

    const reservation = {
        name: document.getElementById("reservationName").value.trim(),
        email: document.getElementById("reservationEmail").value.trim(),
        phone: document.getElementById("reservationPhone").value.trim(),
        date: document.getElementById("reservationDate").value,
        time: document.getElementById("reservationTime").value,
        guests: document.getElementById("guestCount").value,
        message: document.getElementById("reservationMessage").value.trim()
    };

    try {
        const response = await fetch("backend/place_reservation.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(reservation)
        });

        const data = await response.json();

        if (!data.success) {
            throw new Error(data.message || "Reservation failed.");
        }

        alert(
            "Your reservation is confirmed as a request! ♡\n" +
            "Booking ID: RS" +
            String(data.reservation_id).padStart(3, "0") +
            "\nOur team will review your booking."
        );

        form.reset();

    } catch (error) {
        alert(error.message);
        console.error(error);
    }
}

