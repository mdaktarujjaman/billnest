<?php

namespace BillNest\Admin;

use BillNest\DB\CashbookRepository;
use BillNest\DB\DashboardRepository;
use BillNest\Services\SettingsService;

if (! defined('ABSPATH')) {
    exit;
}

class DashboardPage extends AdminPage
{

    private const CHART_DAYS = 30;

    public function get_slug(): string
    {
        return 'billnest-dashboard';
    }

    public function get_title(): string
    {
        return __('Dashboard', 'billnest');
    }

    public function enqueue_assets(): void
    {
        wp_enqueue_style(
            'billnest-dashboard',
            BILLNEST_PLUGIN_URL . 'assets/admin/css/dashboard.css',
            [],
            $this->dashboard_asset_version('assets/admin/css/dashboard.css')
        );

        wp_enqueue_script(
            'billnest-chartjs',
            BILLNEST_PLUGIN_URL . 'assets/admin/js/chart.umd.min.js',
            [],
            '4.4.7',
            true
        );

        wp_enqueue_script(
            'billnest-dashboard',
            BILLNEST_PLUGIN_URL . 'assets/admin/js/dashboard.js',
            ['billnest-chartjs'],
            $this->dashboard_asset_version('assets/admin/js/dashboard.js'),
            true
        );
    }

    public function render(): void
    {
        if (! current_user_can($this->get_capability())) {
            wp_die(esc_html__('You do not have permission to access this page.', 'billnest'));
        }

        $repository = new DashboardRepository();
        $settings   = new SettingsService();
        $cash       = (new CashbookRepository())->get_balance();

        $today       = current_time('Y-m-d');
        $month_start = current_time('Y-m-01');

        $today_sales = $repository->sales_between($today, $today);
        $month_sales = $repository->sales_between($month_start, $today);
        $series      = $this->build_series($repository, $today);
        $low_stock   = $repository->low_stock(10);
        $low_count   = $repository->low_stock_count();

        echo '<div class="wrap">';
        echo '<h1>' . esc_html($this->get_title()) . '</h1>';

        echo '<div class="billnest-dash-cards">';

        $this->render_card(
            __('Today\'s sales', 'billnest'),
            $settings->format_amount($today_sales['total']),
            sprintf(
                /* translators: %d: number of invoices */
                _n('%d invoice', '%d invoices', $today_sales['count'], 'billnest'),
                $today_sales['count']
            )
        );

        $this->render_card(
            __('This month\'s sales', 'billnest'),
            $settings->format_amount($month_sales['total']),
            sprintf(
                /* translators: %d: number of invoices */
                _n('%d invoice', '%d invoices', $month_sales['count'], 'billnest'),
                $month_sales['count']
            )
        );

        $this->render_card(
            __('Customer due', 'billnest'),
            $settings->format_amount($repository->total_customer_due()),
            __('Owed to you', 'billnest')
        );

        $this->render_card(
            __('Supplier payable', 'billnest'),
            $settings->format_amount($repository->total_supplier_payable()),
            __('You owe', 'billnest')
        );

        $this->render_card(
            __('Cash balance', 'billnest'),
            $settings->format_amount((float) ($cash['balance'] ?? 0)),
            __('Cashbook in minus out', 'billnest')
        );

        echo '</div>';

        echo '<p class="description">' . esc_html__('Sales figures count completed invoices only and do not subtract returns.', 'billnest') . '</p>';

        echo '<div class="billnest-dash-panel">';
        echo '<h2>' . esc_html(
            sprintf(
                /* translators: %d: number of days */
                __('Sales, last %d days', 'billnest'),
                self::CHART_DAYS
            )
        ) . '</h2>';
        echo '<div class="billnest-dash-chart">';
        echo '<canvas id="billnest-sales-chart" data-points="' . esc_attr(wp_json_encode($series)) . '"></canvas>';
        echo '</div>';
        echo '</div>';

        echo '<div class="billnest-dash-panel">';
        echo '<h2>' . esc_html__('Low stock', 'billnest') . '</h2>';

        if (empty($low_stock)) {
            echo '<p>' . esc_html__('No product is at or below its reorder level.', 'billnest') . '</p>';
        } else {
            echo '<table class="wp-list-table widefat fixed striped">';
            echo '<thead><tr>';
            echo '<th>' . esc_html__('Code', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Product', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Stock', 'billnest') . '</th>';
            echo '<th>' . esc_html__('Reorder level', 'billnest') . '</th>';
            echo '</tr></thead><tbody>';

            foreach ($low_stock as $row) {
                echo '<tr>';
                echo '<td>' . esc_html($row->code) . '</td>';
                echo '<td>' . esc_html($row->name) . '</td>';
                echo '<td class="billnest-dash-low">' . esc_html(number_format_i18n((float) $row->stock_qty, 2)) . '</td>';
                echo '<td>' . esc_html(number_format_i18n((float) $row->reorder_level, 2)) . '</td>';
                echo '</tr>';
            }

            echo '</tbody></table>';

            if ($low_count > count($low_stock)) {
                echo '<p class="description">' . esc_html(
                    sprintf(
                        /* translators: 1: shown count, 2: total count */
                        __('Showing %1$d of %2$d products.', 'billnest'),
                        count($low_stock),
                        $low_count
                    )
                ) . '</p>';
            }
        }

        echo '</div>';
        echo '</div>';
    }

    private function render_card(string $label, string $value, string $note): void
    {
        echo '<div class="billnest-dash-card">';
        echo '<span>' . esc_html($label) . '</span>';
        echo '<strong>' . esc_html($value) . '</strong>';
        echo '<small>' . esc_html($note) . '</small>';
        echo '</div>';
    }

    private function build_series(DashboardRepository $repository, string $today): array
    {
        $end   = new \DateTimeImmutable($today, wp_timezone());
        $start = $end->modify('-' . (self::CHART_DAYS - 1) . ' days');

        $sales = $repository->daily_sales($start->format('Y-m-d'), $end->format('Y-m-d'));

        $labels = [];
        $values = [];

        for ($i = 0; $i < self::CHART_DAYS; $i++) {
            $day = $start->modify('+' . $i . ' days');
            $key = $day->format('Y-m-d');

            $labels[] = $day->format('d M');
            $values[] = round((float) ($sales[$key] ?? 0), 2);
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'label'  => __('Sales', 'billnest'),
        ];
    }

    private function dashboard_asset_version(string $relative_path): string
    {
        $file = BILLNEST_PLUGIN_DIR . $relative_path;

        return file_exists($file) ? (string) filemtime($file) : BILLNEST_VERSION;
    }
}