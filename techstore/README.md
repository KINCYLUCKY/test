# TechStore — PHP + MySQL E-Commerce Catalogue

A clean, modern, responsive product catalogue / e-commerce website built with
**PHP 8, MySQL, HTML5, CSS3 and vanilla JavaScript** (no frameworks, no build tools).

Fictional Kenyan technology shop selling laptops, smartphones, tablets,
accessories, printers, networking gear, storage and monitors. All prices are in
Kenyan Shillings (**KSh**).

---

## 1. Features

**Storefront**
- Home page with hero, popular products, categories and "Why choose us"
- Product catalogue with **search**, **category filtering** and **pagination**
- Product details page with quantity selector and related products
- Shopping cart stored in the **PHP session** (no login required)
- Checkout with server-side validation → order + order items saved to MySQL
- Order confirmation page with a unique order number (`ORD-2026-0001`)
- About page and contact form (messages saved to the database)

**Admin dashboard** (`/admin`)
- Session login with `password_hash()` / `password_verify()`
- Statistics: total products, orders, pending, completed, customers, revenue
- Product CRUD with **validated image upload**
- Category management
- Order list, order details, status updates (Pending → Processing → Shipped → Completed / Cancelled)
- Customer message viewer

**Security**
- PDO prepared statements everywhere (no SQL injection)
- `htmlspecialchars()` output escaping (no XSS)
- CSRF tokens on every important form
- Hashed passwords, session regeneration on login, HttpOnly session cookies
- File upload validation (real MIME type + 2 MB limit + random file names)
- Friendly error page instead of raw PHP errors

---

## 2. Folder structure

```
techstore/
│
├── index.php               Home page
├── products.php            Catalogue (search + filters + pagination)
├── product.php             Product details  (product.php?id=5)
├── cart.php                Shopping cart
├── checkout.php            Checkout form
├── order-success.php       Order confirmation
├── about.php               About us
├── contact.php             Contact page + form
│
├── config/
│   └── database.php        DB credentials, BASE_URL, PDO connection
│
├── includes/
│   ├── header.php          <head> + navbar
│   ├── navbar.php          Navigation bar
│   ├── footer.php          Footer + JavaScript
│   ├── functions.php       Helpers, cart logic, CSRF, flash messages
│   └── product-card.php    Reusable product card
│
├── assets/
│   ├── css/style.css       Public site styles
│   ├── css/admin.css       Admin dashboard styles
│   ├── js/script.js        Vanilla JavaScript
│   └── images/products/    Product images (SVG placeholders)
│
├── admin/
│   ├── index.php           Redirects to dashboard/login
│   ├── login.php           Admin login
│   ├── logout.php          Destroys the session
│   ├── dashboard.php       Statistics
│   ├── products.php        Product list
│   ├── add-product.php     Create product (image upload)
│   ├── edit-product.php    Update product
│   ├── delete-product.php  Delete product (POST only)
│   ├── categories.php      Category management
│   ├── orders.php          Order list
│   ├── order-details.php   Order details + status update
│   ├── messages.php        Contact messages
│   └── includes/
│       ├── auth.php        require_admin() + upload validation
│       ├── admin-header.php
│       └── admin-footer.php
│
└── database/
    └── techstore.sql       Database + sample data (import this)
```

---

## 3. Requirements

