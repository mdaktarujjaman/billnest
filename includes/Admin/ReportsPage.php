<?php

namespace BillNest\Admin;

use BillNest\DB\ReportRepository;
use BillNest\Services\SettingsService;

if (! defined('ABSPATH')) {
    exit;
}

class ReportsPage extends AdminPage
{

    private const LIMIT = 500;

    private ReportRepository $repository;
    private SettingsService $settings;

    public function get_slug(): string
    {
        return 'billnest-reports';
    }

    public function get_title(): string
    {
        return __('Reports', 'billnest');
    }

    public function render(): void
    {
        if (! current_user_can($this->get_capability())) {
            wp_die(esc_html__('You do not have permission to access this page.', 'billnest'));
        }

        $this->repository = new ReportRepository();
        $this->settings   = new SettingsService();

        $tabs = $this->tabs();
        $tab  = sanitize_key(wp_unslash($_GET['tab'] ?? 'sales'));

        if (! isset($tabs[$tab])) {
            $tab = 'sales';
        }

        $today = current_time('Y-m-d');
        $from  = $this->clean_date((string) wp_unslash($_GET['from'] ?? ''), current_time('Y-m-01'));
        $to    = $this->clean_date((string) wp_unslash($_GET['to'] ?? ''), $today);

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        echo '<div class="wrap">';
        echo '<h1>' . esc_html($this->get_title()) . '</h1>';

        echo '<h2 class="nav-tab-wrapper">';

        foreach ($tabs as $key => $label) {
            $url = add_query_arg(
                ['page' => $this->get_slug(), 'tab' => $key, 'from' => $from, 'to' => $to],
                admin_url('admin.php')
            );

            $class = $key === $tab ? 'nav-tab nav-tab-active' : 'nav-tab';

            echo '<a class="' . esc_attr($class) . '" href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
        }

        echo '</h2>';

        if (in_array($tab, ['sales', 'products', 'profit'], true)) {
            $this->render_date_filter($tab, $from, $to);
        }

        switch ($tab) {
            case 'products':
                $this->render_products($from, $to);
                break;
            case 'profit':
                $this->render_profit($from, $to);
                break;
            case 'stock':
                $this->render_stock();
                break;
            case 'due':
                $this->render_due();
                break;
            default:
                $this->render_sales($from, $to);
        }

        echo '</div>';
    }

    private function tabs(): array
    {
        return [
            'sales'    => __('Sales by day', 'billnest'),
            'products' => __('Sales by product', 'billnest'),
            'profit'   => __('Profit (estimate)', 'billnest'),
            'stock'    => __('Stock', 'billnest'),
            'due'      => __('Dues', 'billnest'),
        ];
    }

