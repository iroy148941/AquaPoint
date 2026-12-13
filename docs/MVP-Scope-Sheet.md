# MVP Scope Sheet: AquaPoint

| Item | Your answer |
|---|---|
| Team name | Group 3 |
| Members | Descartin, John Denver C.; Iroy, Mike Airon T.; Olacao, Jade H. |
| System name | AquaPoint |
| Client | Rose Store Water Refilling Station |

## 1. Main flow

| # | Step |
|---|---|
| 1 | Customer signs up or logs in. |
| 2 | Customer sees whether the store is Open, picks a product and quantity, and clicks Review order. |
| 3 | A confirmation screen shows the items, address, date and total. Customer clicks Confirm Order. |
| 4 | Staff approves or rejects the order (a rejection needs a reason). |
| 5 | Staff or Owner assigns it to delivery personnel. |
| 6 | Delivery personnel marks it Out for Delivery, then Delivered. |
| 7 | The system records the sale, and the customer sees the status as Delivered. |

## 2. Feature status

> Update these as the team verifies each item on the exam computer. Statuses below reflect the code in this repo.

| Feature | Status | Notes |
|---|---|---|
| Main flow | Done | Steps 1 to 7 work end to end (`test_main_flow_from_order_to_recorded_sale`). One product per order. |
| Logic feature 1: Order approval workflow | Done | Approve/reject with reason; stock check; blocks approving a rejected order and rejecting an approved one. |
| Logic feature 2: Delivery status workflow | Done | Blocks invalid status changes; delivered order becomes one sale. |
| Logic feature 3: Store availability | Done | Open/Closed saved in the database with who changed it; closed store refuses orders. |
| Login and roles (Owner, Staff, Delivery, Customer) | Done | Server-side access control; wrong role gets 403 by URL. |
| CSV/Excel import | Done (CSV) | Customers import; bad rows reported with line number and reason. Excel files not read directly (save as CSV). |
| Validation on main-flow forms | Done | Sign-up, order, review, reject reason, import file. |
| Docker setup (app + database) | Done | `docker compose up --build` (app + MySQL). Verify on a clean computer before the exam. |
| Automated tests and CI | Done | PHPUnit feature tests with edge cases; GitHub Actions on every push and pull request. Confirm the latest run on `main` is green. |

## 3. Left for the Final

- Dashboard charts and report filters/exports beyond the CSV sales export.
- Several products in one order.
- Customer order notifications (SMS or email).
- Tagged releases, secrets handling, deployment and monitoring (Modules 6 to 11).
- Polish on the remaining CRUD pages.

## 4. Changes from the proposal

| What changed | Reason |
|---|---|
| Focus narrowed to customer ordering and delivery | The previous scope was too broad for the MVP. |
| Sales and inventory become supporting features | They only need to support completed deliveries. |
| One product per customer order | Keeps the main flow small; multi-item orders move to the Final. |
| Staff role is named "counter" in the code | Same role as "Staff" in the proposal. |
| Customer data is imported from a CSV file | Required for the MVP; the proposal left the import section blank. |

## 5. Updated ERD

```mermaid
erDiagram
    USERS ||--o| CUSTOMERS : "has profile (customer role)"
    USERS ||--o{ SALES : records
    USERS ||--o{ DELIVERY_REQUESTS : "assigned to / decided by"
    USERS ||--o{ STORE_STATUSES : updates
    USERS ||--o{ STOCK_MOVEMENTS : logs
    CUSTOMERS ||--o{ DELIVERY_REQUESTS : places
    CUSTOMERS ||--o{ SALES : "buys in"
    INVENTORY_ITEMS ||--o{ PRODUCTS : "stocks"
    INVENTORY_ITEMS ||--o{ STOCK_MOVEMENTS : "changes"
    PRODUCTS ||--o{ DELIVERY_REQUESTS : "ordered in"
    PRODUCTS ||--o{ SALE_ITEMS : "sold in"
    SALES ||--|{ SALE_ITEMS : contains
    SALES ||--o| DELIVERY_REQUESTS : "created from"

    USERS { int id PK string full_name string username string password string role string status }
    CUSTOMERS { int id PK int user_id FK string customer_name string contact_number string address string customer_type }
    INVENTORY_ITEMS { int id PK string item_name string item_type int filled_qty int empty_qty int low_stock_level }
    PRODUCTS { int id PK int item_id FK string product_name string category decimal unit_price bool is_active }
    DELIVERY_REQUESTS { int id PK int customer_id FK int product_id FK int assigned_to FK int sale_id FK int decided_by FK int quantity string delivery_address date preferred_date string status string decision_note datetime decided_at datetime completed_at }
    SALES { int id PK int customer_id FK int user_id FK string sale_type string payment_status decimal total_amount }
    SALE_ITEMS { int id PK int sale_id FK int product_id FK int quantity decimal unit_price decimal subtotal }
    STOCK_MOVEMENTS { int id PK int item_id FK int user_id FK string movement_type int filled_change int empty_change string remarks }
    STORE_STATUSES { int id PK string status int updated_by FK datetime created_at }
```

> Note for the Scope Sheet PDF: export this diagram as an image (for example from <https://mermaid.live>) and paste it into the sheet. In the code, `DELIVERY_REQUESTS` holds customer orders and their delivery tracking in one table (the proposal showed separate `Customer_Orders`, `Order_Items` and `Deliveries` tables).
