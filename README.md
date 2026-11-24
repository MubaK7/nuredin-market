# Nuredin Mini Market Management System

> **A Production-Ready, Offline-Resilient Retail Point of Sale (POS) and Enterprise Resource Planning (ERP) System**  
> Custom-built for **Nuredin Mini Market**, located in Addis Ababa, Ethiopia.

---

## 1. Business Background & Problem Solved

Nuredin Mini Market is an active neighborhood retail shop in Addis Ababa, Ethiopia, managing an extensive inventory of 1,000–3,000 products across groceries, household items, beverages, and personal care. Previously, the store relied on paper notebooks, manual tallying, and unverified mental arithmetic.

### Key Operational Challenges Addressed:
* **Name-Based Identification:** Retail items in Ethiopian neighborhood stores frequently lack standardized manufacturer barcodes. The system uses high-speed, debounced name search with normalized matching (ignoring accents, casing, and irregular spacing).
* **Historical Price Integrity:** Ethiopian inflation and currency adjustments cause frequent price updates. When product prices change, the system strictly preserves historical cost and selling prices on past sales and purchases.
* **Cost of Goods Sold (COGS) Auditing:** Instead of approximating profit by subtracting total inventory purchases from total sales, the system tracks the exact acquisition cost of every item sold at the time of transaction. **Gross Profit = Sales Revenue − COGS**; **Net Operating Result = Gross Profit − Operating Expenses**.
* **Payment Diversity:** Cash remains predominant, but mobile money (**Telebirr**) and commercial banking transfers (**CBE, Awash**) are ubiquitous. The system natively handles single and split payments across Cash (with automated change calculation), Telebirr, Bank Transfer, and Trusted Customer Credit.
* **Internet Resilience:** Connectivity in Addis Ababa can fluctuate. The application incorporates **Progressive Web App (PWA)** capabilities, service worker asset caching, and client-side idempotency tokens (`client_uuid`) to prevent duplicate transactions if a cashier re-clicks on an unstable network.
* **Thermal Receipt Printing:** Full support for browser-based 80mm and 58mm ESC/POS-compatible thermal receipt printers without external driver bloat.

---

## 2. Technology Stack

* **Backend:** PHP 8.0+ / Laravel 9 Framework (`v9.52.23`)
* **Database:** SQLite (in-process for development and embedded zero-maintenance operation) and full production compatibility with MySQL / MariaDB 10.4+
* **Frontend:** HTML5, CSS3, Bootstrap 5.3, Bootstrap Icons 1.11, Chart.js 4.4
* **Excel & CSV Engine:** Pure-PHP XLSX Reader & CSV Engine (`ZipArchive` + `SimpleXML`) requiring zero external dependencies like `ext-gd`
* **Offline & PWA:** Service Worker (`public/sw.js`), Web App Manifest (`public/manifest.json`), network status monitor
* **Testing:** PHPUnit with **60 comprehensive automated tests**

---

## 3. Core Modules & Capabilities

### A. Point of Sale (POS) & Counter Operations
* **High-Speed Debounced Search:** Cashiers search by item name or category; search results load instantaneously.
* **Cart Calculations:** Supports decimal quantities (e.g. `1.500 kg` sugar or `0.750 L` oil), unit badges, and item removal.
* **Multi-Method Checkout:**
  * Cash with real-time change calculation.
  * Telebirr with transaction reference recording.
  * Bank Transfer (CBE / Awash / Dashen).
  * Customer Credit with automatic ceiling limit validation.
  * Split Payments across multiple methods for a single invoice.
* **Double-Submission & Idempotency Guard:** Every transaction receives a unique client-side UUID (`crypto.randomUUID()`) to prevent duplicate billing during slow network requests.
* **Strict Cashier Discount Caps:** Cashiers are hard-capped at the owner-configured discount threshold (default 10%).

### B. Thermal Receipts & Void Management
* **Dual-Format Printing:** Configurable **80mm** and **58mm** receipt layouts.
* **Receipt Information:** Shop header, date, cashier name, customer name, line items (quantity, unit price, subtotal), discount, grand total, payment breakdown, change given, and custom footer greeting.
* **Owner-Only Sales Voiding:** Voids require owner authentication and a recorded reason. The transaction is marked `voided` (never deleted) and the items are automatically restored to inventory via `StockService`.

### C. Product Catalog & Inventory Ledger
* **Product CRUD:** Manage name, category, unit of measurement (pieces, packets, boxes, bottles, kg, liters), purchase price, selling price, current stock, and minimum stock alert levels.
* **Safe Deactivation:** Products with historical sales cannot be hard deleted; they are safely deactivated to protect audit trails.
* **Atomic Stock Ledger (`stock_movements`):** Every stock delta (purchase, sale, void, manual addition, damage, expiry) is recorded atomically with row locking (`lockForUpdate`), previous stock, new stock, timestamp, and user.

### D. Pure-PHP Excel & CSV Product Import Engine
* **Digitize Notebook Records:** Upload thousands of products via Excel (`.xlsx`) or `.csv`.
* **Zero GD Dependency:** Uses a custom lightweight XML/Zip parser compatible with standard host PHP.
* **Pre-Import Preview & Validation:** Detects duplicate names, invalid categories, negative prices, and missing units before touching the database.

### E. Purchases & Restocking (Accounts Payable)
* **Purchase Orders (`PO-YYYYMMDD-XXXX`):** Record incoming supplier shipments with multiple items, quantities, and cost prices.
* **Auto-Restock:** Automatically increases inventory levels and updates product acquisition costs.
* **Payables Management:** Tracks unpaid balances owed to suppliers (`suppliers.current_debt`) and generates debt settlement vouchers.

