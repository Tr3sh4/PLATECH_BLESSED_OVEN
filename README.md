# 🥐 Blessed Oven – Pastry Shop Management System

**Blessed Oven** is a web-based management system for a pastry and bakery shop. Customers can view products and place orders online, the cashier can process walk-in sales and print receipts, and the admin can manage orders, inventory, and sales from one dashboard.

This project was made at the **Technological Institute of the Philippines – Quezon City**.

---

## ✨ Features

### 🛍️ Customer Website
- **Home, About, and Contact** pages
- **Products** page showing breads, cakes, and pastries with prices
- **Online Ordering** with delivery date and time
- **GCash payment** with reference number and **downpayment** option
- **Automatic transaction number** for every order
- **Reviews** page for customer feedback

### 💵 Cashier
- **Point-of-Sale (POS)** screen for walk-in customers
- Adds items, computes the total and change
- **Prints receipts** with a transaction number

### 🛠️ Admin
- **Secure Admin Login** with password hashing and login attempt limit
- **Dashboard** showing total sales, total orders, cancelled orders, and total products
- **Order Management** – view, edit, approve, reject, cancel, and mark orders as done
- **Inventory Management** – add, update, and delete products and stocks
- **Automatic stock deduction** when an order is placed
- **Sales Report** of completed and cancelled orders

---

## 🛠️ Tech Stack

| Category | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Local Server | XAMPP (Apache + MySQL) |

---

## 📂 Project Structure

```
PLATECH_BLESSED_OVEN/
├── LANDINGPAGE/   # Customer website: home, products, order, reviews, about, contact
├── CASHIER/       # Point-of-sale screen and receipt printing
├── ADMIN/         # Admin login, dashboard, orders, inventory, sales report
└── database/      # blessed_oven.sql (database tables)
```

---

## 🚀 How to Run (XAMPP)

1. **Install** [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.

2. **Download the project**
   Click the green **Code** button on this page, then **Download ZIP**. Unzip it and put the folder inside `C:\xampp\htdocs\`, renamed to **`blessed-oven`**.

3. **Set up the database**
   - Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
   - Create a database named **`blessed_oven`**.
   - Import **`database/blessed_oven.sql`**.

4. **Open the system**
   - Customer website: `http://localhost/blessed-oven/LANDINGPAGE/LandingPage.php`
   - Cashier: `http://localhost/blessed-oven/CASHIER/Cashier.html`
   - Admin: `http://localhost/blessed-oven/ADMIN/AdminLogin.php`

5. **Admin login**
   - Username: `admin`
   - Password: `admin123`
