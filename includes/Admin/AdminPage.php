<?php
namespace BillNest\Admin;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class AdminPage {

    public const ADMIN_CAPABILITY   = 'manage_billnest';
    public const CASHIER_CAPABILITY = 'billnest_cashier';

    private const CASHIER_PAGES = [
        PosPage::class,
        SalesListPage::class,
        DueCollectionPage::class,
        CustomersPage::class,
    ];

    abstract public function get_slug(): string;
    abstract public function get_title(): string;
    abstract public function render(): void;

    public function get_capability(): string {
        return in_array( static::class, self::CASHIER_PAGES, true )
            ? self::CASHIER_CAPABILITY
            : self::ADMIN_CAPABILITY;
    }

    public function enqueue_assets(): void {}
}