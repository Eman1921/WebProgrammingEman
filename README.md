# GrbZem

GrbZem is a single-page shop for Premier League home shirts. The storefront uses HTML, CSS, Bootstrap and JavaScript. The REST API uses FlightPHP, PDO and MySQL. Milestone 4 adds JWT sessions, role and ownership checks, request and error logs, and a connected storefront.

## Local setup

1. Place the project in `C:\xampp\htdocs\WebProgrammingEman`. Start Apache and MySQL in XAMPP.
2. For a fresh database, import `database/grbzem.sql` once in phpMyAdmin. It creates `grbzem` with 23 shirts, two user accounts and sample orders and reviews. Avoid importing the seed rows over existing records.
3. Install the packages from the lock file by running `composer install` in `backend` with PHP 8.2 or later, PDO MySQL, cURL and ZIP enabled.
4. Copy `backend/config/config.example.php` to `backend/config/config.php` if you do not already have a local configuration. Set the local database credentials. In `JWT_SECRET()` replace the empty fallback with a private random secret or set the JWT_SECRET environment variable. Generate it locally with `C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"`. Keep the same secret across requests and keep it out of version control.
5. Open the [storefront](http://localhost/WebProgrammingEman/frontend/), [API](http://localhost/WebProgrammingEman/backend/) or [Swagger UI](http://localhost/WebProgrammingEman/backend/public/v1/docs/). Enable Apache rewrite rules and allow .htaccess if routes fail to load.

## Local sample accounts

| Role | Email | Password |
| --- | --- | --- |
| Customer | customer@example.com | Customer123! |
| Admin | admin@example.com | Admin123! |

These are demo credentials for local use. The database stores password hashes. Registration always creates a customer. A successful registration or login returns a user and a JWT valid for 24 hours. Swagger accepts the token alone in **Authorize**.

## Access and data

- Guests can browse kits by category, view reviews, use the bag and check Matchday weather.
- Customers can place orders, view their profile and order history, and create, edit and delete their own reviews. Orders and order items are filtered by the signed-in user. The bag is held in the browser and cleared at checkout or logout.
- Admins can open [Manage store](http://localhost/WebProgrammingEman/frontend/#admin) and manage all six entities. An admin cannot remove their own admin access. Delete dependent records before deleting their parent.
- A user can have many orders and reviews. A category contains kits. An order item links one order to one kit and records the quantity and purchase price. A review links one user to one kit.
- Each kit record represents one size. Store its image under `frontend/assets/images/` and enter the project-relative path in the kit form.
- Checkout creates a pending order with its items and reserves stock in one transaction. It takes prices from the database and the customer ID from the session. It collects no payment. Administrative edits to order items recalculate the order total. Inventory is managed separately in Kits for manual admin adjustments.

## Request flow and logs

A customer clicks **Place order**. The bag screen sends kit IDs and quantities through the shared REST client to `POST /checkout`. Flight runs authentication, then the route passes the verified user and items to OrderService. The DAOs update stock and save the order and items. A successful response returns 201 and the account screen reloads the order history. An unavailable item rolls back the whole purchase.

The client sends the JWT in the Authorization header. A missing or invalid session returns 401, and a forbidden action returns 403. The server logs API requests, successful sign-ins, registrations and external requests in `backend/logs/info.log`. Failed logins, access denials, server errors and external failures go to `backend/logs/error.log`. Open these files locally. They are excluded from version control.

## Matchday

[Matchday](http://localhost/WebProgrammingEman/frontend/#matchday) shows a five-day forecast for a city. Open-Meteo geocoding and forecast requests run on the backend with timeouts. The service requires no API key. If it is unavailable, the panel displays an error and the rest of the shop remains usable.

Deployment and a live link are scheduled for Milestone 5.
