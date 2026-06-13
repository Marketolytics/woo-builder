<?php
/**
 * Static helper utilities.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared helpers used across the plugin.
 */
class Helpers {

	/**
	 * AJAX nonce action name.
	 */
	public const NONCE_ACTION = 'stcwb_ajax_nonce';

	/**
	 * Generate the frontend AJAX nonce.
	 *
	 * @return string
	 */
	public static function create_nonce(): string {
		return wp_create_nonce( self::NONCE_ACTION );
	}

	/**
	 * Verify an AJAX nonce sent as 'nonce' (or 'security').
	 *
	 * @return bool
	 */
	public static function verify_ajax_nonce(): bool {
		$nonce = '';
		if ( isset( $_REQUEST['nonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( (string) $_REQUEST['nonce'] ) );
		} elseif ( isset( $_REQUEST['security'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( (string) $_REQUEST['security'] ) );
		}

		return (bool) wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	/**
	 * Get the requesting client's IP address (proxy-aware, sanitized).
	 *
	 * @return string
	 */
	public static function get_client_ip(): string {
		$keys = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );

		foreach ( $keys as $key ) {
			if ( empty( $_SERVER[ $key ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( (string) $_SERVER[ $key ] ) );
			// X-Forwarded-For may be a list.
			$value = trim( explode( ',', $value )[0] );
			if ( filter_var( $value, FILTER_VALIDATE_IP ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Validate a phone / mobile number (loose international format).
	 *
	 * @param string $mobile Raw mobile number.
	 * @return bool
	 */
	public static function is_valid_mobile( string $mobile ): bool {
		$digits = preg_replace( '/[^0-9]/', '', $mobile );
		$len    = strlen( (string) $digits );
		return $len >= 7 && $len <= 15;
	}

	/**
	 * Get the brand taxonomy slug, allowing override via filter.
	 *
	 * Supports common WooCommerce brand taxonomies out of the box.
	 *
	 * @return string
	 */
	public static function brand_taxonomy(): string {
		$candidates = array( 'product_brand', 'pwb-brand', 'pa_brand', 'yith_product_brand' );

		$detected = 'product_brand';
		foreach ( $candidates as $tax ) {
			if ( taxonomy_exists( $tax ) ) {
				$detected = $tax;
				break;
			}
		}

		/**
		 * Filter the taxonomy used to represent product brands.
		 *
		 * @param string $detected Taxonomy slug.
		 */
		return (string) apply_filters( 'stcwb_brand_taxonomy', $detected );
	}

	/**
	 * Sanitize a list of integer IDs from a comma string or array.
	 *
	 * @param mixed $value Raw value.
	 * @return int[]
	 */
	public static function sanitize_id_list( $value ): array {
		if ( is_string( $value ) ) {
			$value = explode( ',', $value );
		}
		if ( ! is_array( $value ) ) {
			return array();
		}
		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	/**
	 * Render an SVG star rating bar.
	 *
	 * @param float $rating Rating 0-5.
	 * @param int   $count  Review count.
	 * @return string HTML.
	 */
	public static function rating_html( float $rating, int $count = 0 ): string {
		$percent = max( 0, min( 100, ( $rating / 5 ) * 100 ) );

		$html  = '<span class="stcwb-rating" role="img" aria-label="' . esc_attr( sprintf( /* translators: %s rating */ __( 'Rated %s out of 5', 'stc-woo-builder' ), $rating ) ) . '">';
		$html .= '<span class="stcwb-rating__bg">★★★★★</span>';
		$html .= '<span class="stcwb-rating__fill" style="width:' . esc_attr( (string) $percent ) . '%">★★★★★</span>';
		$html .= '</span>';

		if ( $count > 0 ) {
			$html .= ' <span class="stcwb-rating__count">(' . esc_html( (string) $count ) . ')</span>';
		}

		return $html;
	}

	/**
	 * Default columns per breakpoint.
	 *
	 * @return array<string,int>
	 */
	public static function default_columns(): array {
		return array(
			'desktop' => 4,
			'tablet'  => 2,
			'mobile'  => 1,
		);
	}
}
