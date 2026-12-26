<?php
/**
 * Plugin Name:       BillNest
 * Plugin URI:        https://itzone360.net/billnest
 * Description:       Universal POS, invoicing, inventory & basic accounting for WordPress. Standalone, self-contained, no external ERP dependency.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            ITzone360 / Md Aktarujjaman
 * Author URI:        https://itzone360.net
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       billnest
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BILLNEST_VERSION', '1.0.0' );
define( 'BILLNEST_PLUGIN_FILE', __FILE__ );
define( 'BILLNEST_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BILLNEST_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'BILLNEST_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'BILLNEST_DB_VERSION', '1.0.1' );

if ( ! file_exists( BILLNEST_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'BillNest could not start because its vendor folder is missing. Run "composer install --no-dev" in the plugin folder or reinstall the plugin.', 'billnest' );
			echo '</p></div>';
		}
	);
	return;
}

require BILLNEST_PLUGIN_DIR . 'vendor/autoload.php';

register_activation_hook( __FILE__, 'billnest_activate' );
register_deactivation_hook( __FILE__, 'billnest_deactivate' );

function billnest_activate() {
	\BillNest\Activator::activate();
}

function billnest_deactivate() {
	\BillNest\Deactivator::deactivate();
}

add_action( 'init', 'billnest_load_textdomain' );

function billnest_load_textdomain() {
	load_plugin_textdomain( 'billnest', false, dirname( BILLNEST_PLUGIN_BASENAME ) . '/languages' );
}

add_action( 'plugins_loaded', 'billnest_maybe_upgrade', 5 );

function billnest_maybe_upgrade() {
	if ( version_compare( (string) get_option( 'billnest_db_version', '0' ), BILLNEST_DB_VERSION, '>=' ) ) {
		return;
	}

	\BillNest\Activator::activate();
}

add_action( 'plugins_loaded', 'billnest_init' );

function billnest_init() {
	$loader = new \BillNest\Loader();
	$loader->register( new \BillNest\Modules\AdminModule() );
	$loader->run();
}