    private function clean_date(string $value, string $default): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        return $default;
    }

    private function money($amount): string
    {
        return $this->settings->format_amount((float) $amount);
    }

    private function qty($qty): string
    {
        return number_format_i18n((float) $qty, 2);
    }

    private function render_date_filter(string $tab, string $from, string $to): void
    {
        echo '<form method="get" style="margin:16px 0;">';
        echo '<input type="hidden" name="page" value="' . esc_attr($this->get_slug()) . '">';
        echo '<input type="hidden" name="tab" value="' . esc_attr($tab) . '">';
        echo '<label>' . esc_html__('From', 'billnest') . ' <input type="date" name="from" value="' . esc_attr($from) . '"></label> ';
        echo '<label>' . esc_html__('To', 'billnest') . ' <input type="date" name="to" value="' . esc_attr($to) . '"></label> ';
        echo '<button type="submit" class="button">' . esc_html__('Show', 'billnest') . '</button>';
        echo '</form>';
    }

    private function render_note(string $text): void
    {
        echo '<p class="description">' . esc_html($text) . '</p>';
    }

    private function render_sales(string $from, string $to): void
    {
        $rows = $this->repository->sales_by_day($from, $to);

        $this->render_note(__('Completed invoices only. Returns are not subtracted.', 'billnest'));

        if (empty($rows)) {
            echo '<p>' . esc_html__('No sales in this period.', 'billnest') . '</p>';
            return;
        }

        $sum = ['invoices' => 0, 'subtotal' => 0.0, 'discount' => 0.0, 'total' => 0.0, 'due' => 0.0];

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
        echo '<th>' . esc_html__('Date', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Invoices', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Subtotal', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Discount', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Total', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Due', 'billnest') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $sum['invoices'] += (int) $row->invoices;
            $sum['subtotal'] += (float) $row->subtotal;
            $sum['discount'] += (float) $row->discount;
            $sum['total']    += (float) $row->total;
            $sum['due']      += (float) $row->due;

            echo '<tr>';
            echo '<td>' . esc_html($row->invoice_date) . '</td>';
            echo '<td>' . esc_html((string) (int) $row->invoices) . '</td>';
            echo '<td>' . esc_html($this->money($row->subtotal)) . '</td>';
            echo '<td>' . esc_html($this->money($row->discount)) . '</td>';
            echo '<td>' . esc_html($this->money($row->total)) . '</td>';
            echo '<td>' . esc_html($this->money($row->due)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody><tfoot><tr>';
        echo '<th>' . esc_html__('Total', 'billnest') . '</th>';
        echo '<th>' . esc_html((string) $sum['invoices']) . '</th>';
        echo '<th>' . esc_html($this->money($sum['subtotal'])) . '</th>';
        echo '<th>' . esc_html($this->money($sum['discount'])) . '</th>';
        echo '<th>' . esc_html($this->money($sum['total'])) . '</th>';
        echo '<th>' . esc_html($this->money($sum['due'])) . '</th>';
        echo '</tr></tfoot></table>';
    }

    private function render_products(string $from, string $to): void
    {
        $rows = $this->repository->sales_by_product($from, $to, self::LIMIT);

        $this->render_note(__('Line totals of completed invoices, before the invoice-level discount. Returns are not subtracted.', 'billnest'));

        if (empty($rows)) {
            echo '<p>' . esc_html__('No sales in this period.', 'billnest') . '</p>';
            return;
        }

        $qty_sum = 0.0;
        $rev_sum = 0.0;

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
        echo '<th>' . esc_html__('Code', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Product', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Quantity sold', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Sales', 'billnest') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $qty_sum += (float) $row->qty;
            $rev_sum += (float) $row->revenue;

            echo '<tr>';
            echo '<td>' . esc_html($row->code) . '</td>';
            echo '<td>' . esc_html($row->name) . '</td>';
            echo '<td>' . esc_html($this->qty($row->qty)) . '</td>';
            echo '<td>' . esc_html($this->money($row->revenue)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody><tfoot><tr>';
        echo '<th colspan="2">' . esc_html__('Total', 'billnest') . '</th>';
        echo '<th>' . esc_html($this->qty($qty_sum)) . '</th>';
        echo '<th>' . esc_html($this->money($rev_sum)) . '</th>';
        echo '</tr></tfoot></table>';

        $this->render_limit_note(count($rows));
    }

    private function render_profit(string $from, string $to): void
    {
        $rows     = $this->repository->profit_by_product($from, $to, self::LIMIT);
        $discount = $this->repository->discount_total($from, $to);

        $this->render_note(__('Estimate only. The cost is each product\'s current purchase price (the latest purchase cost), not the price at the time of sale, so older sales can show a different profit than they really made. Returns are not subtracted.', 'billnest'));

        if (empty($rows)) {
            echo '<p>' . esc_html__('No sales in this period.', 'billnest') . '</p>';
            return;
        }

        $rev_sum  = 0.0;
        $cost_sum = 0.0;

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
        echo '<th>' . esc_html__('Code', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Product', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Quantity', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Sales', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Cost', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Profit', 'billnest') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $revenue = (float) $row->revenue;
            $cost    = (float) $row->cost;

            $rev_sum  += $revenue;
            $cost_sum += $cost;

            echo '<tr>';
            echo '<td>' . esc_html($row->code) . '</td>';
            echo '<td>' . esc_html($row->name) . '</td>';
            echo '<td>' . esc_html($this->qty($row->qty)) . '</td>';
            echo '<td>' . esc_html($this->money($revenue)) . '</td>';
            echo '<td>' . esc_html($this->money($cost)) . '</td>';
            echo '<td>' . esc_html($this->money($revenue - $cost)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody><tfoot><tr>';
        echo '<th colspan="3">' . esc_html__('Total', 'billnest') . '</th>';
        echo '<th>' . esc_html($this->money($rev_sum)) . '</th>';
        echo '<th>' . esc_html($this->money($cost_sum)) . '</th>';
        echo '<th>' . esc_html($this->money($rev_sum - $cost_sum)) . '</th>';
        echo '</tr></tfoot></table>';

        echo '<p><strong>' . esc_html__('Invoice discounts in this period:', 'billnest') . '</strong> ' . esc_html($this->money($discount)) . '<br>';
        echo '<strong>' . esc_html__('Estimated profit after discounts:', 'billnest') . '</strong> ' . esc_html($this->money($rev_sum - $cost_sum - $discount)) . '</p>';

        $this->render_limit_note(count($rows));
    }

    private function render_stock(): void
    {
        $low_only = ! empty($_GET['low']);
        $rows     = $this->repository->stock($low_only, self::LIMIT);

        $url = add_query_arg(
            ['page' => $this->get_slug(), 'tab' => 'stock', 'low' => $low_only ? null : 1],
            admin_url('admin.php')
        );

        echo '<p style="margin:16px 0;"><a class="button" href="' . esc_url($url) . '">';
        echo esc_html($low_only ? __('Show all products', 'billnest') : __('Show low stock only', 'billnest'));
        echo '</a></p>';

        $this->render_note(__('Stock value uses each product\'s current purchase price.', 'billnest'));

        if (empty($rows)) {
            echo '<p>' . esc_html__('No products to show.', 'billnest') . '</p>';
            return;
        }

        $cost_value = 0.0;
        $sale_value = 0.0;

        echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
        echo '<th>' . esc_html__('Code', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Product', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Stock', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Reorder level', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Value at cost', 'billnest') . '</th>';
        echo '<th>' . esc_html__('Value at sale price', 'billnest') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $stock = (float) $row->stock_qty;
            $cost  = $stock * (float) $row->purchase_price;
            $sale  = $stock * (float) $row->sale_price;
            $low   = $stock <= (float) $row->reorder_level;

            $cost_value += $cost;
            $sale_value += $sale;

            echo '<tr>';
            echo '<td>' . esc_html($row->code) . '</td>';
            echo '<td>' . esc_html($row->name) . '</td>';
            echo '<td' . ($low ? ' class="billnest-dash-low"' : '') . '>' . esc_html($this->qty($stock)) . '</td>';
            echo '<td>' . esc_html($this->qty($row->reorder_level)) . '</td>';
            echo '<td>' . esc_html($this->money($cost)) . '</td>';
            echo '<td>' . esc_html($this->money($sale)) . '</td>';
            echo '</tr>';
        }

        echo '</tbody><tfoot><tr>';
        echo '<th colspan="4">' . esc_html__('Total', 'billnest') . '</th>';
        echo '<th>' . esc_html($this->money($cost_value)) . '</th>';
        echo '<th>' . esc_html($this->money($sale_value)) . '</th>';
        echo '</tr></tfoot></table>';

        $this->render_limit_note(count($rows));
    }

    private function render_due(): void
    {
        $customers = $this->repository->customers_with_due(self::LIMIT);
        $suppliers = $this->repository->suppliers_with_payable(self::LIMIT);

        echo '<h2>' . esc_html__('Customers who owe you', 'billnest') . '</h2>';

        if (empty($customers)) {
            echo '<p>' . esc_html__('No customer owes anything.', 'billnest') . '</p>';
        } else {
            $total = 0.0;

            echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
            echo '<th>' . esc_html__('Customer', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Phone', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Due', 'billnest') . '</th>';
            echo '</tr></thead><tbody>';

            foreach ($customers as $row) {
                $total += (float) $row->current_due;

                echo '<tr>';
                echo '<td>' . esc_html($row->name) . '</td>';
                echo '<td>' . esc_html((string) $row->phone) . '</td>';
                echo '<td>' . esc_html($this->money($row->current_due)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody><tfoot><tr>';
            echo '<th colspan="2">' . esc_html__('Total', 'billnest') . '</th>';
            echo '<th>' . esc_html($this->money($total)) . '</th>';
            echo '</tr></tfoot></table>';
        }

        echo '<h2>' . esc_html__('Suppliers you owe', 'billnest') . '</h2>';

        if (empty($suppliers)) {
            echo '<p>' . esc_html__('You owe no supplier anything.', 'billnest') . '</p>';
        } else {
            $total = 0.0;

            echo '<table class="wp-list-table widefat fixed striped"><thead><tr>';
            echo '<th>' . esc_html__('Supplier', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Phone', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Payable', 'billnest') . '</th>';
            echo '</tr></thead><tbody>';

            foreach ($suppliers as $row) {
                $total += (float) $row->current_payable;

                echo '<tr>';
                echo '<td>' . esc_html($row->name) . '</td>';
                echo '<td>' . esc_html((string) $row->phone) . '</td>';
                echo '<td>' . esc_html($this->money($row->current_payable)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody><tfoot><tr>';
            echo '<th colspan="2">' . esc_html__('Total', 'billnest') . '</th>';
            echo '<th>' . esc_html($this->money($total)) . '</th>';
            echo '</tr></tfoot></table>';
        }
    }

    private function render_limit_note(int $shown): void
    {
        if ($shown >= self::LIMIT) {
            $this->render_note(
                sprintf(
                    /* translators: %d: row limit */
                    __('Showing the first %d rows. Narrow the dates to see the rest.', 'billnest'),
                    self::LIMIT
                )
            );
        }
    }
}