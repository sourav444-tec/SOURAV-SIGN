# Sourav's Stamp

A PHP and MySQL-based website for **Sourav Sign Stamp Store**, featuring a product catalog, shopping cart, order placement and an admin panel.

The project is developed locally using XAMPP.

## Technologies

- PHP
- MySQL / MariaDB
- PDO
- HTML5
- CSS3
- Vanilla JavaScript
- Apache / XAMPP

## Features

### Customer Website

- Homepage
- Product catalog
- Product details
- Shopping cart
- Checkout and order placement
- Order success page
- About page
- Contact page
- Store location page
- WhatsApp order enquiry
- Product and gallery images
- Responsive layout

### Admin Panel

- Admin login and logout
- Dashboard
- Product management
- Category management
- Customer management
- Order management
- Order details and status updates
- Gallery management
- Website settings
- Change password

## Project Structure

```text
souravs-stamp/
│
├── index.php
├── .htaccess
├── .gitignore
├── README.md
│
├── actions/
│   ├── add-to-cart.php
│   ├── place-order.php
│   ├── remove-from-cart.php
│   ├── update-cart.php
│   │
│   └── admin/
│       ├── logout.php
│       └── order-process.php
│
├── admin/
│   ├── login.php
│   ├── dashboard.php
│   ├── products.php
│   ├── product-form.php
│   ├── categories.php
│   ├── customers.php
│   ├── customer-details.php
│   ├── orders.php
│   ├── order-details.php
│   ├── gallery.php
│   ├── settings.php
│   ├── change-password.php
│   └── setup(deleteIT).txt
│
├── assets/
│   ├── css/
│   │   ├── style.css
│   │   ├── components.css
│   │   ├── responsive.css
│   │   ├── admin.css
│   │   ├── admin-crud.css
│   │   └── admin-gallery.css
│   │
│   ├── js/
│   │   ├── main.js
│   │   ├── cart.js
│   │   ├── admin.js
│   │   └── admin-crud.js
│   │
│   ├── images/
│   ├── fonts/
│   └── icons/
│
├── config/
│   ├── config.php
│   └── database.php
│
├── database/
│   ├── souravs_stamp.sql
│   └── added-alter-table.txt
│
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── footer.php
│   ├── functions.php
│   ├── auth.php
│   ├── cart-data.php
│   ├── cart-functions.php
│   ├── catalog-data.php
│   ├── sample-cart.php
│   ├── sample-data.php
│   ├── settings.php
│   ├── store-info.php
│   ├── ui-helpers.php
│   │
│   └── admin/
│       ├── admin-helpers.php
│       ├── catalog-admin.php
│       ├── order-admin.php
│       ├── header.php
│       ├── sidebar.php
│       ├── footer.php
│       └── sample-admin-data.php
│
├── pages/
│   ├── about.php
│   ├── catalog.php
│   ├── product-details.php
│   ├── cart.php
│   ├── checkout.php
│   ├── order-success.php
│   ├── contact.php
│   └── store-location.php
│
└── uploads/
    ├── .htaccess
    ├── products/
    └── gallery/


Local Setup
Requirements
- XAMPP
- PHP
- MySQL or MariaDB
- Web browser
Installation
1. Install XAMPP.
2. Copy the project folder into:
   
   C:\xampp\htdocs\souravs-stamp
3. Start Apache and MySQL from the XAMPP Control Panel.
4. Open phpMyAdmin:
   
   http://localhost/phpmyadmin/
5. Create a database named:
   
   souravs_stamp
6. Import:
   
   database/souravs_stamp.sql
7. Apply the SQL in database/added-alter-table.txt if the gallery
   description column is not already present.
8. Configure the database connection using the project's local
   configuration files.
Run the Website
Customer website:

http://localhost/souravs-stamp/

Admin panel:

http://localhost/souravs-stamp/admin/login.php
Database
Database name:

souravs_stamp

The database schema is stored in:

database/souravs_stamp.sql

The project uses PDO for database connections and prepared statements.
Configuration
The main configuration files are:
- config/config.php
- config/database.php
Optional local overrides:
- config/config.local.php
- config/database.local.php
Local configuration files must not be committed to GitHub.
Security
- Admin authentication
- Password hashing
- Session security
- CSRF protection
- Prepared SQL statements
- Output escaping
- Restricted configuration and database files
- Upload validation
- PHP execution blocked in upload directories
Never commit database passwords, credentials, setup keys or private
configuration files.
Development
The project is maintained using Git and GitHub.

Local development is performed with XAMPP and VS Code.
Project Status
The customer website, admin panel, database integration, product
management, cart, order management, gallery and settings have been
developed.

Final integration review, testing and deployment preparation remain
in progress.