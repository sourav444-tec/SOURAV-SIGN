# Sourav's Stamp

Website and admin panel for **Sourav Sign Stamp Store**: custom stamps, company seals, name plates, sign boards and accessories. Customers browse a catalog, fill a cart and place an order. The owner manages everything in an admin panel. Payment is arranged on WhatsApp; there is no online payment.

> **Testing status:** reviewed by static inspection only. **No runtime or PHP lint test has been run.** Follow "Testing before launch" before going live.

## Implemented features
**Customer site:** homepage; catalog (category filter, sort, search); product details with gallery and related products; session cart (prices always read from the database); checkout saving the customer, order and items in one transaction; order success page with a "Send Order on WhatsApp" button (the customer sends the message; nothing is sent automatically); About, Contact (enquiries saved to `contact_messages`) and Store Location pages. Store details, footer, WhatsApp links and map come from Admin > Website Settings, with placeholder fallbacks if the database is unavailable.

**Admin panel** (`/admin/`): login, logout, change password; dashboard (real counts, recent orders, 7-day sales chart); products and categories (add, edit, delete, image upload, extra images, main image; a category with products cannot be deleted); orders (list, search, status filter, details, status update, "message customer on WhatsApp" link); customers (list, search, filters, details, orders, enquiries matched by phone); gallery (upload, edit, reorder, hide, delete); website settings.

## Technologies
Core PHP 8.1+ (no framework), MySQL/MariaDB via PDO, HTML5, CSS3, vanilla JavaScript, Apache (XAMPP locally). Google Fonts load from Google.

## Folder structure
```
souravs-stamp/
├── index.php
├── pages/     about, cart, catalog, checkout, contact, order-success, product-details, store-location
├── admin/     login, dashboard, products, product-form, categories, orders, order-details,
│              customers, customer-details, gallery, settings, change-password
├── actions/   add-to-cart, update-cart, remove-from-cart, place-order
│   └── admin/ logout, order-process
├── config/    config.php (bootstrap), database.php (PDO)
├── includes/  header, navbar, footer, functions, auth, cart-functions, cart-data, catalog-data,
│              settings, store-info, ui-helpers, sample-data (shim that loads catalog-data.php)
│   └── admin/ header, sidebar, footer, admin-helpers, catalog-admin, order-admin
├── assets/    css (style, components, responsive, admin, admin-crud, admin-gallery),
│              js (main, cart, admin, admin-crud), images, fonts, icons
├── uploads/   products/, gallery/, .htaccess
├── database/  souravs_stamp.sql
├── logs/      runtime logs (create it yourself; contents are not committed)
└── .htaccess  .gitignore  README.md
```
Local `.txt` reference notes (for example `database/added-alter-table.txt`, `config/config.local.txt`, `admin/setup(deleteIT).txt`, `includes/*sample*.txt`) are personal notes. They are not part of the application: no PHP file loads them, Git ignores `*.txt`, and `.htaccess` blocks `.txt` downloads. Do not upload them to a server.

## Local setup (XAMPP)
1. Install XAMPP (PHP 8.1+). Start **Apache** and **MySQL**.
2. Put the project in `C:\xampp\htdocs\souravs-stamp`.
3. Make sure `.htaccess` is honoured (`AllowOverride All` for `htdocs`; `mod_rewrite` and `mod_headers` on). Restart Apache.
4. Create `logs/`, `uploads/products/` and `uploads/gallery/` if missing, each with an empty `.gitkeep` so Git keeps the folders. Without `logs/`, error logging is silently off.
5. Import the database, create the first admin (both below).
6. Open http://localhost/souravs-stamp/ (admin: `/admin/login.php`).

## Database
1. In http://localhost/phpmyadmin choose **Import** and import `database/souravs_stamp.sql`. It creates the `souravs_stamp` database and 10 tables: `admins`, `categories`, `products`, `product_images`, `customers`, `orders`, `order_items`, `gallery`, `settings`, `contact_messages`.
2. **The script drops and recreates the tables. Never run it on a database that holds real data.**
3. **Existing database only** (created before `gallery.description` existed): run once ``ALTER TABLE `gallery` ADD COLUMN `description` VARCHAR(255) NOT NULL DEFAULT '' AFTER `title`;`` A fresh import already contains the column.
4. Defaults match a fresh XAMPP (`127.0.0.1`, `root`, empty password, `souravs_stamp`). To change them, create `config/database.local.php` (gitignored):
   ```php
   <?php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'your_database');
   define('DB_USER', 'your_user');
   define('DB_PASS', 'your_strong_password');
   ```

## Other configuration (`config/config.local.php`, gitignored, optional)
```php
<?php
define('APP_ENV', 'production');      // default: 'development' on localhost, 'production' elsewhere
define('BASE_URL', '');               // '' at the domain root; default is '/souravs-stamp'
// define('TRUST_PROXY_HTTPS', true); // only behind a proxy/CDN that terminates HTTPS
```
`ADMIN_UI_PREVIEW` set to `true` is an optional login bypass for UI work. It works only on localhost outside production. Never set it on a server.

