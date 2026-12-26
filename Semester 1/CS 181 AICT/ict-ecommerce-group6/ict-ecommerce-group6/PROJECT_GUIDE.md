# PARFUMANTO (`ict-ecommerce-group6`) — Complete Website Guide

This guide explains **what every file does** and **which file controls each feature on the website**, written in plain, simple language so anyone (even without a coding background) can understand and present the project.

---

## 1. How the Website Works (Big Picture)

Think of the website like a luxury perfume boutique shop:

1. **The Database (`group6_store` in MySQL, created by `database.sql`)** is the **storage room**. It holds all perfume details, prices, ingredients/notes, customer accounts, orders, reviews, wishlist items, and journal articles.
2. **PHP Files (`.php`)** are the **staff**. When you open a page (like `shop.php`), PHP fetches the latest perfumes from MySQL, builds the webpage HTML, and sends it to your browser.
3. **CSS (`css/style.css`)** is the **interior designer**. It controls colors (burgundy, ivory, cream, gold), fonts, spacing, button styles, and mobile/desktop layouts.
4. **JavaScript (`js/*.js`)** adds **instant actions without reloading the page**—such as opening the shopping bag drawer, typing in the search bar, showing/hiding passwords, and checking form inputs.

---

## 2. Which Feature Comes From Which File?

| Website Feature | Which Files Make It Work | How It Works (Simple Explanation) |
| :--- | :--- | :--- |
| **Top Announcement Bar, Navbar (`HOME`, `SHOP`, `BRANDS`, `ABOUT`, `JOURNAL`, `CONTACT`), `SEARCH`, `WISHLIST`, `ACCOUNT`, `CART`** | `includes/header.php`<br>`css/style.css`<br>`js/main.js` | `header.php` is included at the top of every page so the navigation bar stays identical everywhere. `css/style.css` keeps it fixed at `111px` height so it never shakes when scrolling. `js/main.js` adds a soft shadow when you scroll down. |
| **Footer (contact information, social links and copyright)** | `includes/footer.php`<br>`css/style.css` | `footer.php` is included at the bottom of every page. It displays the brand logo, NCSA AU, E9, Islamabad address, social media links, copyright credit, and loads the 3 JavaScript files (`main.js`, `cart.js`, `validation.js`). |
| **Home Page (Hero Slider, Trust Strip, Best Sellers, Brand Story, Newsletter)** | `index.php`<br>`js/main.js`<br>`api.php` | `index.php` loads the 4 `featured = 1` perfumes from MySQL. `js/main.js` fades the 3 hero slides automatically and submits the newsletter email to `api.php`, which saves it into the `newsletter` table. |
| **Shop Page (Filters, Search, Sort, Perfume Houses)** | `shop.php`<br>`css/style.css` | `shop.php` reads your selected filters (Collection: Women/Men/Unisex, House/Brand, Fragrance Family, Max Price, Sort) from the URL, queries MySQL safely, and shows matching perfumes. |
| **Live Search Overlay** | `includes/header.php`<br>`js/main.js`<br>`api.php` | When you click **SEARCH** and type 2+ letters, `main.js` sends the text to `api.php?action=search`. `api.php` searches MySQL (`name`, `brand`, `notes`, `fragrance_type`) and sends back up to 6 matching perfumes to display instantly. |
| **Product Details (Images, Bottle Sizes, Key Ingredients, Notes, Reviews)** | `product.php`<br>`includes/functions.php`<br>`js/main.js` | `product.php` loads one perfume by `?id=...`. Clicking `30 ML`, `50 ML`, or `100 ML` updates the price (`js/main.js` + `calculate_size_price()` in `functions.php`). Key ingredients are extracted from `notes` into pills and shown alongside the **Olfactory Notes** and **Ingredients & Formulation** accordions. Signed-in users can also post star reviews. |
| **Slide-Out Shopping Bag Drawer** | `includes/header.php`<br>`js/cart.js`<br>`api.php` | Clicking **ADD TO CART** sends the product ID, bottle size, and quantity to `api.php` (`action=cart_add`), which saves it in PHP `$_SESSION['cart']` and updates the drawer and `CART (n)` badge without reloading the page. |
| **Full Shopping Bag Page (`-`/`+` Quantity, Remove & `+ Add Another Product`)** | `cart.php`<br>`includes/functions.php` | Displays every item in `$_SESSION['cart']`. Clicking `-` or `+` updates the quantity (checking MySQL stock), **REMOVE** deletes the item, and the **+ ADD ANOTHER PRODUCT** bar lets you pick any in-stock perfume and size to add right from the bag. |
| **Wishlist (Heart Icon & Wishlist Page)** | `wishlist.php`<br>`js/main.js`<br>`api.php`<br>`includes/header.php` | Clicking any heart icon sends `action=wishlist_toggle` to `api.php`. If signed in, it adds/removes the perfume in the MySQL `wishlist` table and updates the `WISHLIST (n)` count in the header. Clicking **WISHLIST** in the top bar opens `wishlist.php`. |
| **Create Account, Sign In, Password Eye & Phone Validation** | `register.php`<br>`login.php`<br>`logout.php`<br>`account.php`<br>`js/validation.js` | `register.php` hashes passwords securely with `password_hash()` before saving to MySQL `users`. `login.php` checks passwords with `password_verify()`. `js/validation.js` powers the eye icon to show/hide passwords and blocks letters in phone fields (allowing only digits `0–9` and an optional leading `+`). |
| **Checkout & Payment Methods** | `checkout.php`<br>`order_confirmation.php`<br>`includes/functions.php`<br>`js/validation.js` | Requires login. Recalculates prices from MySQL on the server, checks stock, saves the order (`orders`, `order_items`, `order_tracking`, `payments`), and reduces product stock. Supports Cash on Delivery, Bank Transfer (uploads & validates receipt image via `validate_uploaded_image()`), and Simulated Card (with numeric-only card number, `MM/YY` expiry, and 3–4 digit CVC checks; never stores card numbers or CVV). |
| **Order History, Tracking & Cancel Order** | `orders.php`<br>`order_tracking.php`<br>`includes/functions.php` | `orders.php` lists all orders for the logged-in customer. `order_tracking.php` shows the 5-step timeline (*Order placed → Processing → Shipped → Out for delivery → Delivered*). If an order is still *Order placed* or *Processing*, the customer can click **CANCEL** to cancel it and automatically restore product stock. |
| **About Us (Brand Story & Group 6 Members)** | `about.php` | Shows the story, Mission & Vision, and all 7 Group 6 member names. |
| **Journal (Editorial Blog)** | `journal.php`<br>`post.php` | `journal.php` lists all articles from the MySQL `posts` table; `post.php?id=...` shows the full article. |
| **Contact Us & Islamabad Map** | `contact.php` | Saves customer messages into the MySQL `messages` table, shows the **NCSA AU, E9, Islamabad, Pakistan** salon details, and embeds a Google Map for NCSA AU, E9, Islamabad. |
| **Admin Panel** | `admin/auth_check.php`<br>`admin/dashboard.php`<br>`admin/products.php`<br>`admin/orders.php`<br>`admin/posts.php`<br>`admin/messages.php`<br>`admin/users.php` | `auth_check.php` blocks anyone who is not an `admin`. Admins can view store stats, add/edit/delete perfumes and categories, update order tracking steps, approve/reject bank receipts, manage journal posts, read contact messages, and view users. |

