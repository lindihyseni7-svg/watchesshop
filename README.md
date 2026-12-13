# Watches Prishtina

A full-stack e-commerce application for a watch retailer in Prishtina, written in plain PHP 8 and MySQL without a framework. It covers the whole shop flow: browsing the catalog, cart, checkout with stock reservation, order tracking for customers, and an admin panel for orders, products and customer requests.

**Live demo:** https://watchesshop.infinityfreeapp.com/

| Demo account | Email | Password | Access |
| --- | --- | --- | --- |
| Admin (view only) | `demo.admin@watchesshop.test` | `DemoAdmin2026!` | Can open every admin screen, cannot change data |

You can place a test order on the live site without an account (payment is cash on delivery, so nothing is charged).

---

## What it does

### For customers
- **Catalog** with keyword search across name, model, brand, movement and material; brand and price filters, "discounted only" and "in stock only" toggles, six sort orders and pagination. Filters stay in the URL, so every result page can be shared.
- **Product pages** with price after discount, specifications, the story behind the model, live stock status and related models from the same brand. Out-of-stock watches show an "ask about availability" action instead of add-to-cart.
- **Cart and favorites** that update without page reloads (fetch + JSON). Quantities are capped by the real stock, and shipping is free from $300.
- **Checkout** with server-side validation, cash on delivery and a confirmation page with an order number such as `WP-261213-3F9A1C`. Guests can place orders; registered customers also get **My orders** with the status of each order.
- **Sell your watch**: a valuation request form (brand, reference, year, condition, photo link) that lands in the admin panel.
- Contact form, newsletter sign-up, FAQ with instant search, and a small blog.

### For the shop owner (admin panel)
- **Dashboard** with revenue (cancelled orders excluded), order count, orders waiting for confirmation, low-stock alerts and the latest orders.
- **Orders**: detail page with items, customer and address. Status moves through a fixed workflow: `pending → processing → shipped → completed`, or `cancelled`. Cancelling returns the reserved stock to the catalog automatically. Totals are never edited by hand.
- **Products, brands, categories, offers, users** with create/edit/delete, validation and pagination. Products can be hidden from the shop without deleting them.
- **Inbox** for contact messages, newsletter subscribers and watch valuation requests, each with its own status.
- **Roles**: `Administrator` (full access), `DemoAdmin` (read-only, for reviewers) and `Perdorues` (customer). Permissions are checked on the server for every request, not only hidden in the UI.

---

## How it works

### Request lifecycle
```
Browser ──► .htaccess ──► index.php (front controller)
                              │
                              ├─ src/bootstrap.php   session, security headers, autoloader, helpers, error handler
                              ├─ routes/web.php      pages and forms         "GET /shop" => StoreController::shop
                              ├─ routes/api.php      JSON endpoints          "POST /api/cart/add"
                              ├─ routes/admin.php    admin screens
                              └─ pattern routes      /product/{slug}, /order/{number}, /admin/{entity}/{id}/edit
                                        │
                              Controller ──► Service / Repository ──► MySQL (mysqli, prepared statements)
                                        │
                              render('view', $data) ──► layouts/header.php + pages/view.php + layouts/footer.php
```

- **Apache rewrite rules** send every URL that is not a real file to `index.php`, which gives clean URLs (`/shop`, `/product/rolex-sea-dweller-black`). The same rules return `403` for `src/`, `config/`, `database/`, `routes/`, dotfiles and `.sql`/`.md` files, so source code and SQL dumps can never be downloaded from the web.
- **Routing** is a plain array of `"METHOD /path" => handler`, plus a few regex routes for URLs with parameters. No framework, so the whole request path can be read in a few files.
- **Controllers** only read input and choose a view. **Repositories** own all SQL. **Services** hold the session-based logic (cart, favorites, authentication, rate limiting).
- **Views** are PHP templates. All output goes through `e()` (`htmlspecialchars`) to prevent XSS.

### Placing an order (the most important flow)
`OrderRepository::place()` runs inside one database transaction:

1. Locks the ordered products with `SELECT … FOR UPDATE`, so two customers cannot buy the last watch at the same moment.
2. Recalculates every price on the server from the database; prices from the browser are never trusted.
3. Throws `OutOfStockException` if any product no longer has enough stock. The customer goes back to checkout with a clear message.
4. Inserts the order and its items, decreases stock and raises each product's popularity (which drives the "Most wanted" section).
5. Commits, or rolls everything back if any step fails.

The confirmation page can only be opened by the customer who placed the order (same session or same account) or by an admin. Any other visitor gets a 404.

