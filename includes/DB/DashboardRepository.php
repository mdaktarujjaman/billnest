<?php

namespace BillNest\DB;

if (! defined('ABSPATH')) {
    exit;
}

class DashboardRepository
{

    private string $invoices;
    private string $customers;
    private string $suppliers;
    private string $products;

    public function __construct()
    {
        global $wpdb;
        $this->invoices  = $wpdb->prefix . 'billnest_invoices';
        $this->customers = $wpdb->prefix . 'billnest_customers';
        $this->suppliers = $wpdb->prefix . 'billnest_suppliers';
        $this->products  = $wpdb->prefix . 'billnest_products';
    }

    public function sales_between(string $from, string $to): array
    {
        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(total), 0) AS total, COUNT(*) AS cnt
                 FROM {$this->invoices}
                 WHERE status = 'completed' AND invoice_date BETWEEN %s AND %s",
                $from,
                $to
            ),
            ARRAY_A
        );

        return [
            'total' => (float) ($row['total'] ?? 0),
            'count' => (int) ($row['cnt'] ?? 0),
        ];
    }

    public function daily_sales(string $from, string $to): array
    {
        global $wpdb;

        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT invoice_date, COALESCE(SUM(total), 0) AS total
                 FROM {$this->invoices}
                 WHERE status = 'completed' AND invoice_date BETWEEN %s AND %s
                 GROUP BY invoice_date",
                $from,
                $to
            )
        );

        $result = [];

        foreach ((array) $rows as $row) {
            $result[(string) $row->invoice_date] = (float) $row->total;
        }

        return $result;
    }

    public function total_customer_due(): float
    {
        global $wpdb;

        return (float) $wpdb->get_var(
            "SELECT COALESCE(SUM(current_due), 0) FROM {$this->customers} WHERE status = 'active'"
        );
    }

    public function total_supplier_payable(): float
    {
        global $wpdb;

        return (float) $wpdb->get_var(
            "SELECT COALESCE(SUM(current_payable), 0) FROM {$this->suppliers} WHERE status = 'active'"
        );
    }

    public function low_stock_count(): int
    {
        global $wpdb;

        return (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->products} WHERE status = 'active' AND stock_qty <= reorder_level"
        );
    }

    public function low_stock(int $limit = 10): array
    {
        global $wpdb;

        return (array) $wpdb->get_results(
            $wpdb->prepare(
                "SELECT code, name, stock_qty, reorder_level
                 FROM {$this->products}
                 WHERE status = 'active' AND stock_qty <= reorder_level
                 ORDER BY (stock_qty - reorder_level) ASC, name ASC
                 LIMIT %d",
                $limit
            )
        );
    }
}