---

## 3. Folder-by-Folder File Reference

### Root Folder (`ict-ecommerce-group6/`)
- **`index.php`** — Home page.
- **`shop.php`** — Full perfume catalog with filters, search, and sorting.
- **`product.php`** — Single perfume details, sizes, key ingredients, notes, formulation, and reviews.
- **`cart.php`** — Full shopping bag page with `-`/`+` quantity steppers and remove buttons.
- **`checkout.php`** — Shipping form and 3 payment options (Cash on Delivery, Bank Transfer receipt upload, Simulated Card).
- **`order_confirmation.php`** — Confirmation screen shown right after placing an order.
- **`orders.php`** — Customer's past orders list.
- **`order_tracking.php`** — 5-step delivery progress timeline for an order.
- **`wishlist.php`** — Customer's saved favourite perfumes.
- **`register.php`** — Create a new customer account.
- **`login.php`** — Sign in for customers and admins.
- **`logout.php`** — Signs the user out and redirects to `index.php`.
- **`account.php`** — Customer profile page (update name, phone, address, or password).
- **`about.php`** — Maison story, mission/vision, and Group 6 member names.
- **`journal.php`** — List of editorial fragrance articles.
- **`post.php`** — Single journal article reader.
- **`contact.php`** — Contact inquiry form + NCSA AU, E9, Islamabad address & Google Map.
- **`privacy.php`** — Privacy policy page.
- **`terms.php`** — Terms of service page.
- **`404.php`** — Custom "Page Not Found" page (used by `.htaccess`).
- **`api.php`** — Local PHP endpoint that returns JSON for live search, cart drawer, wishlist heart toggle, and newsletter signup.
- **`database.sql`** — SQL file imported into phpMyAdmin to create `group6_store` (13 tables + sample data).
- **`.htaccess`** — Apache rule pointing missing URLs to `/ict-ecommerce-group6/404.php`.
- **`README.md`** — Project overview, Group 6 members & roles, XAMPP setup steps, and screenshots.
- **`er_diagram.md`** — Database Entity-Relationship diagram.

### `includes/` (Shared Building Blocks)
- **`includes/db_connect.php`** — Connects PHP to the MySQL database `group6_store` using PDO.
- **`includes/functions.php`** — Stores `BASE_URL` (`/ict-ecommerce-group6`) and reusable helper functions (`e()` for safe HTML output, `set_flash()` / `display_flash()` for banners, `is_logged_in()`, `is_admin()`, `format_price()`, `calculate_size_price()`, `render_stars()`, `validate_uploaded_image()`, `asset_url()`).
- **`includes/header.php`** — Top HTML `<head>`, announcement bar, navigation bar, search overlay, mobile drawer, and slide-out cart drawer.
- **`includes/footer.php`** — Bottom dark burgundy footer and `<script>` tags for JavaScript.

