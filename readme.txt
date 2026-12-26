=== BillNest ===
Contributors: itzone360
Tags: pos, invoicing, inventory, point of sale, accounting
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Point of sale, invoicing, inventory and basic accounting for small shops and service businesses. Standalone, no outside service needed.

== Description ==

BillNest turns WordPress into a small business back office. Sell at the counter, keep stock honest, track what customers owe and what you owe suppliers, and see your cash in and out in one place. Everything runs inside your own site and your own database tables, with no external service and no account to create.

**Selling**

* Point of sale with product search by code, name or model, and customer search by name, phone or email
* Flat and percent discounts, with the limits enforced on the server
* Split payments across cash, card, bKash, Nagad and Rocket, with a reference for card and mobile payments
* Automatic discount rules for online payment methods
* Live stock warning, and an option to allow or block selling more than the available stock
* Printable invoices, a sales list with filters and a summary line

**Returns and dues**

* Whole-invoice and item-wise returns with restock, due adjustment and refund on the original payment method
* Customer due collection, settled against the oldest open invoices first

**Stock and purchasing**

* Products with categories, purchase and sale price, reorder level and a low-stock badge
* Every stock change is recorded in an append-only stock log
* Suppliers with an opening balance, purchase entry with split payments, and paying suppliers oldest purchase first
* Purchase list with filters and a printable detail page

**Money, dashboard and reports**

* Cashbook with automatic entries and manual entries. Only cash goes into the cashbook, card and mobile payments stay in their own payment records
* Dashboard with sales for today and this month, customer due, supplier payable, cash balance, a 30-day sales chart and a low stock list
* Reports for sales by day, sales by product, an estimated profit, stock value and dues
* Every multi-step operation (sale, return, collection, purchase, supplier payment) is saved all together or not at all

**People**

* A BillNest Cashier role that can sell, look at and print invoices, collect dues and add or edit customers. Returns, deleting customers, purchasing, reports and settings stay with administrators

**Good to know**

* The profit report is an estimate. It uses each product's current purchase price, the latest purchase cost, not the cost at the time of the sale, and returns are not subtracted from the sales figures
* There is no purchase return, invoice edit, PDF invoice or REST API in this version. To get a PDF of an invoice, use Print and choose Save as PDF in your browser
* The point of sale loads your active products and customers into the page, which suits a few thousand records

**Third-party code**

* Chart.js 4.4.7 (MIT license) is bundled as a local file for the Dashboard chart. Nothing is loaded from an outside server

== Installation ==

1. Upload the `billnest` folder to `/wp-content/plugins/`, or install the zip from Plugins, Add New.
2. Activate BillNest from the Plugins screen. The tables are created on activation.
3. Open BillNest, Settings and enter your business name, phone, address and currency.
4. Add categories and products, then open New Sale.

If you change the plugin files by hand and need the tables rebuilt, deactivate and activate the plugin again.

== Frequently Asked Questions ==

= Does it need WooCommerce? =

No. BillNest is standalone and uses its own tables.

= Can I sell more than the stock I have? =

Only if you turn on "Allow selling more than the available stock" in Settings. It is off by default, and the server checks the stock again when the sale is saved.

= What happens to my data if I delete the plugin? =

Nothing is removed by default. If you want everything removed, tick "Delete all BillNest data when the plugin is deleted" in Settings first. That permanently deletes every BillNest table, the settings and the cashier role, and it cannot be undone.

= Which currency does it use? =

Any. Set the symbol and its position (before or after the amount) in Settings.

= Does card or mobile money get paid back automatically on a return? =

No. The refund is recorded, but the money must be paid back outside the software. Only the cash part of a refund touches the cashbook.

= Who can use it? =

Administrators can use everything. Other people can be given the BillNest Cashier role, which opens only New Sale, Sales List, Due Collection and Customers. A cashier cannot process a return, delete a customer, set an opening balance or open the other pages.

= Can I get a PDF of an invoice? =

Not as a separate feature yet. Open the invoice in Sales List, press Print and choose Save as PDF in your browser.

= Why is the profit report called an estimate? =

The cost of a product is its current purchase price, which is the latest price you bought it at. If your buying price changed after a sale, the profit shown for that sale can differ from what you really made.

== Changelog ==

= 1.0.0 =
* First release: point of sale, invoices, sales list, whole-invoice and item-wise returns, due collection, cashbook, suppliers, purchases, supplier payments, discount rules, dashboard, reports, a cashier role and settings.

== Upgrade Notice ==

= 1.0.0 =
First release.