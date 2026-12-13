# AquaPoint

A web-based **sales, inventory and delivery management system** for **Rose Store Water Refilling Station** (Purok Durian, Visayan Village, Tagum City).
Built with Laravel 12 (PHP 8.3) and MySQL for IT14/L.

**Team (Group 3):** Descartin, John Denver C. · Iroy, Mike Airon T. · Olacao, Jade H.

![tests](../../actions/workflows/tests.yml/badge.svg)

## What the system does

Customers order water online. Staff approve or reject each order, assign approved orders to a delivery rider, and the rider updates the status until delivery. A completed delivery is recorded automatically as a sale and deducts stock. The owner sees sales, inventory and reports.

## MVP main flow

1. Customer signs up or logs in.
2. Customer sees whether the store is **Open**, picks a product and quantity, and clicks *Review order*.
3. A confirmation screen shows the items, address, date and total. Customer clicks **Confirm Order**.
4. Staff **approves or rejects** the order (a rejection needs a reason the customer can read).
5. Staff or Owner **assigns** the approved order to a delivery rider.
6. The rider marks it **Out for Delivery**, then **Delivered**.
7. The system **records the sale** (and deducts stock), and the customer sees the status **Delivered**.

Supporting features: Open/Closed store status, customer CSV import, sales, inventory, reports (CSV export), user accounts.

## Roles

| Role | Can do | Demo login (after seeding) |
|---|---|---|
| Owner / Admin | Everything: dashboard, reports, products, users, orders, deliveries, store status | `owner` / `password` |
| Staff (counter) | Sales, inventory, customers, CSV import, approve/reject, assign, store status | `counter` / `password` |
| Delivery rider | Sees only their own assigned deliveries; updates status | `rider` / `password` |
| Customer | Order page only: store status, place and follow own orders | `customer` / `password` (or sign up) |

Every page is protected on the server, so typing a URL does not bypass the menu (a wrong role gets 403). **Change the demo passwords before real use.**

## Run it with Docker (recommended)

Needs only Docker.

```bash
git clone <this repo>
cd <this repo>
docker compose up --build
```

Open <http://localhost:8000>. The first start creates the tables and demo accounts automatically (give MySQL ~30 seconds).
Stop with `Ctrl+C`; `docker compose down -v` also deletes the database.

## Run it without Docker

Needs PHP 8.3 with `pdo_mysql`, Composer, and a MySQL database.

```bash
composer install
cp .env.example .env            # then set the DB_* values
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## Run the tests

```bash
php artisan test
```

Tests use an in-memory SQLite database, so no setup is needed. GitHub Actions (`.github/workflows/tests.yml`) runs them on every push and pull request.

## Demo data: import the client's customers

Sign in as `owner` or `counter` → **Customers → Import CSV** and upload `docs/sample_customers.csv` (15 realistic customers).
Header row: `customer_name,contact_number,address,customer_type` (type: Household, Sari-sari Store, Office or Other).
Good rows are saved; every bad row is listed with its line number and the reason (blank field, bad number, unknown type, wrong column count, duplicate number). Nothing is skipped silently and the page never crashes.

## Client business rules

These come from the client interview and the approved proposal.

**Store status**
- The store is **Open** or **Closed**. Owner or staff switch it with one click (top bar). The newest change is the current status.
- When **Closed**, customers cannot place orders (the page says so and the server also refuses).

**Orders**
- A customer order starts as **Pending**. Staff-entered delivery requests are approved straight away.
- Quantity: a whole number from 1 to 500. Delivery date: today or later. Address: at least 5 characters.
- Order total = unit price × quantity (refill ₱25, new filled container ₱250, dispenser ₱1,200).
- Statuses and allowed moves: `Pending → Approved | Rejected | Cancelled`, `Approved → Assigned | Cancelled`, `Assigned → Out for Delivery | Cancelled`, `Out for Delivery → Delivered`. Anything else is refused.
- **Approval needs stock**: for products that use station stock (new containers, dispensers), the order quantity must not be more than the filled stock on hand. Refills use the customer's own container and do not need station stock.
- Rejecting an order requires a reason.
- Only an **Approved** order can be assigned, and only to an **active** delivery rider.

**Deliveries and sales**
- A rider sees and updates only their own deliveries and cannot cancel.
- When an order becomes **Delivered**, one sale is recorded automatically (never twice) and stock is deducted.

### Edge cases the panel can test (each has an automated test)

| # | Input | Expected result | Test |
|---|---|---|---|
| 1 | Order a **new filled round container**, quantity **40** (stock is 40) then **41** | 40 is approved; 41 is refused with "Not enough stock" | `test_edge_approval_needs_enough_stock_exactly_at_the_limit` |
| 2 | **Approve an order that was already rejected** (and reject one already approved) | Refused; status does not change | `test_edge_cannot_approve_an_order_that_was_already_rejected` |
| 3 | Delivery date **today** vs **yesterday** | Today is accepted; yesterday is refused | `test_edge_delivery_date_today_is_allowed_but_yesterday_is_not` |
| 4 | Rider marks an assigned order **Delivered** without **Out for Delivery** | Refused; status stays Assigned | `test_edge_delivered_cannot_skip_out_for_delivery` |

## Project layout

```
app/Services/DeliveryService.php   order workflow: place, approve, reject, assign, deliver -> sale
app/Services/CustomerImporter.php  CSV import with per-row reporting
app/Models/StoreStatus.php         Open/Closed history (newest row = current)
routes/web.php                     all routes, grouped by role
tests/Feature/                     OrderFlowTest, CustomerImportTest, ModulesTest, ...
docs/                              MVP Scope Sheet, ERD, sample import file
```

## Team workflow

- One GitHub Issue per user story, tracked on the GitHub Project board (To do / In progress / Done).
- Every change is a **feature branch → pull request → at least one teammate review comment → merge to `main`**.
- Never push straight to `main`. CI must be green before merging.
- This repository continues from the earlier AquaTrack prototype (`olacao146702/AquaTrack`).