### `css/` & `js/` (Design & Interactivity)
- **`css/style.css`** — Complete stylesheet for every page (colors, typography, cards, forms, drawers, responsive mobile/tablet/desktop rules).
- **`js/main.js`** — Fixed header shadow on scroll, scroll-reveal animations, hero slider, live search overlay, mobile drawer, wishlist heart click, product size/gallery/accordion controls, and newsletter form.
- **`js/cart.js`** — Controls the slide-out shopping bag drawer (`ADD TO CART`, `-`/`+` quantity, `Remove`, and syncing with the PHP session through `api.php`).
- **`js/validation.js`** — Validates required fields, checks matching passwords, toggles password visibility (eye button), and restricts phone fields to numbers and `+`.

### `admin/` (Store Management — Admin Login Required)
- **`admin/auth_check.php`** — Security check ensuring only logged-in admins can open admin pages, plus the admin navigation tabs.
- **`admin/dashboard.php`** — Overview cards (revenue, orders, products, customers, pending receipts, messages) and recent orders.
- **`admin/products.php`** — Add, edit, or delete perfumes and categories.
- **`admin/orders.php`** — Update order status steps and approve/reject bank transfer receipts.
- **`admin/posts.php`** — Add, edit, or delete Journal articles.
- **`admin/messages.php`** — View/delete Contact Us messages and view Newsletter subscribers.
- **`admin/users.php`** — View registered customer and admin accounts.

### `assets/`, `uploads/`, `report/`
- **`assets/images/`** — All local perfume bottle photos (`product-*.jpg`, normalized to `1000 × 1000` on white), hero photos (`hero-1.jpg`, `hero-2.jpg`, `split-flower.jpg`), and journal SVG covers.
- **`assets/screenshots/`** — Screenshots displayed in `README.md`.
- **`uploads/`** — Folder where uploaded product images and customer bank transfer receipts are saved.
- **`report/report.md`** — Formatted academic project report for Group 6.

---

## 4. How the API (`api.php`) Works — Explained Simply

### Wait: What is an API in plain English?
Imagine you are sitting at a restaurant table (**your browser**). The kitchen (**MySQL database + PHP session**) has all the food and records. You don't walk into the kitchen yourself—instead, a **waiter** carries your small request to the kitchen and brings back just what you asked for, without making you leave your seat (reloading the whole webpage).

In our project, **`api.php` is that waiter**.
- It is **not** an outside internet perfume API (all 12 perfumes, prices, notes, and photos are stored locally in `database.sql` and `assets/images/`).
- It lives right inside our own folder (`ict-ecommerce-group6/api.php`) and only talks to our own MySQL database and PHP session.

### What 4 jobs does `api.php` do?
1. **Live Search (`action=search`):** When you type 2+ letters in the Search bar, `js/main.js` asks `api.php?action=search&q=coco`. `api.php` checks MySQL `products` and sends back matching perfumes as JSON so suggestions appear immediately.
2. **Shopping Bag (`action=cart_get`, `cart_add`, `cart_update`, `cart_remove`):** When you click **ADD TO CART** or change quantities in the slide-out drawer, `js/cart.js` sends the product ID, size, and quantity to `api.php`. `api.php` updates `$_SESSION['cart']` and returns the updated bag and item count.
3. **Wishlist Heart (`action=wishlist_toggle`):** When you click a heart icon, `js/main.js` sends the product ID to `api.php`. If you are signed in, `api.php` adds or removes that perfume in the MySQL `wishlist` table and returns `{ wishlisted: true/false }`.
4. **Newsletter Signup (`action=newsletter_subscribe`):** When you enter your email at the bottom of the Home page, `js/main.js` sends it to `api.php`, which saves it into the MySQL `newsletter` table and returns a thank-you message.

### Step-by-step: What happens behind the scenes?
1. **User clicks a button** (for example, *Add to Cart*).
2. **JavaScript (`fetch()`)** sends a silent background request to `api.php` without refreshing the page.
3. **`api.php` runs PHP + MySQL** (reads `$_POST['action']`, runs a prepared PDO query or updates `$_SESSION['cart']`).
4. **`api.php` replies in JSON** (a lightweight text format like `{"success": true, "count": 2}`).
5. **JavaScript updates the screen** (opens the bag drawer, updates `CART (2)`, or lights up the heart icon).

*(The only external browser services used on the website are **Google Fonts** in `includes/header.php` for typography and the **Google Maps Embed** in `contact.php` to show NCSA AU, E9, Islamabad.)*


- **Password recovery** — Sign in and save a recovery code from My Account. Use Forgot Password with the saved code to reset on localhost. MySQL stores only a hash.
