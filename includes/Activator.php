<?php

namespace BillNest;

if (! defined('ABSPATH')) {
    exit;
}

// This class handles the activation of the plugin, including creating necessary database tables and setting up initial options.
class Activator
{

    public static function activate()
    {
        self::create_tables();
        self::add_capabilities();
        update_option('billnest_db_version', BILLNEST_DB_VERSION);
        flush_rewrite_rules();
    }

    private static function add_capabilities()
    {
        $admin_role = get_role('administrator');
        if ($admin_role) {
            $admin_role->add_cap('manage_billnest');
            $admin_role->add_cap('billnest_cashier');
        }

        if (! get_role('billnest_cashier')) {
            add_role(
                'billnest_cashier',
                __('BillNest Cashier', 'billnest'),
                [
                    'read'             => true,
                    'billnest_cashier' => true,
                ]
            );
        }
    }

    private static function create_tables()
    {
        global $wpdb;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();

        self::create_categories_table($charset_collate);
        self::create_products_table($charset_collate);
        self::create_customers_table($charset_collate);
        self::create_counters_table($charset_collate);
        self::create_invoices_table($charset_collate);
        self::create_invoice_items_table($charset_collate);
        self::create_stock_log_table($charset_collate);
        self::create_cashbook_table($charset_collate);
        self::create_payments_table($charset_collate);
        self::create_invoice_payments_table($charset_collate);
        self::create_discount_rules_table($charset_collate);
        self::create_invoice_returns_table($charset_collate);
        self::create_invoice_return_items_table($charset_collate);
        self::create_suppliers_table($charset_collate);
        self::create_purchases_table($charset_collate);
        self::create_purchase_items_table($charset_collate);
        self::create_purchase_payments_table($charset_collate);
        self::create_supplier_payments_table($charset_collate);
    }