## Creating the first admin
The `admins` table starts empty and there is no default account. No PHP page creates admins. The login (`includes/auth.php`) reads `admins.username` and `admins.password_hash` and checks them with `password_verify()`, so create the account with a PHP-generated hash:
1. Generate a hash (use 8 to 72 characters with a letter and a number):
   ```
   C:\xampp\php\php.exe -r "echo password_hash('YourPassword1', PASSWORD_DEFAULT);"
   ```
2. In phpMyAdmin run (paste the hash exactly):
   ```sql
   INSERT INTO admins (username, password_hash) VALUES ('owner', 'PASTE_HASH_HERE');
   ```
3. Log in at `/admin/login.php`, then change the password under Change Password.

## Uploads
- Product, category and gallery images are stored in `uploads/products/` and `uploads/gallery/` (they must exist and be writable by PHP).
- Accepted: JPG, PNG, WebP, up to 2 MB and 4000 x 4000 px. Files are checked by real MIME type, re-encoded with GD (needs GD; WebP needs WebP support) and stored under random names.
- `uploads/.htaccess` allows only plain image files and turns PHP off there.
- PHP `upload_max_filesize` and `post_max_size` must allow the forms (about 12 MB is comfortable for a product with several images).

## Security notes
- PDO with real prepared statements. Errors go to `logs/php-error.log` and are hidden in production.
- CSRF token on all POST forms and actions. Admin pages and actions need a logged-in admin.
- `password_hash()` / `password_verify()`. The session ID is regenerated on login, logout and password change. Session cookies are HttpOnly, SameSite=Lax, and Secure on HTTPS.
- Output is escaped with `e()`. Prices are always read from the database, never from the browser.
- `.htaccess` blocks dotfiles, `config/`, `database/`, `includes/`, `logs/`, `.txt` files and backup, SQL and log file types.
- Frontend code can never be fully hidden. Minifying only makes it harder to read. Keep secrets and logic on the server.

## Production deployment checklist
- [ ] Hosting: PHP 8.1+ with `pdo_mysql`, `mbstring`, `fileinfo`, `gd` (JPEG, PNG, WebP), `json`, `session` (`exif` optional); MySQL 8.0.16+ or MariaDB 10.4+; Apache 2.4 with `mod_rewrite`, `mod_headers`, `AllowOverride All`. Nginx needs equivalent rules.
- [ ] Create the database and a dedicated user (not `root`). Import the SQL (remove `CREATE DATABASE` / `USE` lines if your host forbids them).
- [ ] Create `config/database.local.php` and `config/config.local.php` on the server (`APP_ENV` `production`, correct `BASE_URL`).
- [ ] Upload the project files only. Do not upload `.git`, local notes (`*.txt`), local config files or log contents. Create `logs/`, `uploads/products/`, `uploads/gallery/` writable by PHP (755, never 777).
- [ ] Enable HTTPS, then uncomment the HTTPS redirect (and later the HSTS header) in `.htaccess`.
- [ ] Create the first admin (above).
- [ ] Enter real details in Admin > Website Settings; add real categories, products and gallery photos.
- [ ] Replace the sample text in `pages/about.php` and set `$aboutIsPlaceholder = false`.
- [ ] Check that these return 403 or 404: `/config/database.php`, `/includes/functions.php`, `/logs/php-error.log`, `/database/souravs_stamp.sql`, `/.env`, any `.txt` file, and a PHP file placed in `/uploads/products/`.
- [ ] Place and cancel a test order, check the admin pages, back up the database and `uploads/`, and watch `logs/php-error.log` for a week.

## Testing before launch (not yet run)
`php -l` on every PHP file; then: login, logout, password change; category and product CRUD with uploads (a `.php` renamed `.jpg` must be rejected); cart, checkout, order success, a second order with the same phone; admin order status updates and WhatsApp links; contact form (invalid, then valid, then the enquiry on the customer's admin page); gallery and settings; invalid IDs (`?id=abc`, `?id=999`); layouts at 1280, 768 and 375 px; and a stopped MySQL (generic error page, no paths).

## Git
```bash
git status        # check: no *.txt, config/*.local.php, logs or uploaded files are listed
git add -A
git commit -m "Describe your change"
```
Commit source code, `README.md`, `.htaccess`, `.gitignore`, `database/souravs_stamp.sql` and `.gitkeep` files. Never commit `config/*.local.php`, passwords, logs, uploaded images or database dumps with real data. A secret that was committed once stays in Git history, so change it.

## Known limitations and pending tasks
- No payment gateway and no stock quantity system: `products.in_stock` is a yes/no flag and cart quantities are capped at 99.
- Order statuses are the database `ENUM`: pending, processing, completed, cancelled.
- Login and password-change lockouts are stored in the session and can be reset by discarding cookies.
- "Add to Cart" buttons need JavaScript. No Content-Security-Policy header is set.
- Products list is capped at 500 rows; orders and customers are paged at 20.
- Pending: real text in `pages/about.php`; full runtime testing; creating the `.gitkeep` files and `logs/`.