<div align="center">

# WBSJ ACC

### Business Operations · Accounting · Invoicing · Inventory

**A WordPress-native business management system that brings day-to-day financial and inventory operations into one organized workspace.**

[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Version](https://img.shields.io/badge/Version-2.23.12-16A085)](./wbsj-acc.php)
[![License](https://img.shields.io/badge/License-GPL--2.0%2B-blue.svg)](./LICENSE)

**فارسی:** یک سامانه یکپارچه برای مدیریت عملیات مالی، فروش، فاکتورها، کالا و انبار در پیشخوان وردپرس.

[Features](#-what-it-does) · [Architecture](#-under-the-hood) · [Integrations](#-optional-integrations) · [Installation](#-installation) · [Security](#-security-first) · [فارسی](#-معرفی-فارسی)

</div>

---

## ✦ What it does

WBSJ ACC is designed to connect the operational pieces of a business: products, warehouses, sales and purchase documents, payments, cash and bank activity, and accounting records.

Instead of treating invoices and stock as isolated features, the plugin links operational actions to traceable inventory movements and financial postings.

### Core modules

| Module | What you can manage |
|---|---|
| **Product catalog** | Products, categories, units, barcodes, serials, warranty details, bundles and price history |
| **Inventory** | Multiple warehouses, receipts, issues, transfers, reservations, stock counts, waste and stock ledger |
| **Sales & purchases** | Sales and purchase invoices, service invoices, returns, payments and expenses |
| **Finance** | Chart of accounts, journal entries, ledgers, cash/bank accounts, cheques and fiscal periods |
| **Reporting** | Operational reports, customer statements, financial summaries and data import/export |
| **Audit trail** | User activity and operational event history |
| **Document output** | Configurable invoice layouts, A4/A5 printing, company logo and browser-based PDF saving |
| **Access control** | Role/capability-based access to administrative screens and actions |

---

## ◈ A connected workflow

The central idea is simple: a business action should leave a consistent, traceable record.

```mermaid
flowchart TD
    A[Business activity] --> B{Document type}
    B --> C[Sales / Purchase invoice]
    B --> D[Inventory document]
    B --> E[Payment / Expense]
    C --> F[Posting]
    D --> F
    E --> F
    F --> G[(Inventory movements)]
    F --> H[(Accounting journal)]
    F --> I[(Audit history)]
    H --> J[Ledgers & reports]
    G --> K[Warehouse balances]
    I --> L[Operational traceability]
```

### Example: invoice posting

```mermaid
sequenceDiagram
    actor User
    participant Admin as WordPress Admin
    participant Ops as Business Services
    participant DB as WordPress Database
    User->>Admin: Create invoice draft
    Admin->>Ops: Validate and save
    Note over Ops,DB: Draft does not post stock or journal entries
    User->>Admin: Explicitly post invoice
    Admin->>Ops: Post transaction
    Ops->>DB: Update stock (when applicable)
    Ops->>DB: Create balanced journal entry
    Ops->>DB: Record audit event
    DB-->>User: Updated document and balances
```

> **Important:** Drafting and posting are separate steps. Stock and accounting effects occur when the document is explicitly posted, according to the applicable workflow.

---

## ⚙ Under the hood

The plugin is organized around a small bootstrap and focused PHP modules.

```mermaid
flowchart TB
    WP[WordPress]
    BOOT[wbsj-acc.php<br/>Bootstrap & lifecycle]
    ADMIN[Admin interface<br/>Menus · Forms · Handlers]
    SERVICES[Business services<br/>Invoices · Payments · Expenses]
    INVENTORY[Inventory module]
    FINANCE[Finance module]
    CATALOG[Product catalog & importer]
    CONNECTORS[Optional integrations]
    DB[(WordPress database)]

    WP --> BOOT
    BOOT --> ADMIN
    BOOT --> SERVICES
    BOOT --> INVENTORY
    BOOT --> FINANCE
    BOOT --> CATALOG
    BOOT --> CONNECTORS
    ADMIN --> SERVICES
    SERVICES --> INVENTORY
    SERVICES --> FINANCE
    SERVICES --> DB
    INVENTORY --> DB
    FINANCE --> DB
    CATALOG --> DB
    CONNECTORS <--> DB
```

| Code area | Responsibility |
|---|---|
| `wbsj-acc.php` | Plugin bootstrap, constants, module loading and lifecycle hooks |
| `includes/class-admin.php` | WordPress admin menus, screens, forms and request handling |
| `includes/class-services.php` | Business operations and posting workflows |
| `includes/class-database.php` | Database schema and setup |
| `includes/class-inventory.php` | Stock documents, reservations and inventory operations |
| `includes/class-finance.php` | Accounts, journals, treasury and fiscal controls |
| `includes/class-product-catalog.php` | Product catalog capabilities |
| `includes/class-importer.php` | Product data import workflows |
| `includes/class-audit.php` | Operational event history |
| `includes/class-woocommerce.php` | Optional WooCommerce integration |
| `includes/class-telegram.php` / `class-sms.php` | Optional messaging integrations |
| `includes/class-backup.php` / `class-remote-storage.php` | Backup and remote-storage workflows |

### Data model at a glance

```mermaid
erDiagram
    CUSTOMERS ||--o{ INVOICES : has
    SUPPLIERS ||--o{ INVOICES : has
    INVOICES ||--|{ INVOICE_ITEMS : contains
    PRODUCTS ||--o{ INVOICE_ITEMS : referenced_by
    WAREHOUSES ||--o{ STOCK : holds
    PRODUCTS ||--o{ STOCK : counted_in
    PRODUCTS ||--o{ STOCK_MOVEMENTS : changes
    INVOICES ||--o{ PAYMENTS : settled_by
    ACCOUNTS ||--o{ JOURNAL_LINES : receives
    JOURNAL_ENTRIES ||--|{ JOURNAL_LINES : contains
```

The plugin uses the active WordPress database and its configured table prefix for its own data tables.

---

## ↗ Optional integrations

WBSJ ACC can operate without connecting every external service. Integrations are optional and depend on the site owner's configuration.

| Integration | Use |
|---|---|
| **WooCommerce** | Product and stock synchronization, paid-order invoice workflows and refund/return synchronization |
| **Telegram Bot API** | Configured notifications and bot interactions |
| **SMS provider** | Configured SMS sending and delivery/credit checks |
| **Discord Webhooks** | Sending selected audit/event notifications to a configured Discord channel |
| **S3-compatible storage** | Sending selected backup files to a storage endpoint configured by the administrator |

See [`readme.txt`](./readme.txt#external-services) for the external-service and data-transfer disclosures.

---

## ⬇ Installation

### Standard WordPress installation

1. Download the plugin ZIP from the **Releases** section.
2. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**.
3. Upload the ZIP and select **Install Now**.
4. Activate **WBSJ ACC**.
5. Open the WBSJ ACC area in the dashboard and review user permissions and initial settings.
6. Back up your site before importing or entering production business data.

### Requirements

- WordPress **6.0 or later**
- PHP **7.4 or later**
- A working WordPress database
- WooCommerce is **not required** for core functionality

> Always test updates on a staging site and keep a current database and file backup.

---

## 🛡 Security first

WBSJ ACC is designed for authenticated WordPress administration workflows.

The documented implementation includes controls such as:

- Administrative capability checks for protected screens and write handlers
- WordPress nonces for state-changing requests
- Input sanitization and context-appropriate output escaping
- Prepared SQL for user-supplied values
- No anonymous financial-data endpoints or public REST routes in the documented runtime boundary
- Transactional handling for key invoice, payment, expense and inventory operations
- Audit events for important operational writes

Security is an ongoing process, not a one-time claim. Please report suspected vulnerabilities privately; do not publish exploit details in public issues.

---

## 🧪 Quality & verification

The repository includes focused smoke and contract tests under [`tests/`](./tests/) and release notes under [`docs/`](./docs/).

For the `2.23.12` preparation package, the accompanying build notes report PHP syntax checks and automated smoke/contract checks. These checks do **not** replace a full integration test on a live WordPress + MySQL environment.

Recommended before production use:

- Install on a clean staging WordPress site.
- Test activation, upgrade and deactivation.
- Exercise invoice posting, stock movements and payment posting.
- Verify role restrictions with administrator and cashier accounts.
- Test each optional integration only after configuring test credentials.
- Confirm backup and restore procedures on a separate environment.

---

## 🗺 Project map

```text
wbsj-acc/
├── admin/
│   └── assets/          # Admin CSS and JavaScript
├── includes/            # Core PHP modules
├── docs/                # Architecture, feature and release notes
├── templates/           # Import templates
├── tests/               # Smoke and contract tests
├── wbsj-acc.php         # Plugin entry point
├── readme.txt            # WordPress.org readme
├── README.md             # GitHub project overview
├── CHANGELOG.md          # Development history
└── LICENSE               # GPL license
```

---

## 🤝 Contributing

Contributions, bug reports and improvement ideas are welcome.

1. Search existing issues before opening a new one.
2. Include WordPress/PHP versions and clear reproduction steps.
3. Never include customer records, credentials, API tokens or production database exports.
4. For code changes, describe the expected behavior and the tests performed.
5. Keep changes focused and avoid altering financial or inventory posting behavior without explicit tests.

For security-sensitive reports, use a private disclosure channel maintained by the project owner.

---

## 📚 Documentation

- [WordPress plugin readme](./readme.txt)
- [Architecture notes](./docs/architecture.md)
- [Release notes — 2.23.12](./docs/release-2.23.12.md)
- [Changelog](./CHANGELOG.md)
- [Test suite](./tests/)

---

## معرفی فارسی

**WBSJ ACC** یک افزونه مدیریت عملیات کسب‌وکار برای وردپرس است که بخش‌های اصلی فروش، خرید، فاکتور، کالا، انبار و امور مالی را در یک محیط مدیریتی یکپارچه می‌کند.

### قابلیت‌های کلیدی

- مدیریت کالا، دسته‌بندی، بارکد، سریال و سوابق قیمت
- مدیریت چند انبار، رسید، حواله، انتقال، انبارگردانی و رزرو موجودی
- صدور فاکتور فروش، خرید و خدمات
- ثبت دریافت، پرداخت، هزینه و برگشت از فروش
- مدیریت حساب‌ها، اسناد حسابداری، صندوق، بانک و چک
- گزارش‌گیری و مشاهده صورت‌حساب مشتریان
- ثبت رویدادها و سوابق فعالیت کاربران
- چاپ فاکتور در قالب‌های مختلف A4 و A5
- اتصال اختیاری به ووکامرس، تلگرام، پیامک، Discord و فضای ذخیره‌سازی سازگار با S3

### نصب

فایل ZIP را از بخش **Releases** دریافت کنید و از مسیر «افزونه‌ها ← افزودن افزونه ← بارگذاری افزونه» در وردپرس نصب و فعال کنید. پس از فعال‌سازی، دسترسی کاربران و تنظیمات اولیه را بررسی کنید.

### توسعه و مشارکت

برای گزارش خطا، لطفاً نسخه وردپرس، نسخه PHP، مراحل بازتولید خطا و نتیجه مورد انتظار را بنویسید. اطلاعات محرمانه، توکن‌ها و داده‌های واقعی مشتریان را در Issueها قرار ندهید.

---

<div align="center">

**Built for structured business operations on WordPress.**

**WBSJ · وب سیرجان**

[Website](https://wbsj.ir/)

</div>
