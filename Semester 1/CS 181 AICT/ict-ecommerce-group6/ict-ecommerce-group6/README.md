# PARFUMANTO

**Group 6 semester project · Application of ICT (CS-181 / CS-181L), Fall 2026**  
**BS Embedded Systems Security · National Cyber Security Academy · Air University, Islamabad**

PARFUMANTO is a perfume boutique and e-commerce website built by seven students. It helps fragrance enthusiasts, first-time buyers and gift shoppers explore perfumes by brand, scent family and notes. Customers can build a bag, place a test order and follow its progress. Administrators manage the catalog, inventory, orders, articles and customer inquiries.

The store uses a burgundy-and-ivory palette, warm bottle photography and editorial typography. The team built it with HTML, CSS, vanilla JavaScript, PHP and MySQL, and runs it on a local XAMPP server.

![PARFUMANTO Home with its burgundy hero and perfume photograph](assets/screenshots/home.jpg)

[Features](#storefront-and-admin-features) · [Team](#team-and-responsibilities) · [Setup](#run-on-windows-with-xampp) · [Architecture](#how-the-system-connects) · [Screenshots](#screenshots)

## Storefront and admin features

| Area | What it does |
|---|---|
| **Home** | Introduces the boutique, shows an image slider and reads four featured perfumes from the database on a fresh install. |
| **About Us** | Presents the store story, mission, vision, and seven team members. |
| **Shop and product details** | Starts with 12 sample perfumes. Customers can filter by category, brand, scent family or maximum price, search and sort the catalog, compare bottle sizes and prices, view fragrance notes and read reviews. |
| **Journal** | Displays six sample articles from the database with covers, dates, previews and individual article pages. |
| **Contact Us** | Shows the campus location, hours and map. JavaScript gives form feedback and PHP validates the submission before saving it for the admin. |
| **Bag and checkout** | Supports a bag drawer, a full Bag page, quick product selection, quantity changes and totals. Guests can browse and build a bag. Signed-in customers can check out with Cash on Delivery, a sample bank receipt or the simulated card option. |
| **Accounts and orders** | Customers can register, sign in, edit their profile, save favorites and view their own order history and tracking. Orders in **Order placed** or **Processing** can be cancelled, which restores stock. Signing out clears the session bag. |
| **Admin** | Role-protected dashboard with inventory alerts, catalog search and filters, product and category management, quick stock updates, fulfilment and receipt review, Journal publishing, messages, subscribers and a read-only user list. |

**Quick admin example.** Open [Admin Products](http://localhost/ict-ecommerce-group6/admin/products.php), find a product, select **Edit**, change **Perfume Name** or **Price (USD)** and click **Save Changes**. Refresh Shop to see the result. Previous order items retain their recorded unit price.

## Team and responsibilities

Seven members contributed across the roles below.

### Project Lead and DevOps — Ms. Ammara Sultan

- Coordinated the team’s work and brought the storefront, admin panel and database together into one project.
- Managed local deployment and integration, including the XAMPP folder, database connection, SQL import and setup instructions.

### Content and QA Lead — Ms. Pirah Qureshi

- Prepared the Journal content and reviewed storefront copy and images for consistency.
- Checked storefront, customer and admin workflows, including invalid form input, order tracking and responsive layouts. Organized screenshots and observed test results for the team.

### UI/UX Designer — Ms. Ammara Basharat

- Established the burgundy-and-ivory palette, typography and perfume photography style used across the site.
- Designed the Home layout, product cards, shared navigation and footer, and adapted layouts for desktop, tablet and phone screens.

### Front-end Developer — Sanaullah Kakar

- Built the About and Contact pages, including the Group 6 roster, campus details, inquiry form and map.
- Set up the form fields, labels and feedback so visitors can enter their details and understand when a submission needs correcting.

### JavaScript Developer — Ms. Zainab Abbas

- Built the browser interactions for live product search, the mobile menu, the Home slider and product details such as bottle-size selection.
- Connected the shopping bag drawer to the full Bag page. Quantity changes, item removal and totals update as shoppers interact with the site.
- Added form feedback and password visibility controls.

### Back-end Developer — Shahzar Ali

- Built registration, sign-in, sign-out, account pages and one-time-code password recovery.
- Connected search, cart, wishlist and newsletter requests to PHP sessions or the database.
- Implemented checkout, customer-specific order history, tracking and cancellation. The server verifies stock and saves the order, line items, payment and tracking records together.

### Database Administrator — Athar Imran

- Designed the tables and relationships for products, users, orders, payments, Journal posts and messages, and prepared the sample data and SQL installer.
- Set up the admin workflows for product and category changes, inventory, orders and receipt review.
- Checked that catalog edits reach the storefront and that checkout and cancellation keep order records and stock consistent.

## Run on Windows with XAMPP

You need XAMPP with **Apache, PHP 8.x, MySQL/MariaDB and phpMyAdmin**. The project uses PHP’s `pdo_mysql`, `mbstring` and `fileinfo` extensions. Edit the source in VS Code and run it through Apache.

1. **Extract the project.** Put the **`ict-ecommerce-group6`** folder inside `C:\xampp\htdocs\`. Confirm that `C:\xampp\htdocs\ict-ecommerce-group6\index.php` is directly inside the project folder.
2. **Start the services.** In XAMPP Control Panel, start **Apache** and **MySQL**.
3. **Import the SQL.** Open [phpMyAdmin](http://localhost/phpmyadmin/). Select **Import → Choose File** and choose the project’s root **[`database.sql`](database.sql)**. The installer explicitly targets `group6_store`, creates missing tables and adds sample rows when the store tables are empty. A fresh import gives you **13 tables, 12 products, 4 featured perfumes, 3 categories, 6 posts and 3 sample users**.
4. **Check the connection settings.** Open [`includes/db_connect.php`](includes/db_connect.php). The local defaults are shown below. Adjust the host, port or credentials if your XAMPP installation uses different settings.
5. **Open the store.** Go to [http://localhost/ict-ecommerce-group6/](http://localhost/ict-ecommerce-group6/). Open Shop to confirm products and images load. XAMPP is the course deployment.

| Setting | Default |
|---|---|
| Database | `group6_store` |
| Host and port | `localhost`, `3306` |
| Local database user | `root` |
| Local database password | Empty on the default XAMPP setup |

### Local sign-in

| Role | Email | Sample password |
|---|---|---|
| Administrator | `admin@parfumanto.com` | `Admin@123` |
| Customer | `claire@parfumanto.com` | `Customer@123` |
| Customer | `julian@parfumanto.com` | `Customer@123` |

After signing in as the admin, open [Admin Dashboard](http://localhost/ict-ecommerce-group6/admin/dashboard.php). Use separate browser profiles if you want an admin session and a customer session open at the same time.

### Update and troubleshoot

- **Updating an existing copy?** Back up your project folder, replace it and import the latest [`database.sql`](database.sql) into `group6_store`. The normal installer preserves existing accounts and orders.
- **Database or missing-table message?** Start MySQL and check `group6_store` in phpMyAdmin. If only the recovery table is missing and automatic setup fails, import [`setup/add-password-recovery.sql`](setup/add-password-recovery.sql) with `group6_store` selected.
- **Page unstyled or unreachable?** Check the folder name, Apache port and `css/`, `js/` and `assets/images/` paths. Open the site through Apache and refresh.
- **Need a fresh reset?** Export any data you need first. [`setup/reset_group6_store.sql`](setup/reset_group6_store.sql) deletes the Group 6 database. Import the main SQL file afterward.

## How the system connects

```mermaid
flowchart LR
    Browser["Browser: HTML, CSS, JavaScript"] <-->|"Pages, forms and JSON"| Web["Apache and PHP on XAMPP"]
    Web <-->|"PDO queries and transactions"| DB[("MySQL: group6_store")]
    Web <--> Session["PHP session: sign-in and shopping bag"]
```

- **Browse.** When Shop opens, PHP reads products and categories through PDO and renders HTML. The live search overlay calls [`api.php`](api.php) with `fetch()` and displays the JSON results. Newsletter signup and wishlist controls also call this local API.
- **Build a bag.** JavaScript sends add, update and remove requests to PHP. The bag is stored in the session, so the full Bag page and drawer use the same selection.
- **Place an order.** PHP verifies the session, validates the form and recalculates prices and stock on the server. A database transaction saves the order, items, payment and initial tracking event and reduces stock.
- **Manage it.** Admin pages check the signed-in role before changing catalog or order data. Product edits appear on the next Shop load. Cancelling an eligible order updates its status and restores stock in a transaction.

### Database and storage

| Data | Tables or storage |
|---|---|
| Accounts and recovery | `users`, `password_recovery` |
| Catalog and customer preferences | `categories`, `products`, `wishlist`, `reviews` |
| Orders and fulfilment | `orders`, `order_items`, `payments`, `order_tracking` |
| Editorial and contact | `posts`, `messages`, `newsletter` |
| Current bag | PHP session |
| Photos and uploads | Local files, referenced by paths in MySQL |

The [ER diagram](er_diagram.md) explains how the 13 tables relate. Passwords are hashed, recovery codes are single-use and stored as hashes, and PDO prepared statements bind user input in database operations. Use dummy data for the simulated card option.

## Screenshots

These screenshots were taken from the running website with the supplied sample data.

| Shop | Journal |
|---|---|
| ![Shop catalog with filters and perfume cards](assets/screenshots/shop.jpg) | ![Journal page with fragrance article cards](assets/screenshots/journal.jpg) |

| About Us | Contact Us |
|---|---|
| ![About page with Group 6 members and campus credits](assets/screenshots/about.jpg) | ![Contact form and boutique details](assets/screenshots/contact.jpg) |

| Shopping bag | Admin catalog |
|---|---|
| ![Shopping bag with a selected fragrance, quantity controls and totals](assets/screenshots/shopping-bag.jpg) | ![Admin catalog with search, inventory filters and stock controls](assets/screenshots/admin-products.jpg) |

## Project layout

```text
ict-ecommerce-group6/
├── .htaccess
├── README.md
├── PROJECT_GUIDE.md
├── database.sql
├── er_diagram.md
├── index.php                      Home
├── about.php                      Store and team
├── contact.php                    Inquiry form and map
├── shop.php                       Catalog, search and filters
├── product.php                    Product details and reviews
├── journal.php                    Journal listing
├── post.php                       Article detail
├── cart.php                       Full shopping bag
├── checkout.php
├── order_confirmation.php
├── orders.php                     Customer order history
├── order_tracking.php
├── account.php
├── wishlist.php
├── login.php
├── register.php
├── logout.php
├── forgot-password.php
├── recovery-code.php
├── privacy.php
├── terms.php
├── 404.php
├── api.php                        JSON actions for browser requests
├── admin/
│   ├── auth_check.php
│   ├── dashboard.php
│   ├── products.php
│   ├── orders.php
│   ├── posts.php
│   ├── messages.php
│   └── users.php
├── includes/
│   ├── db_connect.php
│   ├── functions.php
│   ├── header.php
│   ├── footer.php
│   └── password_recovery.php
├── css/
│   └── style.css
├── js/
│   ├── main.js
│   ├── cart.js
│   └── validation.js
├── assets/
│   ├── images/                     Product, hero and Journal imagery
│   └── screenshots/                Screenshots in this README
├── products/                       Original catalog photos
├── setup/
│   ├── add-password-recovery.sql
│   └── reset_group6_store.sql
└── report.md
```

