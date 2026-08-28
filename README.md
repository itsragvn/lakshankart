# Lakshan Kart — Production-Ready PHP E-Commerce System

Lakshan Kart is a responsive, full-featured, database-driven e-commerce platform built with **Core PHP 8+**, **MySQL (PDO)**, **Bootstrap 5**, **Vanilla CSS**, and **JavaScript / AJAX**. It is styled with luxury Indian retail aesthetics inspired by modern brands like ARRS Silks, featuring full dynamic CMS capabilities, order fulfillment workflows, inventory tracking, sales reporting with Chart.js, and product variant architectures (clothing, cold-pressed oils, gourmet cakes).

---

## 1. Key Technologies & Architecture

- **Backend**: Core PHP 8+ (Strict types, PDO prepared queries, MVC-like structure, Password Hashing, Session Security, CSRF protection).
- **Database**: MySQL 5.7+ / MariaDB (InnoDB, Foreign Key constraints, UTF8mb4 unicode charset, relational tables).
- **Frontend**: HTML5, Vanilla CSS3 (Custom Luxury Indian palette: Maroon `#851226`, Gold `#c59b27`, Navy `#0d1b2a`), Bootstrap 5.3, Bootstrap Icons.
- **Interactivity & AJAX**: Live search autocomplete with thumbnails, dynamic product filter engine without full page reloads, sliding cart drawer, modal quick view, wishlist toggler, and dynamic variant price synchronizer.
- **Reporting & Visuals**: Chart.js 4+ integration for 7-day revenue lines, order status doughnut charts, and period comparison bar graphs with one-click **CSV/Excel Export**.

---

## 2. Installation & Local Setup (XAMPP / WAMP / LAMP)

### Step 1: Copy Workspace to Server Root
Ensure the project folder is placed inside your web server root directory:
```text
C:\xampp\htdocs\lakshan-kart-design-2\
```

### Step 2: Start Services in XAMPP Control Panel
1. Open **XAMPP Control Panel**.
2. Click **Start** for **Apache**.
3. Click **Start** for **MySQL**.

### Step 3: Create Database & Import Schema
1. Open your browser and visit: `http://localhost/phpmyadmin/`
2. Create a new database named: `lakshan_kart` with Collation `utf8mb4_unicode_ci`.
3. Click on the **Import** tab, choose the `database.sql` file located in the root of the project, and click **Import**.

*Alternatively, import via command prompt / terminal:*
```bash
mysql -u root -p lakshan_kart < C:\xampp\htdocs\lakshan-kart-design-2\database.sql
```

### Step 4: Verify Database Configuration
Open `config/database.php` and ensure your database credentials match:
```php
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'lakshan_kart');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### Step 5: Launch Storefront & Admin Portal
- **Customer Storefront**: `http://localhost/lakshan-kart-design-2/`
- **Administrator Dashboard**: `http://localhost/lakshan-kart-design-2/admin/`

---

## 3. Default Login Credentials

### Administrator Portal (`/admin/login.php`)
- **Email**: `admin@lakshankart.com`
- **Password**: `admin123`
*(You can change the admin email and password anytime from Admin Profile -> Change Password).*

### Sample Customer Account (`/login.php`)
- **Email**: `customer@lakshankart.com`
- **Password**: `customer123`
*(Customers can also register new accounts instantly from `/register.php`).*

---

## 4. Administrator Operations Guide

### A. How to Add & Edit Products
1. Navigate to **Products** (`/admin/products/`) and click **Add New Product**.
2. Fill in Title, SKU, Category, and select the **Product Type**:
   - `Clothing`: Add Size pills (S, M, L, XL, XXL) or Color variants.
   - `Oil`: Add Volume options (500ml, 1 Litre, 2 Litre).
   - `Cake`: Enables customer message on cake and delivery date/slot scheduler.
3. Upload the **Primary Image** and drop multiple files for the **Gallery Images**.
4. Set M.R.P (Regular Price) and Sale Price. The store automatically calculates and displays discount badges (e.g. `-33% OFF`).
5. Save the product. It will instantly reflect across the storefront catalog and homepage.

### B. How to Manage Warehouse Stock & Thresholds
1. Navigate to **Inventory & Stock** (`/admin/inventory/`).
2. Products below their threshold will show a yellow **LOW STOCK ALERT**, while 0-count items show a red **OUT OF STOCK** badge.
3. Click **Adjust Qty** to manually add supplier shipments or write off damaged items. Every adjustment is immutably logged in the **Stock Movement Audit Log**.

### C. How to Process Orders & Print Tax Invoices
1. Navigate to **Orders** (`/admin/orders/`).
2. Click the **View (Eye)** icon to open the order fulfillment stage.
3. Progress the order status:
   `Pending` &rarr; `Confirmed` &rarr; `Processing` &rarr; `Packed` &rarr; `Shipped` &rarr; `Out for Delivery` &rarr; `Delivered`.
