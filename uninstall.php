<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Nothing is removed unless "Delete all BillNest data when the plugin is deleted" was ticked in Settings.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$billnest_settings = get_option( 'billnest_settings', array() );

if ( ! is_array( $billnest_settings ) || '1' !== (string) ( $billnest_settings['delete_data_on_uninstall'] ?? '0' ) ) {
	return;
}

global $wpdb;

$billnest_tables = array(
	'products',
	'categories',
	'customers',
	'counters',
	'invoices',
	'invoice_items',
	'invoice_payments',
	'invoice_returns',
	'invoice_return_items',
	'discount_rules',
	'suppliers',
	'purchases',
	'purchase_items',
	'purchase_payments',
	'supplier_payments',
	'stock_log',
	'cashbook',
	'payments',
);

foreach ( $billnest_tables as $billnest_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $wpdb->prefix . 'billnest_' . $billnest_table ) . '`' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

delete_option( 'billnest_settings' );
delete_option( 'billnest_db_version' );

foreach ( wp_roles()->role_objects as $billnest_role ) {
	$billnest_role->remove_cap( 'manage_billnest' );
	$billnest_role->remove_cap( 'billnest_cashier' );
}

remove_role( 'billnest_cashier' );