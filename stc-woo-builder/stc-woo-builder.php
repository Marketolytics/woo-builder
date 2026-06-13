<?php
/**
 * Plugin Name:       Ganexa WooCommerce Builder
 * Plugin URI:        https://ganexa.example.com/stc-woo-builder
 * Description:       A complete WooCommerce visual builder for Elementor. Design product grids, carousels, categories, search, filters, quick views and a powerful enquiry system — no template editing required.
 * Version:           1.0.0
 * Author:            Ganexa
 * Author URI:        https://ganexa.example.com
 * Text Domain:       stc-woo-builder
 * Domain Path:       /languages
 * Requires at least: 6.8
 * Requires PHP:      8.1
 * WC requires at least: 10.0
 * WC tested up to:   10.9
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * Plugin constants.
 * ---------------------------------------------------------------------- */
define( 'STCWB_VERSION', '1.0.0' );
define( 'STCWB_PLUGIN_FILE', __FILE__ );
define( 'STCWB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'STCWB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'STCWB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'STCWB_ASSETS_URL', STCWB_PLUGIN_URL . 'assets/' );
define( 'STCWB_INCLUDES_DIR', STCWB_PLUGIN_DIR . 'includes/' );
define( 'STCWB_TEXT_DOMAIN', 'stc-woo-builder' );

// Minimum environment requirements.
define( 'STCWB_MIN_PHP', '8.1' );
define( 'STCWB_MIN_WP', '6.8' );
define( 'STCWB_MIN_WC', '10.0' );
define( 'STCWB_MIN_ELEMENTOR', '3.5.0' );

/* -------------------------------------------------------------------------
 * PSR-4-ish autoloader for the STCWB namespace.
 *
 * Class STCWB\Admin\Settings  ->  includes/admin/class-settings.php
 * ---------------------------------------------------------------------- */
spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'STCWB\\';

		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}

		$relative = substr( $class, strlen( $prefix ) );
		$relative = str_replace( '\\', '/', $relative );

		// Split into path segments to lowercase the directory parts.
		$segments  = explode( '/', $relative );
		$file_name = array_pop( $segments );

		// Convert directory segments to lowercase.
		$segments = array_map( 'strtolower', $segments );

		// Build the "class-foo-bar.php" filename from "Foo_Bar".
		$file_name = 'class-' . str_replace( '_', '-', strtolower( $file_name ) ) . '.php';

		$path = STCWB_INCLUDES_DIR . ( $segments ? implode( '/', $segments ) . '/' : '' ) . $file_name;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

/* -------------------------------------------------------------------------
 * Declare HPOS (High Performance Order Storage) compatibility.
 * ---------------------------------------------------------------------- */
add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				STCWB_PLUGIN_FILE,
				true
			);
		}
	}
);

/* -------------------------------------------------------------------------
 * Activation / Deactivation / Uninstall hooks.
 * ---------------------------------------------------------------------- */
register_activation_hook( STCWB_PLUGIN_FILE, array( \STCWB\Core\Activator::class, 'activate' ) );
register_deactivation_hook( STCWB_PLUGIN_FILE, array( \STCWB\Core\Activator::class, 'deactivate' ) );

/* -------------------------------------------------------------------------
 * Bootstrap the plugin once all plugins are loaded.
 * ---------------------------------------------------------------------- */
add_action(
	'plugins_loaded',
	static function (): void {
		\STCWB\Core\Plugin::instance()->run();
	},
	20
);

/**
 * Convenience accessor for the main plugin instance.
 *
 * @return \STCWB\Core\Plugin
 */
function stcwb(): \STCWB\Core\Plugin {
	return \STCWB\Core\Plugin::instance();
}
