<?php
/**
 * Main plugin orchestrator (singleton).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

use STCWB\Admin\Admin;
use STCWB\Ajax\Ajax_Handler;
use STCWB\Database\Schema;
use STCWB\Frontend\Assets;
use STCWB\Frontend\Frontend;
use STCWB\Integrations\Elementor_Integration;
use STCWB\Integrations\Woo_Integration;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstraps every subsystem of the plugin.
 */
final class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Whether the environment passed compatibility checks.
	 *
	 * @var bool
	 */
	private bool $compatible = true;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Kick off the plugin.
	 *
	 * @return void
	 */
	public function run(): void {
		load_plugin_textdomain( 'stc-woo-builder', false, dirname( STCWB_PLUGIN_BASENAME ) . '/languages' );

		if ( ! $this->check_environment() ) {
			$this->compatible = false;
			return;
		}

		// Run silent DB upgrades when version changes.
		$this->maybe_upgrade();

		$this->init_subsystems();
	}

	/**
	 * Verify required environment / dependencies are present.
	 *
	 * @return bool
	 */
	private function check_environment(): bool {
		$errors = array();

		if ( version_compare( PHP_VERSION, STCWB_MIN_PHP, '<' ) ) {
			$errors[] = sprintf(
				/* translators: 1: required PHP version, 2: current PHP version. */
				__( 'Ganexa WooCommerce Builder requires PHP %1$s or higher. You are running %2$s.', 'stc-woo-builder' ),
				STCWB_MIN_PHP,
				PHP_VERSION
			);
		}

		if ( version_compare( get_bloginfo( 'version' ), STCWB_MIN_WP, '<' ) ) {
			$errors[] = sprintf(
				/* translators: %s: required WordPress version. */
				__( 'Ganexa WooCommerce Builder requires WordPress %s or higher.', 'stc-woo-builder' ),
				STCWB_MIN_WP
			);
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			$errors[] = __( 'Ganexa WooCommerce Builder requires WooCommerce to be installed and active.', 'stc-woo-builder' );
		} elseif ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, STCWB_MIN_WC, '<' ) ) {
			$errors[] = sprintf(
				/* translators: %s: required WooCommerce version. */
				__( 'Ganexa WooCommerce Builder requires WooCommerce %s or higher.', 'stc-woo-builder' ),
				STCWB_MIN_WC
			);
		}

		if ( ! did_action( 'elementor/loaded' ) && ! class_exists( '\Elementor\Plugin' ) ) {
			$errors[] = __( 'Ganexa WooCommerce Builder requires Elementor to be installed and active.', 'stc-woo-builder' );
		}

		if ( ! empty( $errors ) ) {
			add_action(
				'admin_notices',
				static function () use ( $errors ): void {
					foreach ( $errors as $error ) {
						printf(
							'<div class="notice notice-error"><p><strong>%s:</strong> %s</p></div>',
							esc_html__( 'Ganexa WooCommerce Builder', 'stc-woo-builder' ),
							esc_html( $error )
						);
					}
				}
			);
			return false;
		}

		return true;
	}

	/**
	 * Run database / data upgrades when the stored version differs.
	 *
	 * @return void
	 */
	private function maybe_upgrade(): void {
		$stored = get_option( 'stcwb_version' );

		if ( STCWB_VERSION !== $stored ) {
			Schema::install();
			update_option( 'stcwb_version', STCWB_VERSION, false );
		}
	}

	/**
	 * Instantiate every subsystem.
	 *
	 * @return void
	 */
	private function init_subsystems(): void {
		// WooCommerce data integration helpers.
		( new Woo_Integration() )->register();

		// AJAX handlers (front + back).
		( new Ajax_Handler() )->register();

		// Frontend assets + markup helpers.
		( new Assets() )->register();
		( new Frontend() )->register();

		// Elementor widgets + category.
		( new Elementor_Integration() )->register();

		// Admin dashboard (only in wp-admin).
		if ( is_admin() ) {
			( new Admin() )->register();
		}
	}

	/**
	 * Whether the environment is compatible.
	 *
	 * @return bool
	 */
	public function is_compatible(): bool {
		return $this->compatible;
	}
}
