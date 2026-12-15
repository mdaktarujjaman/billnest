<?php

namespace BillNest\DB;

if (! defined('ABSPATH')) {
    exit;
}

class ReportRepository
{

    private string $invoices;
    private string $items;
    private string $products;
    private string $customers;
    private string $suppliers;

    public function __construct()
    {
        global $wpdb;
        $this->invoices  = $wpdb->prefix . 'billnest_invoices';
        $this->items     = $wpdb->prefix . 'billnest_invoice_items';
        $this->products  = $wpdb->prefix . 'billnest_products';
        $this->customers = $wpdb->prefix . 'billnest_customers';
        $this->suppliers = $wpdb->prefix . 'billnest_suppliers';
    }

    public function sales_by_day(string $from, string $to): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT invoice_date,
                        COUNT(*) AS invoices,
                        COALESCE(SUM(subtotal), 0) AS subtotal,
                        COALESCE(SUM(discount_amount), 0) AS discount,
                        COALESCE(SUM(total), 0) AS total,
                        COALESCE(SUM(due_amount), 0) AS due
                 FROM {$this->invoices}
                 WHERE status = 'completed' AND invoice_date BETWEEN %s AND %s
                 GROUP BY invoice_date
                 ORDER BY invoice_date DESC",
                $from,
                $to
            )
        );
    }

    public function sales_by_product(string $from, string $to, int $limit): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.code, p.name,
                        COALESCE(SUM(ii.qty), 0) AS qty,
                        COALESCE(SUM(ii.total), 0) AS revenue
                 FROM {$this->items} ii
                 INNER JOIN {$this->invoices} i ON i.id = ii.invoice_id
                 INNER JOIN {$this->products} p ON p.id = ii.product_id
                 WHERE i.status = 'completed' AND i.invoice_date BETWEEN %s AND %s
                 GROUP BY p.id, p.code, p.name
                 ORDER BY revenue DESC
                 LIMIT %d",
                $from,
                $to,
                $limit
            )
        );
    }

    public function profit_by_product(string $from, string $to, int $limit): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT p.code, p.name,
                        COALESCE(SUM(ii.qty), 0) AS qty,
                        COALESCE(SUM(ii.total), 0) AS revenue,
                        COALESCE(SUM(ii.qty * p.purchase_price), 0) AS cost
                 FROM {$this->items} ii
                 INNER JOIN {$this->invoices} i ON i.id = ii.invoice_id
                 INNER JOIN {$this->products} p ON p.id = ii.product_id
                 WHERE i.status = 'completed' AND i.invoice_date BETWEEN %s AND %s
                 GROUP BY p.id, p.code, p.name
                 ORDER BY (COALESCE(SUM(ii.total), 0) - COALESCE(SUM(ii.qty * p.purchase_price), 0)) DESC
                 LIMIT %d",
                $from,
                $to,
                $limit
            )
        );
    }

    public function discount_total(string $from, string $to): float
    {
        global $wpdb;

        return (float) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(discount_amount), 0)
                 FROM {$this->invoices}
                 WHERE status = 'completed' AND invoice_date BETWEEN %s AND %s",
                $from,
                $to
            )
        );
    }

    public function stock(bool $low_only, int $limit): array
    {
        global $wpdb;

        $where = $low_only ? 'AND stock_qty <= reorder_level' : '';

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT code, name, stock_qty, reorder_level, purchase_price, sale_price
                 FROM {$this->products}
                 WHERE status = 'active' $where
                 ORDER BY name ASC
                 LIMIT %d",
                $limit
            )
        );
    }

    public function customers_with_due(int $limit): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT name, phone, current_due
                 FROM {$this->customers}
                 WHERE status = 'active' AND current_due > 0
                 ORDER BY current_due DESC
                 LIMIT %d",
                $limit
            )
        );
    }

    public function suppliers_with_payable(int $limit): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT name, phone, current_payable
                 FROM {$this->suppliers}
                 WHERE status = 'active' AND current_payable > 0
                 ORDER BY current_payable DESC
                 LIMIT %d",
                $limit
            )
        );
    }
}