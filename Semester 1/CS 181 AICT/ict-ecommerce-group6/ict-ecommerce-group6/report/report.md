# PARFUMANTO — Luxury Perfume E-Commerce Website (Group 6)
**University ICT Group Project Report**

---

## 1. Introduction
**PARFUMANTO** is a full-stack luxury perfume e-commerce web application built for the University ICT Group 6 project. Designed with a quiet-luxury editorial aesthetic (deep burgundy, warm ivory, cream, and champagne gold), the platform allows customers to browse curated fragrances, filter by house or olfactory family, manage a persistent shopping bag and wishlist, complete checkout with three payment methods, track orders in real time, and read editorial essays in the Journal. Administrators manage products, categories, orders, bank transfer receipts, journal posts, and customer inquiries from a role-protected dashboard.

---

## 2. Objectives
1. Deliver a responsive, mobile-first luxury e-commerce storefront using only **HTML, CSS, JavaScript, procedural PHP (PDO), and MySQL**—without external frameworks or libraries.
2. Implement secure user authentication (`password_hash` / `password_verify`), prepared statements, output escaping (`htmlspecialchars`), and validated file uploads.
3. Provide a complete shopping lifecycle: search with live suggestions, filtering/sorting, slide-out cart drawer, wishlist, 3-option checkout, order confirmation, and a database-driven 5-step order tracking timeline.
4. Provide a role-protected Admin Panel for full CRUD management and payment receipt verification.

---

## 3. Technologies Used
- **Frontend:** Semantic HTML5, CSS3 (Custom Properties, Flexbox, CSS Grid, Media Queries, `prefers-reduced-motion`), Vanilla JavaScript (`IntersectionObserver`, `fetch` API).
- **Backend:** Procedural PHP 8.0+ with PDO prepared statements and PHP Sessions.
- **Database:** MySQL (`group6_store`) with 13 tables and foreign key constraints.
- **Server Environment:** XAMPP (Apache + MySQL + phpMyAdmin) at `http://localhost/ict-ecommerce-group6`.

---

## 4. Design Theme Explanation
The visual system is defined in `css/style.css` using `:root` CSS variables:
- **Palette:** `--burgundy-dark: #2a0e13`, `--burgundy: #4a1a22`, `--ivory: #f7f1e8`, `--cream: #efe6d8`, `--beige: #d9c9b0`, `--champagne: #b99a62`.
- **Typography:** *Cormorant Garamond* for editorial headings, logo, and product titles; *Jost* (light weights) for uppercase letter-spaced navigation, labels, and rectangular buttons.
- **Motion:** Subtle 0.3s–0.8s CSS transitions, `IntersectionObserver` scroll reveals, slow hero crossfade, and slide-out drawers—with zero bouncing or 3D rotation.

---

## 5. Database Design & ER Diagram
The database `group6_store` (defined in `database.sql`) consists of 13 tables: `users`, `categories`, `products`, `orders`, `order_items`, `order_tracking`, `payments`, `wishlist`, `reviews`, `posts`, `messages`, `newsletter`, and `password_recovery`.

See [er_diagram.md](../er_diagram.md) for the complete Mermaid Entity-Relationship diagram.

---

## 6. Page-by-Page Feature Description
- **Home (`index.php`):** Split burgundy/silk hero with 3-slide fade slider, 4-icon cream trust strip, 4 featured Best Sellers from MySQL, split "More than a fragrance." story section, and AJAX newsletter strip.
- **Shop (`shop.php`):** Filterable catalog (category, brand, fragrance family, max price, keyword search), sorting, active filter tags, and curated Perfume Houses section.
- **Product Details (`product.php?id=`):** Image gallery with thumbnail crossfade and hover zoom, 30ml/50ml/100ml size selector, expandable olfactory notes accordion, wishlist toggle, and customer reviews with interactive star picker.
- **About Us (`about.php`):** Split-section brand story, Mission & Vision cards, and all 7 Group 6 team members.
- **Journal (`journal.php` & `post.php?id=`):** 6 editorial articles from `posts` with full article detail view.
- **Contact Us (`contact.php`):** Validated inquiry form saved to `messages`, boutique hours, and embedded Google Map.
- **Cart & Checkout (`cart.php`, `checkout.php`, `order_confirmation.php`):** Slide-out cart drawer + full bag page; login-protected checkout supporting Cash on Delivery, Bank Transfer (with receipt image upload), and Simulated Card (never storing card numbers or CVVs).
- **Account, Orders & Tracking (`account.php`, `orders.php`, `order_tracking.php`, `wishlist.php`):** Profile editing, order history, 5-step database-driven tracking timeline, and saved wishlist.
- **Admin Panel (`admin/dashboard.php`, `products.php`, `orders.php`, `posts.php`, `messages.php`, `users.php`):** Role-protected management of catalog, categories, order statuses, bank receipt verification, journal posts, messages, and users.

*[Screenshot Placeholders: Insert screenshots of Home, Shop, Product Details, Checkout, Order Tracking, and Admin Dashboard here for final submission.]*

---

## 7. Security Measures
- **Password Hashing:** `password_hash(..., PASSWORD_DEFAULT)` and `password_verify()`.
- **SQL Injection Prevention:** PDO prepared statements with bound parameters across all queries.
- **XSS Prevention:** `htmlspecialchars()` via the `e()` helper on all dynamic output.
- **Session & Role Protection:** `require_login()` and `require_admin()` guards; `session_regenerate_id(true)` on login/logout.
- **File Upload Validation:** MIME type (`finfo`) and 5 MB size checks in `validate_uploaded_image()`.
- **PCI Safety:** Card numbers and CVVs are never transmitted or stored in the database.

---

## 8. Testing Summary

| Feature | Expected Result | Result |
| :--- | :--- | :--- |
| PHP Syntax Lint (`php -l`) | Zero syntax errors across all 32 `.php` files | Pass |
| Database Import (`database.sql`) | Creates `group6_store` with 13 tables and sample data | Pass |
| Home, Shop & Product Pages | HTTP 200, dynamic DB products, filters, and notes | Pass |
| Search & Newsletter APIs | Live JSON suggestions and subscriber persistence | Pass |
| Auth & Role Guard | Register, login, logout confirmation, admin route blocked for customers | Pass |
| Checkout (COD, Card Sim, Bank Receipt) | Creates order, tracking entry, and payment record | Pass |
| Admin Order & Receipt Actions | Updates order status timeline and verifies receipts | Pass |

---

## 9. Challenges & Conclusion
Key challenges included keeping the cart drawer and the full bag in sync with the PHP session for seamless checkout, and designing a responsive luxury layout without CSS frameworks. All core objectives were achieved, resulting in a clean, secure, and beginner-friendly PHP/MySQL e-commerce application.
