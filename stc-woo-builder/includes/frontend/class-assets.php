<?php
/**
 * Frontend + editor asset registration and enqueueing.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Frontend;

use STCWB\Core\Helpers;
use STCWB\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Swiper + plugin CSS/JS and localizes config.
 */
class Assets {

	/**
	 * Swiper CDN version.
	 */
	private const SWIPER_VERSION = '11.1.4';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ), 20 );
		// Make sure assets are available inside the Elementor editor / preview.
		add_action( 'elementor/frontend/after_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register (but don't necessarily enqueue) all handles.
	 *
	 * @return void
	 */
	public function register_assets(): void {
		// Swiper (loaded from CDN for reliability; can be self-hosted by
		// dropping swiper-bundle files into assets/ and editing these URLs).
		wp_register_style(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@' . self::SWIPER_VERSION . '/swiper-bundle.min.css',
			array(),
			self::SWIPER_VERSION
		);
		wp_register_script(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@' . self::SWIPER_VERSION . '/swiper-bundle.min.js',
			array(),
			self::SWIPER_VERSION,
			true
		);

		// Plugin frontend CSS.
		wp_register_style(
			'stcwb-frontend',
			STCWB_ASSETS_URL . 'css/frontend.css',
			array(),
			STCWB_VERSION
		);

		// Plugin frontend JS.
		wp_register_script(
			'stcwb-frontend',
			STCWB_ASSETS_URL . 'js/frontend.js',
			array( 'jquery' ),
			STCWB_VERSION,
			true
		);

		wp_localize_script(
			'stcwb-frontend',
			'STCWB',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => Helpers::create_nonce(),
				'popup'   => array(
					'title'      => Settings::get( 'popup_title', __( 'Product Enquiry', 'stc-woo-builder' ) ),
					'submitText' => Settings::get( 'submit_text', __( 'Send Enquiry', 'stc-woo-builder' ) ),
					'success'    => Settings::get( 'success_message', __( 'Thank you!', 'stc-woo-builder' ) ),
				),
				'i18n'    => array(
					'name'      => __( 'Name', 'stc-woo-builder' ),
					'mobile'    => __( 'Mobile Number', 'stc-woo-builder' ),
					'email'     => __( 'Email (optional)', 'stc-woo-builder' ),
					'message'   => __( 'Message (optional)', 'stc-woo-builder' ),
					'required'  => __( 'This field is required.', 'stc-woo-builder' ),
					'sending'   => __( 'Sending…', 'stc-woo-builder' ),
					'loading'   => __( 'Loading…', 'stc-woo-builder' ),
					'noResults' => __( 'No products found.', 'stc-woo-builder' ),
					'close'     => __( 'Close', 'stc-woo-builder' ),
				),
				'colors'  => array(
					'primary'   => Settings::get( 'primary_color', '#2563eb' ),
					'secondary' => Settings::get( 'secondary_color', '#1e293b' ),
					'accent'    => Settings::get( 'accent_color', '#f59e0b' ),
				),
			)
		);
	}

	/**
	 * Enqueue the always-on plugin assets on the frontend.
	 *
	 * Widget-specific deps (swiper) are pulled in by each widget's
	 * get_script_depends() / get_style_depends().
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		wp_enqueue_style( 'stcwb-frontend' );
		wp_enqueue_script( 'stcwb-frontend' );

		// Inline the dynamic theme colors so the popup matches settings.
		$css = sprintf(
			':root{--stcwb-primary:%s;--stcwb-secondary:%s;--stcwb-accent:%s;}',
			esc_html( (string) Settings::get( 'primary_color', '#2563eb' ) ),
			esc_html( (string) Settings::get( 'secondary_color', '#1e293b' ) ),
			esc_html( (string) Settings::get( 'accent_color', '#f59e0b' ) )
		);
		wp_add_inline_style( 'stcwb-frontend', $css );
	}
}
