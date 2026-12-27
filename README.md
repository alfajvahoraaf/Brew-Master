# BrewMaster Coffee

A full-stack coffee shop e-commerce and management web application built with PHP 8+, PDO, and MySQL/MariaDB.

## Features

- **Storefront & Catalog**: Browse coffee products by category or keyword search (`index.php`, `products.php`, `gallery.php`).
- **User Accounts & Profiles**: Registration, login, profile management, password updates, and order history (`register.php`, `login.php`, `profile.php`, `dashboard.php`).
- **Shopping Cart & Checkout**: Add to cart, stock-validated quantity updates, order summary with tax/shipping, and transactional checkout (`add_to_cart.php`, `cart.php`, `checkout.php`).
- **Table Bookings & Contact**: Table reservation form (`book_table.php`) and contact/feedback forms (`about_us.php`).
- **Admin Dashboard**: Manage products (create, edit, show/hide, delete, view), users (activate/deactivate, delete), orders/sales reports, table bookings, contact messages, and customer feedback (`admin/admin_dashboard.php`), with CSV and Excel exports (`admin/export*.php`).

## Tech Stack

- **Backend**: PHP 8.2+ (PDO with prepared statements, CSRF protection, password hashing)
- **Database**: MySQL / MariaDB
- **Frontend**: HTML5, CSS3, Vanilla JavaScript, Font Awesome

## Project Structure

```text
├── admin/                  # Admin authentication, dashboard, and CSV/Excel exports
├── images/                 # Product images
├── includes/               # Shared helpers, navigation, and footer partials
├── uploads/                # User uploads directory
├── coffee_database.php     # Base SQL schema and sample products
├── update_database.sql     # Schema extensions (profile fields, visibility, contact, feedback)
├── config.php              # Database connection and helper bootstrap
├── config.example.php      # Example local database configuration
└── *.php                   # Storefront, auth, cart, checkout, and profile pages
```

## Local Setup

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd Coffee
   ```

2. **Start MySQL / MariaDB** (e.g. via XAMPP Control Panel).

3. **Import the database schema**
   ```bash
   mysql -u root < coffee_database.php
   mysql -u root < update_database.sql
   ```
   *(Or import `coffee_database.php` followed by `update_database.sql` in phpMyAdmin.)*

4. **Configure database credentials** (optional if using XAMPP defaults `root` / empty password)
   - Copy `config.example.php` to `config.local.php` and update `host`, `dbname`, `username`, and `password`, or set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables.

5. **Run the app**
   ```bash
   php -S localhost:8000
   ```
   - **Storefront**: `http://localhost:8000`
   - **Admin Panel**: `http://localhost:8000/admin/login.php`

## Default Admin Credentials

- **Username**: `admin` (or `admin@coffee.com`)
- **Password**: `admin123`

> Change the default admin password immediately before deploying to a public environment.
