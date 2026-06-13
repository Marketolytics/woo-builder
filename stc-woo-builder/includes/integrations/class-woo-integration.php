<?php
/**
 * WooCommerce data integration helpers + Enquiry mode replacement of Add To Cart.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Integrations;

use STCWB\Core\Helpers;
use STCWB\Core\Settings;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bridges WooCommerce product data to the builder + optional cart replacement.
 */
class Woo_Integration {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		// Optionally replace the WooCommerce add-to-cart with an enquiry button.
		if ( 'yes' === Settings::get( 'replace_add_to_cart', 'no' ) ) {
			add_action( 'init', array( $this, 'replace_add_to_cart' ) );
		}
	}

	/**
	 * Replace the loop / single add-to-cart buttons with an enquiry button.
	 *
	 * @return void
	 */
	public function replace_add_to_cart(): void {
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );

		add_action(
			'woocommerce_after_shop_loop_item',
			static function (): void {
				global $product;
				if ( $product instanceof WC_Product ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo self::enquiry_button_html( $product );
				}
			},
			10
		);

		add_action(
			'woocommerce_single_product_summary',
			static function (): void {
				global $product;
				if ( $product instanceof WC_Product ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo self::enquiry_button_html( $product );
				}
			},
			30
		);
	}

	/**
	 * Build the "Enquire Now" button HTML for a product.
	 *
	 * @param WC_Product $product Product object.
	 * @return string
	 */
	public static function enquiry_button_html( WC_Product $product ): string {
		$label = Settings::get( 'button_text', __( 'Enquire Now', 'stc-woo-builder' ) );

		return sprintf(
			'<button type="button" class="stcwb-enquire-btn button" data-stcwb-enquire="1" data-product-id="%1$d" data-product-name="%2$s" data-product-sku="%3$s" data-product-url="%4$s">%5$s</button>',
			(int) $product->get_id(),
			esc_attr( $product->get_name() ),
			esc_attr( (string) $product->get_sku() ),
			esc_url( get_permalink( $product->get_id() ) ),
			esc_html( $label )
		);
	}

	/**
	 * Get a normalized data array for a product (used by widgets & quick view).
	 *
	 * @param WC_Product $product Product.
	 * @return array<string,mixed>
	 */
	public static function get_product_data( WC_Product $product ): array {
		$id = $product->get_id();

		// Brand terms.
		$brand_terms = get_the_terms( $id, Helpers::brand_taxonomy() );
		$brands      = ( $brand_terms && ! is_wp_error( $brand_terms ) )
			? wp_list_pluck( $brand_terms, 'name' )
			: array();

		// Category terms.
		$cat_terms  = get_the_terms( $id, 'product_cat' );
		$categories = ( $cat_terms && ! is_wp_error( $cat_terms ) )
			? wp_list_pluck( $cat_terms, 'name' )
			: array();

		return array(
			'id'                => $id,
			'name'              => $product->get_name(),
			'permalink'         => get_permalink( $id ),
			'sku'               => $product->get_sku(),
			'price_html'        => $product->get_price_html(),
			'rating'            => (float) $product->get_average_rating(),
			'review_count'      => (int) $product->get_review_count(),
			'short_description' => $product->get_short_description(),
			'image_id'          => $product->get_image_id(),
			'brands'            => $brands,
			'categories'        => $categories,
			'is_variable'       => $product->is_type( 'variable' ),
			'features'          => self::get_product_features( $product ),
		);
	}

	/**
	 * Extract "features" — uses the first few visible attributes as a feature list.
	 *
	 * @param WC_Product $product Product.
	 * @return array<int,string>
	 */
	public static function get_product_features( WC_Product $product ): array {
		$features   = array();
		$attributes = $product->get_attributes();

		foreach ( $attributes as $attribute ) {
			if ( ! $attribute->get_visible() ) {
				continue;
			}

			if ( $attribute->is_taxonomy() ) {
				$terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
				$name  = wc_attribute_label( $attribute->get_name() );
				$value = implode( ', ', $terms );
			} else {
				$name  = $attribute->get_name();
				$value = implode( ', ', $attribute->get_options() );
			}

			if ( '' !== $value ) {
				$features[] = $name . ': ' . $value;
			}

			if ( count( $features ) >= 6 ) {
				break;
			}
		}

		return $features;
	}
}
