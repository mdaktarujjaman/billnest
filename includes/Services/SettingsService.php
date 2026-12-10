<?php

namespace BillNest\Services;

if (! defined('ABSPATH')) {
    exit;
}

class SettingsService
{

    private const OPTION = 'billnest_settings';

    public function defaults(): array
    {
        return [
            'business_name'            => get_bloginfo('name'),
            'business_phone'           => '',
            'business_address'         => '',
            'currency_symbol'          => '$',
            'currency_position'        => 'before',
            'allow_negative_stock'     => '0',
            'delete_data_on_uninstall' => '0',
        ];
    }

    public function all(): array
    {
        $saved = get_option(self::OPTION, []);

        return wp_parse_args(is_array($saved) ? $saved : [], $this->defaults());
    }

    public function get(string $key): string
    {
        $settings = $this->all();

        return (string) ($settings[$key] ?? '');
    }

    public function allow_negative_stock(): bool
    {
        return $this->get('allow_negative_stock') === '1';
    }

    public function delete_data_on_uninstall(): bool
    {
        return $this->get('delete_data_on_uninstall') === '1';
    }

    public function save(array $data): void
    {
        $position = $data['currency_position'] ?? 'before';

        $clean = [
            'business_name'            => sanitize_text_field($data['business_name'] ?? ''),
            'business_phone'           => sanitize_text_field($data['business_phone'] ?? ''),
            'business_address'         => sanitize_textarea_field($data['business_address'] ?? ''),
            'currency_symbol'          => sanitize_text_field($data['currency_symbol'] ?? ''),
            'currency_position'        => in_array($position, ['before', 'after'], true) ? $position : 'before',
            'allow_negative_stock'     => ! empty($data['allow_negative_stock']) ? '1' : '0',
            'delete_data_on_uninstall' => ! empty($data['delete_data_on_uninstall']) ? '1' : '0',
        ];

        update_option(self::OPTION, $clean);
    }

    public function format_amount(float $amount): string
    {
        $settings  = $this->all();
        $formatted = number_format($amount, 2);

        if ($settings['currency_position'] === 'after') {
            return $formatted . $settings['currency_symbol'];
        }

        return $settings['currency_symbol'] . $formatted;
    }
}