### F. Customer Accounts & Credit (Accounts Receivable)
* **Credit Safeguards:** Enforces credit limits for neighborhood customers.
* **Statement Ledger:** Comprehensive customer statement tracking purchases versus payments.
* **Printable Repayment Vouchers:** Generates formal repayment receipts when customers pay down their balance.

### G. Operating Expense Tracking
* **Daily Expenditures:** Record shop rent, electricity, water, transport, packaging bags, and wages.
* **Multi-Account Recording:** Categorized by payment method (Cash Drawer, Telebirr, Bank Transfer).

### H. Financial Reports & Profitability (P&L)
* **Audited Calculation Formula:**
  * **Net Sales Revenue** = Completed sales net of discounts and voids.
  * **Cost of Goods Sold (COGS)** = Actual purchase cost of products sold.
  * **Gross Profit** = Net Sales Revenue − COGS.
  * **Net Operating Result** = Gross Profit − Operating Expenses.
* **Analytical Views:** Daily, weekly, monthly, top-selling products by profit contribution, and payment breakdowns.
* **Exporting:** One-click Excel (CSV with UTF-8 BOM) and printable PDF reports.

### I. Daily Cash Closing & Drawer Reconciliation
* **Shift Handover:** Reconciles starting cash, cash sales, cash repayments, and cash expenses against physical counted cash.
* **Discrepancy Auditing:** Automatically logs shortages or surpluses with employee explanations.

### J. Staff Management & Role-Based Access Control (RBAC)
* **Backend Enforced Roles:**
  * **Owner:** Unrestricted access to reports, profit margins, supplier payables, user credentials, settings, and voids.
  * **Cashier:** Restricted to POS, receipt printing, and daily closing. Sensitive financial views return HTTP `403 Forbidden`.

### K. Backup & Disaster Recovery
* **One-Click Backup:** Owner can download a complete SQLite database snapshot directly from the settings panel.
* **Disaster Recovery:** Simple file copy restore mechanism in case of physical counter PC failure.

---

## 4. Default Credentials (Seeded)

| Role | Username | Password | Default Redirect |
| :--- | :--- | :--- | :--- |
| **Owner / Admin** | `owner` | `password123` | `/` (Owner Dashboard) |
| **Cashier / Employee** | `cashier` | `password123` | `/pos` (POS Counter Screen) |

---

## 5. Local Setup & Execution Guide

### Prerequisites
* PHP 8.0 or higher with `pdo_sqlite` (or `pdo_mysql`) and `zip` enabled.
* Composer 2.x

### Quickstart Commands
```bash
# 1. Clone repository & enter directory
cd path/to/nuredin-market

# 2. Install dependencies
composer install --no-dev --optimize-autoloader

# 3. Environment configuration
cp .env.example .env
php artisan key:generate

# 4. Database initialization & seed sample data
php artisan migrate:fresh --seed

# 5. Launch local server
php artisan serve
```
Open **`http://localhost:8000`** in your browser.

---

## 6. Automated Test Suite

The application includes 60 automated unit and feature tests covering authentication, RBAC, inventory locking, POS calculation, cashier limits, idempotency, excel parsing, report calculations, and drawer closings.

Run tests:
```bash
php artisan test
```

**Results:**
```text
PASS  Tests\Unit\ExampleTest
PASS  Tests\Feature\AuthTest
PASS  Tests\Feature\CustomerCreditRepaymentTest
PASS  Tests\Feature\DailyClosingTest
PASS  Tests\Feature\DashboardTest
PASS  Tests\Feature\EmployeeManagementTest
PASS  Tests\Feature\ExampleTest
PASS  Tests\Feature\ExpenseManagementTest
PASS  Tests\Feature\PosSaleTest
PASS  Tests\Feature\ProductImportTest
PASS  Tests\Feature\ProductManagementTest
PASS  Tests\Feature\PurchaseManagementTest
PASS  Tests\Feature\ReceiptAndVoidTest
PASS  Tests\Feature\ReportTest
PASS  Tests\Feature\RolePermissionTest
PASS  Tests\Feature\SettingAndBackupTest
PASS  Tests\Feature\StockMovementTest
PASS  Tests\Feature\SupplierAccountsPayableTest

Tests:  60 passed
Time:   5.49s
```

---

## 7. Production Deployment & MySQL Configuration

For multi-device deployments (e.g. shop counter PC + owner's laptop or mobile phone over a local Wi-Fi router):

1. **Configure MySQL in `.env`:**
   ```ini
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nuredin_market
   DB_USERNAME=root
   DB_PASSWORD=your_secure_password
   ```

2. **Run Migrations on MySQL:**
   ```bash
   php artisan migrate --force --seed
   ```

3. **Optimize for Production:**
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

4. **Automated Nightly Backups (Windows Task Scheduler / Linux Cron):**
   * **Linux Cron (daily at 23:30):**
     ```cron
     30 23 * * * mysqldump -u root -p'password' nuredin_market > /var/backups/nuredin_$(date +\%F).sql
     ```
   * **Windows Task Scheduler:** Call `php artisan backup:run` or execute a batch script copying `database/database.sqlite` to an external USB drive.

---

## 8. License
Developed specifically for **Nuredin Mini Market**, Addis Ababa, Ethiopia. All rights reserved.
