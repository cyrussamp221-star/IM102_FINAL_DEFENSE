# 🍞 Bakeshop Inventory Management System

A PHP + MySQL inventory system for a bakeshop, built for XAMPP. Tracks bread/pastry
products by category, stock levels with low-stock alerts, and stock in/out transaction
history. Includes admin/staff role-based access, similar to the IM102 project structure.

## Setup Instructions (XAMPP)

1. **Copy the project folder**
   Copy the entire `bakeshop` folder into your XAMPP `htdocs` directory, e.g.:
   `C:\xampp\htdocs\bakeshop` (Windows) or `/Applications/XAMPP/htdocs/bakeshop` (Mac).

2. **Start Apache and MySQL**
   Open the XAMPP Control Panel and click **Start** next to both Apache and MySQL.

3. **Import the database**
   - Open `http://localhost/phpmyadmin` in your browser.
   - Click **New** (left sidebar) to create a database, or just go straight to **Import**.
   - Click the **Import** tab, choose the file `sql/bakeshop_db.sql` from this project,
     and click **Go**. This will create the `bakeshop_db` database with all tables and
     seed data (the bread list you gave me, split into 3 categories).

4. **Check the config**
   Open `includes/config.php` and confirm these match your XAMPP MySQL setup
   (defaults are usually correct for a fresh XAMPP install):
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'bakeshop_db');
   ```

5. **Open the app**
   Go to `http://localhost/bakeshop/` in your browser.

6. **Log in**
   Default admin account:
   - Username: `admin`
   - Password: `admin123`

   You can also register new staff accounts via the **Register** link on the login page.
   Admins can promote a staff account to admin from the **Users** page.

## Features

- **Role-based access** — Admin can manage products, categories, and users. Staff can
  view products/categories and record stock in/out.
- **Dashboard** — quick stats (total products, categories, total stock, low-stock count),
  low-stock item list, and recent activity feed.
- **Products** — add/edit/delete products, assign to categories, set reorder level,
  search and filter by category. Low-stock items are flagged in red automatically.
- **Categories** — the 3 categories from your bread list:
  1. Everyday Savory & Classic Breads (Pandesal, Monay, Putok, Pinagong)
  2. Sweet & Filled Breads (Ensaymada, Pan de Coco, Spanish Bread, Pan de Regla/Kalihim)
  3. Pastries & Snacks (Kababayan, Bicho-bicho/Shakoy, Pianono, Hopiang Baboy/Hupia)
- **Stock In/Out** — record stock received (baked/delivered) or removed (sold/spoiled),
  with a running transaction history and automatic stock quantity updates.
- **Users** (admin-only) — create staff/admin accounts, reset passwords, enable/disable
  accounts.

## File Structure

```
bakeshop/
├── includes/
│   ├── config.php      # DB connection
│   ├── auth.php        # requireLogin() / requireAdmin()
│   ├── navbar.php       # shared top navbar
│   └── footer.php
├── assets/css/style.css # blue navbar theme
├── sql/bakeshop_db.sql  # database schema + seed data
├── index.php            # redirects to login/dashboard
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── products.php
├── categories.php
├── stock.php
└── users.php             # admin only
```

## Notes

- Passwords are hashed with PHP's `password_hash()` (bcrypt) — never stored in plain text.
- All SQL queries use prepared statements to prevent SQL injection.
- Stock quantity updates automatically when you record a Stock In/Out transaction —
  don't edit stock quantity directly from the Products page, that's intentional so every
  change is logged.
