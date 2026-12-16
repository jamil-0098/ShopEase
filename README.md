# ShopEase

## Install on XAMPP
1. Install XAMPP with PHP 8.0 or newer.
2. Copy the `shopease` folder into `htdocs` (Windows: `C:\xampp\htdocs\shopease`,
   macOS: `/Applications/XAMPP/htdocs/shopease`).
3. Start **Apache** and **MySQL** in the XAMPP Control Panel.
4. Open http://localhost/phpmyadmin, click **Import**, choose `shopease/database.sql`, click **Import**.
5. Open http://localhost/shopease/

You need an internet connection for Bootstrap, Font Awesome and Google Fonts.

Admin panel: http://localhost/shopease/admin/login.php
Sample admin: `admin@shopease.test` / `Admin@123`. Change this password from the
store's Profile page before anyone else can reach the site.

## Troubleshooting
- **No styling:** your folder name differs; edit `BASE_URL` in `config/config.php`.
- **Database connection failed:** MySQL is not running, the import was skipped,
  or your root password is not empty (edit `config/config.php`).
- **Image upload fails on macOS/Linux:** give the web server write access to `uploads/`.
- Re-importing `database.sql` **erases** your products, customers and orders.

## Test checklist
1. Search for "lamp", pick a category, change the sorting.
2. Register, add two products, change a quantity, remove one.
3. Check out, then find the order under Profile.
4. Log out, log in as admin, add a product with a photo, edit it, delete it.
5. Add, rename and delete an empty category.
6. Change your test order to Shipped, then check it as the customer.

## Project structure
    shopease/
    ├── admin/       login, index (dashboard), products, product-form,
    │                categories, orders, order, customers
    ├── assets/      css, js, images
    ├── config/      config.php, database.php
    ├── includes/    functions, header, footer, product-card, cart-functions,
    │                upload, admin-header, admin-footer
    ├── uploads/     product photos added by the admin
    ├── index, products, product-details, cart, checkout, order-confirmation,
    │   register, login, logout, profile  (.php)
    └── database.sql

## Before putting it online
This version is built for learning on localhost. For a public site, at least:
use HTTPS and mark the session cookie "secure", set a database password,
limit repeated login attempts, and change the admin password.
