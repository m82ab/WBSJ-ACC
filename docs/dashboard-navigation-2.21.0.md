# WBSJ ACC 2.21.0 — Compact navigation and dashboard

## Sidebar
The WBSJ ACC sidebar keeps only the everyday destinations visible:
- Dashboard
- Invoices
- New invoice
- Customers
- Products
- Warehouses
- Receipts and payments
- Reports
- Settings

Less-frequently used destinations remain registered with WordPress and are hidden only from the submenu list using `remove_submenu_page`. Their page callbacks, capabilities, and direct `admin.php?page=...` routes remain available.

## Dashboard categories
The dashboard contains collapsible shortcut groups:
1. Sales and contacts
2. Products and inventory
3. Finance and accounting
4. Reports and projects
5. Settings and integrations

Each shortcut is checked against its required capability before rendering. The WooCommerce shortcut is conditional on both WooCommerce and the WBSJ ACC WooCommerce integration class being available.

## UI
- Uses WordPress Dashicons.
- Responsive card grid (three columns, two on medium screens, one on narrow screens).
- Keyboard focus styling and collapsible `details` sections.
- No external fonts, scripts, or network dependencies.

## Data safety
This release changes only admin navigation and presentation. It does not alter the database schema, invoice records, product records, balances, stock, payment records, or WooCommerce synchronization state.