- [XAMPP](https://www.apachefriends.org/) with **PHP 8.0+** and **MySQL/MariaDB**
  (the latest XAMPP ships PHP 8.2 — that works)
- A modern browser

---

## 4. Installation (step by step)

### Step 1 — Install XAMPP
Download and install XAMPP, then open the **XAMPP Control Panel**.

### Step 2 — Start Apache and MySQL
In the Control Panel press **Start** for:

- ✅ **Apache** (port 80)
- ✅ **MySQL** (port 3306)

### Step 3 — Copy the project
Copy the whole `techstore` folder into the XAMPP web root:

```
C:\xampp\htdocs\techstore
```

Your files must be directly inside that folder, i.e. this file exists:

```
C:\xampp\htdocs\techstore\index.php
```

### Step 4 — Import the database
1. Open <http://localhost/phpmyadmin>
2. Click **Import** (top menu)
3. Choose the file `database/techstore.sql`
4. Press **Go**

This creates the database **`techstore_db`** with all 6 tables,
8 categories, 16 products, 2 sample orders and 2 sample messages.

> Alternative (command line):
> ```
> C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\techstore\database\techstore.sql
> ```

### Step 5 — Check the configuration
Open `config/database.php` and confirm the values match your XAMPP setup:

```php
define('BASE_URL', '/techstore');   // folder name inside htdocs
define('DB_HOST', 'localhost');
define('DB_NAME', 'techstore_db');
define('DB_USER', 'root');
define('DB_PASS', '');              // empty by default in XAMPP
```

> If your project folder is named differently (e.g. `my-shop`),
> change `BASE_URL` to `'/my-shop'`.

### Step 6 — Open the website

| Page   | URL                                              |
|--------|--------------------------------------------------|
| Store  | <http://localhost/techstore/>                    |
| Admin  | <http://localhost/techstore/admin/>              |
| phpMyAdmin | <http://localhost/phpmyadmin>                |

---

## 5. Admin dashboard

**URL:** <http://localhost/techstore/admin/>

| Field    | Value       |
|----------|-------------|
| Username | `admin`     |
| Email    | `admin@techstore.co.ke` |
| Password | `Admin@123` |

> ### ⚠️ Change the password before deploying
> `Admin@123` is only for local development.
>
> 1. Generate a new hash (Command Prompt):
>    ```
>    C:\xampp\php\php.exe -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
>    ```
> 2. In phpMyAdmin → `techstore_db` → `admins` → **Edit** the row →
>    paste the hash into the `password` column, or run:
>    ```sql
>    UPDATE admins
>    SET password = '$2y$10$PASTE_THE_NEW_HASH_HERE'
>    WHERE username = 'admin';
>    ```

The password is stored as a bcrypt hash — plain text is never saved, and it is
checked with `password_verify()`.

---

## 6. How the main flows work

**Customer flow**

```
Home → Products → Search / Filter → Product details → Add to cart
     → Cart → Checkout → Order confirmation (ORD-2026-0003 …)
```

**Admin flow**

```
Admin login → Dashboard → Products / Categories / Orders / Messages → Logout
```

**Useful URLs**

| Action | URL |
|---|---|
| Search | `products.php?search=laptop` |
| Category filter | `products.php?category=3` |
| Both together | `products.php?category=3&search=router` |
| Pagination | `products.php?page=2` |
| Product details | `product.php?id=5` |

---

## 7. Database tables

| Table | Purpose |
|---|---|
| `admins` | Administrator accounts (hashed passwords) |
| `categories` | Product categories |
| `products` | Products (`image` stores the **file name** only) |
| `orders` | Orders + customer details + status |
| `order_items` | One row per ordered product |
| `contact_messages` | Messages from the contact form |

Foreign keys:
`products.category_id → categories.id` (**ON DELETE SET NULL**)
`order_items.order_id → orders.id` (**ON DELETE CASCADE**)
`order_items.product_id → products.id` (**ON DELETE SET NULL**)

Deleting a category or a product therefore never breaks existing orders or
the products page.

---

## 8. Adding a product image

1. Log in to the admin dashboard → **Products → Add Product**
2. Choose an image (**JPG, PNG, GIF or WEBP**, max **2 MB**)
3. The file is validated by MIME type, renamed to a random safe name and
   saved in `assets/images/products/`
4. Only the file name is stored in MySQL

If no image is chosen, the shared `assets/images/products/placeholder.svg`
is displayed.

---

## 9. Customising the design

- **Accent colour** — edit the first variables in `assets/css/style.css`:
  ```css
  :root {
      --accent: #2563eb;      /* main brand colour */
      --accent-dark: #1d4ed8;
      --bg: #f6f8fb;          /* page background */
  }
  ```
- **Products per row** — the media queries at the bottom of `style.css`
  control the grid (4 / 3 / 2 / 1).
- **Products per page** — `$per_page` in `products.php` (default 12).

---

## 10. Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection error" page | Start MySQL in XAMPP and import `database/techstore.sql` |
| Blank page / nothing happens | Check that `index.php` is inside `htdocs/techstore` |
| CSS or images missing | `BASE_URL` in `config/database.php` must match the folder name |
| Port 80 already in use | Another server (IIS, Skype) is using it — change Apache's port in `httpd.conf`, or stop the other service |
| Port 3306 already in use | Another MySQL service is running — stop it in `services.msc`, or change XAMPP's port in `my.ini` and update `DB_HOST` to `127.0.0.1:3307` |
| Images not uploading | Make sure `assets/images/products/` exists and is writable |
| Admin login fails | Use `admin` / `Admin@123`, and confirm the `admins` table was imported |
| Order list empty | Place a test order from the website first |

All errors are written to the PHP/Apache error log — visitors only ever see a
friendly error page.

---

## 11. Notes for learners

- Every page starts with `require __DIR__ . '/includes/header.php';`
  and ends with `require __DIR__ . '/includes/footer.php';`
  — that is why the navbar and footer exist only once.
- All database work uses **prepared statements** (`?` placeholders).
  Never put a variable directly into SQL.
- Always print user input through `e()` (= `htmlspecialchars()`).
- Any form that changes data includes `<?= csrf_field() ?>`.
- Core features (cart, checkout, search) work **without** JavaScript;
  JavaScript only improves the experience.

---

**TechStore** — fictional demo project for learning PHP + MySQL.
