# 🛍️ NovaMart - Simple E-Selling (E-Commerce) Project in PHP

A complete, lightweight, and modern **E-Commerce Web Application** built with PHP and PDO SQLite / MySQL, styled with Tailwind CSS and FontAwesome.

---

## 🌟 Key Features

### 👤 Customer Accounts & Buying Experience
- **Customer Registration (`register.php`)**: Secure sign-up with email validation, password hashing, and instant auto-login.
- **Customer Login & Logout (`login.php`, `logout.php`)**: Session authentication with automatic redirect support (e.g., return to checkout).
- **Customer Profile (`profile.php`)**: Update name, phone number, saved default shipping address, and change account passwords.
- **Personal Order History (`my-orders.php`)**: View all past orders, delivery status badges, item breakdowns, and re-print receipts.
- **Smart Checkout (`checkout.php`)**: Auto-fills saved address & contact info for logged-in users, with optional on-the-fly registration for guests.

### 🛒 Storefront & Shopping Catalog
- **Modern Catalog (`index.php`)**: Category filtering (Electronics, Fashion, Home & Kitchen, Sports), live keyword search, and sorting.
- **Product Details (`product.php`)**: High-res images, stock indicators, dynamic quantity selector, and related products recommendations.
- **Shopping Cart (`cart.php`)**: Real-time quantity adjustments, item removal, financial breakdown, and discount coupon system (`SAVE10` for 10% off).
- **Checkout & Receipts (`checkout.php`, `order-success.php`)**: Cash on Delivery, Card, or Online UPI simulation with printable invoice receipt.
- **Live Order Tracking (`track-order.php`)**: 4-stage tracking timeline (*Ordered* &rarr; *Processing* &rarr; *Shipped* &rarr; *Delivered*).

### ⚙️ Admin Management Panel (`/admin`)
- **Admin Authentication**: Secure login portal (`admin` / `admin123`).
- **Dashboard Overview**: Financial analytics (Gross Revenue, Total Orders, Active Products, Total Registered Customers, Pending Deliveries).
- **Product Catalog Management (`admin/products.php`)**: Create, edit, restock, and delete products.
- **Customer Orders Management (`admin/orders.php`)**: Track customer purchases with registered user badges and update status (`Pending`, `Processing`, `Shipped`, `Delivered`, `Cancelled`).
- **Registered Customers Management (`admin/users.php`)**: View registered customer profiles, total orders placed, and lifetime spending.

---

## 🚀 Quick Start (Running Locally)

### Option 1: One-Click Run (Windows)
Double-click `run.bat` inside the project folder. It will start the local PHP server and open your browser automatically.

### Option 2: Command Line (PHP Built-in Server)
Open PowerShell or Command Prompt inside the project directory:
```bash
# Using XAMPP PHP
& "C:\xampp\php\php.exe" -S localhost:8000
```
Then visit **`http://localhost:8000`** in your web browser.

---

## 🔑 Demo Credentials

| Role | Username / Email | Password | Details |
| :--- | :--- | :--- | :--- |
| **Store Admin** | `admin` | `admin123` | Full dashboard & inventory management access |
| **Demo Customer** | `john@example.com` | `user123` | Customer account with pre-saved address |
| **Discount Coupon** | `SAVE10` | — | 10% discount on cart subtotal |

---

## 📂 Project Structure

```
simple-e-selling-php/
├── config/
│   └── db.php                  # Database connection, user helpers & auto-migration
├── includes/
│   ├── header.php              # Shared HTML head & Tailwind CDN configuration
│   ├── navbar.php              # Navigation header with user account dropdown & cart badge
│   └── footer.php              # Footer with trust badges and site links
├── admin/
│   ├── admin_header.php        # Admin sidebar layout and session guard
│   ├── index.php               # Admin dashboard & metrics overview
│   ├── products.php            # Product catalog management
│   ├── product-form.php        # Add / Edit product form
│   ├── orders.php              # Order fulfillment and status manager
│   ├── users.php               # Registered customer accounts & spending stats
│   ├── login.php               # Admin login screen
│   └── logout.php              # Admin logout handler
├── index.php                   # Storefront catalog, hero banner, search & filters
├── product.php                 # Individual product view & quantity selector
├── cart.php                    # Shopping cart & coupon discount system
├── checkout.php                # Smart checkout with user auto-fill
├── order-success.php           # Order confirmation & printable receipt
├── track-order.php             # Order shipment status tracker
├── register.php                # Customer sign-up & auto-login
├── login.php                   # Customer sign-in
├── logout.php                  # Customer logout
├── profile.php                 # Customer profile settings & saved address
├── my-orders.php               # Customer personal order history
├── schema.sql                  # MySQL schema dump (if using phpMyAdmin)
├── run.bat                     # Windows one-click local launcher
└── README.md                   # Documentation and usage guide
```