    private static function create_customers_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_customers';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        email VARCHAR(255) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
        current_due DECIMAL(12,2) NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY phone (phone),
        KEY status (status)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Create the categories table with the specified schema
    private static function create_categories_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_categories';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        parent_id BIGINT UNSIGNED DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY parent_id (parent_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Create the products table with the specified schema
    private static function create_products_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_products';

        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            category_id BIGINT UNSIGNED DEFAULT NULL,
            model VARCHAR(100) DEFAULT NULL,
            unit VARCHAR(20) DEFAULT NULL,
            purchase_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            sale_price DECIMAL(12,2) NOT NULL DEFAULT 0,
            stock_qty DECIMAL(12,2) NOT NULL DEFAULT 0,
            reorder_level DECIMAL(12,2) NOT NULL DEFAULT 0,
            image_url VARCHAR(500) DEFAULT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY code (code),
            KEY category_id (category_id),
            KEY status (status)
        ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private static function create_counters_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_counters';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        counter_key VARCHAR(50) NOT NULL,
        current_value BIGINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY  (id),
        UNIQUE KEY counter_key (counter_key)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);

        if (! $wpdb->get_var($wpdb->prepare("SELECT id FROM $table_name WHERE counter_key = %s", 'invoice'))) {
            $wpdb->insert($table_name, ['counter_key' => 'invoice', 'current_value' => 0]);
        }
    }

    private static function create_invoices_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_invoices';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        invoice_no VARCHAR(50) NOT NULL,
        customer_id BIGINT UNSIGNED DEFAULT NULL,
        invoice_date DATE NOT NULL,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
        discount_type VARCHAR(10) DEFAULT NULL,
        discount_value DECIMAL(12,2) NOT NULL DEFAULT 0,
        discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        discount_rule_id BIGINT UNSIGNED DEFAULT NULL,
        total DECIMAL(12,2) NOT NULL DEFAULT 0,
        received_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        due_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        remarks TEXT DEFAULT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'completed',
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY invoice_no (invoice_no),
        KEY customer_id (customer_id),
        KEY status (status)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private static function create_invoice_items_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_invoice_items';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        invoice_id BIGINT UNSIGNED NOT NULL,
        product_id BIGINT UNSIGNED NOT NULL,
        qty DECIMAL(12,2) NOT NULL,
        unit_price DECIMAL(12,2) NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        PRIMARY KEY  (id),
        KEY invoice_id (invoice_id),
        KEY product_id (product_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private static function create_stock_log_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_stock_log';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        product_id BIGINT UNSIGNED NOT NULL,
        change_qty DECIMAL(12,2) NOT NULL,
        type VARCHAR(20) NOT NULL,
        ref_id BIGINT UNSIGNED DEFAULT NULL,
        ref_type VARCHAR(20) DEFAULT NULL,
        balance_after DECIMAL(12,2) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY product_id (product_id),
        KEY ref (ref_id, ref_type)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    private static function create_cashbook_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_cashbook';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        type VARCHAR(10) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        source VARCHAR(20) NOT NULL,
        ref_id BIGINT UNSIGNED DEFAULT NULL,
        remarks TEXT DEFAULT NULL,
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY type (type),
        KEY source (source)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Create the payments table with the specified schema
    private static function create_payments_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_payments';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        customer_id BIGINT UNSIGNED NOT NULL,
        invoice_id BIGINT UNSIGNED DEFAULT NULL,
        amount DECIMAL(12,2) NOT NULL,
        payment_date DATE NOT NULL,
        method VARCHAR(30) NOT NULL DEFAULT 'cash',
        remarks TEXT DEFAULT NULL,
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY customer_id (customer_id),
        KEY invoice_id (invoice_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Create the invoice payments table with the specified schema
    private static function create_invoice_payments_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_invoice_payments';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        invoice_id BIGINT UNSIGNED NOT NULL,
        method VARCHAR(30) NOT NULL DEFAULT 'cash',
        amount DECIMAL(12,2) NOT NULL,
        reference VARCHAR(100) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY invoice_id (invoice_id),
        KEY method (method)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Create the discount rules table with the specified schema
    private static function create_discount_rules_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_discount_rules';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        method VARCHAR(30) NOT NULL,
        type VARCHAR(10) NOT NULL DEFAULT 'percent',
        value DECIMAL(12,2) NOT NULL DEFAULT 0,
        max_discount DECIMAL(12,2) DEFAULT NULL,
        min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
        start_date DATE NOT NULL,
        end_date DATE NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY method_status (method, status),
        KEY dates (start_date, end_date)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per return event (full or partial) on an invoice
    private static function create_invoice_returns_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_invoice_returns';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        invoice_id BIGINT UNSIGNED NOT NULL,
        items_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        discount_share DECIMAL(12,2) NOT NULL DEFAULT 0,
        return_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        due_reduced DECIMAL(12,2) NOT NULL DEFAULT 0,
        refund_total DECIMAL(12,2) NOT NULL DEFAULT 0,
        remarks TEXT DEFAULT NULL,
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY invoice_id (invoice_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per returned line, pointing at the original invoice item
    private static function create_invoice_return_items_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_invoice_return_items';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        return_id BIGINT UNSIGNED NOT NULL,
        invoice_item_id BIGINT UNSIGNED NOT NULL,
        product_id BIGINT UNSIGNED NOT NULL,
        qty DECIMAL(12,2) NOT NULL,
        unit_price DECIMAL(12,2) NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        PRIMARY KEY  (id),
        KEY return_id (return_id),
        KEY invoice_item_id (invoice_item_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // Suppliers, with the balance still owed to each of them
    private static function create_suppliers_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_suppliers';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        phone VARCHAR(30) DEFAULT NULL,
        email VARCHAR(255) DEFAULT NULL,
        address TEXT DEFAULT NULL,
        opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
        current_payable DECIMAL(12,2) NOT NULL DEFAULT 0,
        status VARCHAR(20) NOT NULL DEFAULT 'active',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY phone (phone),
        KEY status (status)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per purchase from a supplier
    private static function create_purchases_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_purchases';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        purchase_no VARCHAR(50) NOT NULL,
        supplier_id BIGINT UNSIGNED DEFAULT NULL,
        purchase_date DATE NOT NULL,
        subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
        total DECIMAL(12,2) NOT NULL DEFAULT 0,
        paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        due_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
        remarks TEXT DEFAULT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'completed',
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY purchase_no (purchase_no),
        KEY supplier_id (supplier_id),
        KEY status (status)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per purchased line
    private static function create_purchase_items_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_purchase_items';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        purchase_id BIGINT UNSIGNED NOT NULL,
        product_id BIGINT UNSIGNED NOT NULL,
        qty DECIMAL(12,2) NOT NULL,
        unit_cost DECIMAL(12,2) NOT NULL,
        total DECIMAL(12,2) NOT NULL,
        PRIMARY KEY  (id),
        KEY purchase_id (purchase_id),
        KEY product_id (product_id)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per payment made to a supplier for a purchase
    private static function create_purchase_payments_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_purchase_payments';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        purchase_id BIGINT UNSIGNED NOT NULL,
        supplier_payment_id BIGINT UNSIGNED DEFAULT NULL,
        method VARCHAR(30) NOT NULL DEFAULT 'cash',
        amount DECIMAL(12,2) NOT NULL,
        reference VARCHAR(100) DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY purchase_id (purchase_id),
        KEY supplier_payment_id (supplier_payment_id),
        KEY method (method)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }

    // One row per payment made to a supplier against what we owe them
    private static function create_supplier_payments_table($charset_collate)
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'billnest_supplier_payments';

        $sql = "CREATE TABLE $table_name (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        supplier_id BIGINT UNSIGNED NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        method VARCHAR(30) NOT NULL DEFAULT 'cash',
        reference VARCHAR(100) DEFAULT NULL,
        remarks TEXT DEFAULT NULL,
        payment_date DATE NOT NULL,
        created_by BIGINT UNSIGNED DEFAULT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        KEY supplier_id (supplier_id),
        KEY method (method)
    ) $charset_collate ENGINE=InnoDB;";

        dbDelta($sql);
    }
}