4. Enter the Courier Partner (e.g. *Blue Dart*) and the Tracking AWB Number. The customer can track this in real-time on `/track-order.php`.
5. Click **Print Tax Invoice** (`/admin/orders/invoice.php`) to open the printable tax receipt complete with Lakshan Kart branding and GST breakdown.

### D. How to View Sales Reports & Export CSVs
1. Navigate to **Sales Report** (`/admin/reports/sales.php`).
2. Choose pre-set intervals: **Today**, **Yesterday**, **Last 7 Days**, **This Month**, **Last Month**, **This Year**, or **Custom Range**.
3. View the generated Chart.js revenue trend and Average Order Value (AOV).
4. Click **Export to CSV / Excel** to download the ledger.

### E. How to Edit Homepage CMS & Announcement Bar
1. Navigate to **Homepage CMS** (`/admin/homepage/`).
2. Add or change the lines in the **Announcement Marquee** box.
3. Edit the 5 value proposition features (Titles, Descriptions, Bootstrap Icons).
4. Reorder or enable/disable sections (Hero, Categories, New Arrivals, Promo Banner, Best Sellers, Testimonials).

### F. How to Configure Banners & Store Settings
1. **Banners** (`/admin/banners/`): Upload desktop & mobile images with custom CTA button text and destination URLs.
2. **Settings** (`/admin/settings/`): Configure phone, WhatsApp number for direct chat, free delivery threshold (default ₹999), COD toggle, tax rates, social media links, and return/privacy policies.

---

## 5. Security & Best Practices Implemented

- **SQL Injection Prevention**: All queries use PDO prepared statements with parameterized inputs.
- **Cross-Site Scripting (XSS)**: Form inputs sanitized with `sanitize()` and template variables escaped with `htmlspecialchars()`.
- **CSRF Token Protection**: Forms utilize cryptographically secure tokens validated on submission.
- **Secure File Uploads**: Upload validator inspects MIME types, file extensions, and file sizes before persisting images to `/uploads/`.
- **Session Security**: Session cookies enforce `httponly`, `samesite=Lax`, and regenerate upon login.
- **Password Security**: Passwords hashed using standard `password_hash(..., PASSWORD_BCRYPT)`.
- **Clean 404 & 500 Pages**: Custom friendly error templates preventing stack trace exposure.

---

## 6. Directory Structure

```text
lakshan-kart-design-2/
├── config/
│   ├── database.php            # PDO Database Connection
│   └── constants.php           # App Paths & Global Constants
├── includes/
│   ├── auth.php                # Authentication Guards
│   ├── csrf.php                # CSRF Generator & Validator
│   ├── functions.php           # Helpers (Pricing, Stock, Cart, Uploads)
│   ├── header.php              # Sticky Nav, Mega Menu & Announcement Bar
│   └── footer.php              # Footer, Cart Drawer & WhatsApp Widget
├── assets/
│   ├── css/
│   │   ├── style.css           # Luxury Frontend Design System
│   │   └── admin.css           # Admin Dashboard Styling
│   └── js/
│       ├── main.js             # Cart Drawer, Quick View & Toast
│       ├── shop.js             # AJAX Filter & Pagination Engine
│       └── admin.js            # Variant Matrix & Upload Previewers
├── uploads/                    # Dynamic Media Storage
│   ├── products/
│   ├── categories/
│   ├── banners/
│   └── settings/
├── ajax/
│   ├── cart.php                # Cart Add/Update/Remove
│   ├── wishlist.php            # Wishlist Toggle
│   ├── search.php              # Autocomplete
│   ├── filter.php              # Catalog Filter
│   ├── quickview.php           # Quick View Modal
│   └── coupon.php              # Coupon Validator
├── admin/                      # Complete Admin Suite
│   ├── index.php               # KPI Analytics Dashboard
│   ├── login.php / logout.php
│   ├── profile.php
│   ├── products/               # Product CRUD & Gallery
│   ├── categories/             # Category CRUD
│   ├── orders/                 # Fulfillment & Tax Invoice
│   ├── customers/              # Customer Directory
│   ├── coupons/                # Promo Codes
│   ├── inventory/              # Warehouse Stock
│   ├── reports/                # Sales & Stock Reports
│   ├── homepage/               # CMS Editor
│   ├── banners/                # Banner Sliders
│   ├── reviews/                # Review Moderation
│   └── settings/               # Store Configuration
├── index.php                   # Homepage
├── shop.php                    # Product Catalog
├── product.php                 # Details with Variants & Customizer
├── cart.php                    # Dedicated Cart
├── checkout.php                # Order Processing & COD
├── order-success.php           # Confirmation
├── track-order.php             # Live Tracking Timeline
├── login.php / register.php    # Customer Auth
├── account.php / orders.php    # Customer Dashboard
├── wishlist.php / contact.php  # Auxiliary Store Pages
├── page.php                    # Policies (Shipping, Returns, FAQ)
├── 404.php / 500.php           # Error Pages
├── .htaccess                   # Rewrite Rules
├── database.sql                # Full Database Schema & Seed Data
└── README.md                   # System Documentation
```
