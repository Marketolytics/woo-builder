<?php
/**
 * Plugin activation / deactivation routines.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

use STCWB\Database\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles install, upgrade and uninstall lifecycle tasks.
 */
class Activator {

	/**
	 * Run on activation.
	 *
	 * @return void
	 */
	public static function activate(): void {
		// Create / migrate database tables.
		Schema::install();

		// Seed default settings if not present.
		self::seed_default_settings();

		// Store install meta.
		if ( ! get_option( 'stcwb_installed_at' ) ) {
			update_option( 'stcwb_installed_at', time(), false );
		}
		update_option( 'stcwb_version', STCWB_VERSION, false );

		// Flush rewrite rules (quick view endpoints etc.).
		flush_rewrite_rules();
	}

	/**
	 * Run on deactivation.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		flush_rewrite_rules();
	}

	/**
	 * Seed default plugin settings.
	 *
	 * @return void
	 */
	private static function seed_default_settings(): void {
		$existing = get_option( 'stcwb_settings', array() );

		$defaults = array(
			'enquiry_email'    => get_option( 'admin_email' ),
			'popup_title'      => __( 'Product Enquiry', 'stc-woo-builder' ),
			'success_message'  => __( 'Thank you! Your enquiry has been sent successfully.', 'stc-woo-builder' ),
			'button_text'      => __( 'Enquire Now', 'stc-woo-builder' ),
			'submit_text'      => __( 'Send Enquiry', 'stc-woo-builder' ),
			// Enquiry form field configuration.
			'name_label'         => __( 'Name', 'stc-woo-builder' ),
			'mobile_label'       => __( 'Mobile Number', 'stc-woo-builder' ),
			'email_label'        => __( 'Email', 'stc-woo-builder' ),
			'message_label'      => __( 'Message', 'stc-woo-builder' ),
			'form_show_product'  => 'yes',
			'form_show_email'    => 'yes',
			'form_require_email' => 'no',
			'form_show_message'  => 'yes',
			'form_require_message' => 'no',
			'form_show_consent'  => 'no',
			'form_consent_text'  => __( 'I agree to be contacted regarding this enquiry.', 'stc-woo-builder' ),
			'primary_color'    => '#2563eb',
			'secondary_color'  => '#1e293b',
			'accent_color'     => '#f59e0b',
			'enable_recaptcha' => 'no',
			'smtp_enabled'     => 'no',
			'smtp_host'        => '',
			'smtp_port'        => '587',
			'smtp_secure'      => 'tls',
			'smtp_user'        => '',
			'smtp_pass'        => '',
			'smtp_from_email'  => get_option( 'admin_email' ),
			'smtp_from_name'   => get_bloginfo( 'name' ),
		);

		$merged = wp_parse_args( $existing, $defaults );
		update_option( 'stcwb_settings', $merged, false );
	}
}