### AJAX interactions
`public/assets/js/app.js` is vanilla JavaScript. Cart, favorites, contact, newsletter and valuation forms send `fetch` requests with a CSRF token in the `X-CSRF-Token` header and update counters, totals and toasts in place. Every form also works as a normal HTML form when JavaScript is off.

---

## Security
- **Passwords** hashed with `password_hash()` (bcrypt) and rehashed automatically when PHP's default algorithm changes. Login spends the same time whether or not the email exists, so it does not reveal which accounts are registered.
- **Brute-force protection**: a rate limiter stored in MySQL allows 5 failed logins per account and IP every 15 minutes. Public forms (contact, newsletter, valuation, registration, checkout) are limited per IP as well and have a hidden honeypot field against bots.
- **CSRF tokens** on every POST, both forms and JSON requests.
- **SQL injection**: prepared statements everywhere; table and column names only ever come from the controller's own configuration.
- **Sessions**: `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, strict mode, and the session ID is regenerated on login and logout.
- **Headers**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`.
- **Errors** are logged on the server and the visitor sees a plain error page, never a stack trace (set `APP_DEBUG=1` locally to see details).
- **Credentials** live in `config/database.php`, which is ignored by Git. `config/database.sample.php` shows the format.

## Performance
- Product and editorial photos resized and recompressed (about 28 MB down to under 4 MB).
- Icons: only the Lucide icons the site actually uses are bundled locally (under 10 KB instead of 358 KB from a CDN).
- CSS and JS are cache-busted by file modification time and cached for a year; HTML, CSS and JS are gzip-compressed by Apache.
- Catalog queries are indexed (`is_active`, category, offer, order status and user).

---

## Tech stack
| Layer | Technology |
| --- | --- |
| Backend | PHP 8.1+ (strict types, readonly properties, match expressions), no framework |
| Database | MySQL / MariaDB, InnoDB, utf8mb4 |
| Frontend | Semantic HTML, hand-written CSS (custom properties, grid, responsive breakpoints), vanilla JavaScript |
| Server | Apache with `mod_rewrite` (works on shared hosting such as InfinityFree and on XAMPP) |
| Icons and fonts | Lucide (local subset), Manrope and DM Sans |

## Project structure
```
watchesshop/
├── index.php                 Front controller
├── .htaccess                 Clean URLs, blocked folders, caching and compression
├── config/                   database.sample.php (real database.php is not in Git)
├── routes/                   web.php, api.php, admin.php
├── src/
│   ├── bootstrap.php         Session, security headers, autoloader, helpers, error handler
│   ├── Controllers/          StoreController, CheckoutController, AuthController, AdminController
│   ├── Services/             CartService, FavoriteService, AuthService, RateLimiter
│   ├── Repositories/         ProductRepository, OrderRepository, UserRepository, AdminRepository, …
│   ├── Content/              Blog articles
│   ├── Core/Database.php     Single mysqli connection per request
│   └── Views/                layouts/, components/, pages/, pages/admin/, pages/auth/
├── public/assets/            css/app.css, js/app.js, js/lib/icons.js, images/
├── img/                      Product and editorial photos
└── database/
    ├── deploy/               Base schema and InfinityFree install script
    └── migrations/           001 … 010, applied in order
```

### Database
Main tables: `orat` (products), `brendet` (brands), `kategorite` (categories), `ofertat` (offers), `perdoruesit` (users), `orders`, `order_items`, `contact_messages`, `newsletter_subscribers`, `watch_sale_requests` and `rate_limits`. Order items keep a copy of the product name, model and unit price at the time of purchase, so old orders stay correct even if a product is later renamed, repriced or deleted.

---

## Running it locally (XAMPP)
1. Put the project in `C:\xampp\htdocs\watchesshop` and start Apache and MySQL.
2. In phpMyAdmin create a database named `watches` (utf8mb4).
3. Import `database/deploy/infinityfree_install.sql`, then every file in `database/migrations/` from `006` onwards, in order.
4. Open `http://localhost/watchesshop`. Locally the app connects as `root` with no password; to use other credentials, set `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME` as environment variables or create `config/database.php`.

## Deploying to shared hosting
1. Upload the project to `htdocs/` on the host (without `.git`).
2. Copy `config/database.sample.php` to `config/database.php` and fill in the host's MySQL details.
3. Import the SQL as in local setup (or only the new migrations on an existing database).
4. While logged in as an administrator, open `/deploy-check.php` to confirm PHP, the database connection and every required table. Other visitors get a 404 there.

---

Built by [Arlind Hyseni](https://www.arlindhyseni.online).
