# Watches Prishtina

Watches Prishtina is a full-stack e-commerce portfolio project for a premium watch retailer. It combines a polished storefront with a database-backed catalog, customer-facing shopping flows, and a role-aware administration area.

The project demonstrates how a small luxury retail experience can be structured as a maintainable web application rather than a static product gallery.

## Highlights

- Dynamic product catalog with pagination, keyword search, filtering, and sorting
- Product detail pages with technical specifications, product stories, availability, pricing, and related products
- AJAX-powered cart and favorites interactions without full-page refreshes
- Customer authentication, registration, and role-based access control
- Administrative dashboard for products, brands, categories, offers, users, orders, messages, and newsletter subscriptions
- Read-only demo administrator role for portfolio-safe exploration
- Contact and newsletter forms persisted to MySQL
- Responsive premium storefront for desktop and mobile

## Customer Experience

Visitors can browse curated watch collections, search by brand or product characteristics, compare pricing, filter by stock or discount status, save favorites, manage a cart, and explore supporting content such as FAQ, editorial articles, and the sell-your-watch experience.

The storefront is content-led: imagery, product information, and catalog data are sourced from the database instead of being hardcoded into page markup.

## Administration

The administration area provides a practical content-management workflow for the store owner. Administrators can create, update, and remove catalog data, control stock and promotional pricing, review incoming contacts, and manage the customer-facing data that drives the storefront.

Role checks and server-side validation protect administrative routes. A separate read-only role lets reviewers explore the dashboard without changing demo data.

## Technical Architecture

```text
watchesshop/
├── config/        Database configuration
├── routes/        Web, API, and administration routes
├── src/
│   ├── Controllers/    Request handling
│   ├── Services/       Cart, favorites, and authentication logic
│   ├── Repositories/   Database access
│   ├── Views/          Storefront and admin rendering
│   └── Core/           Shared database and framework utilities
├── public/        CSS, JavaScript, media, and frontend assets
├── img/           Product and editorial imagery
└── database/      Schema, migrations, and seed data
```

## Technology

- PHP 8
- MySQL / MariaDB
- HTML5 and CSS3
- Vanilla JavaScript with AJAX interactions
- Apache rewrite rules for clean URLs
- Lucide icons and Google Fonts
- Git and GitHub

## Engineering Notes

- Passwords are hashed using PHP password APIs.
- SQL statements use prepared queries.
- Forms use CSRF protection and server-side validation.
- Administrative permissions are enforced on the server, not only in the UI.
- Product search, filters, and sorting execute against real catalog records.

## Author

Built by [Arlind Hyseni](https://www.arlindhyseni.online) as a full-stack portfolio project.

## Live Demo
https://watchesshop.infinityfreeapp.com/
