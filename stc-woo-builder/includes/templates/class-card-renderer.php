<?php
/**
 * Renders a single product card with the configured layout, element toggles and order.
 *
 * Shared by the Product Grid and Product Carousel widgets (and AJAX load-more).
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Templates;

use STCWB\Core\Helpers;
use STCWB\Core\Settings;
use STCWB\Integrations\Woo_Integration;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the HTML for a product card.
 */
class Card_Renderer {

	/**
	 * Default ordered list of card elements.
	 *
	 * @var string[]
	 */
	public const ELEMENTS = array(
		'image',
		'name',
		'sku',
		'brand',
		'category',
		'variant',
		'short_description',
		'features',
		'rating',
		'price',
		'enquiry',
		'quick_view',
	);

	/**
	 * Render a card for a product.
	 *
	 * @param WC_Product          $product  Product.
	 * @param array<string,mixed> $settings Normalized card settings.
	 * @return string HTML.
	 */
	public static function render( WC_Product $product, array $settings ): string {
		$data   = Woo_Integration::get_product_data( $product );
		$layout = isset( $settings['layout'] ) ? (string) $settings['layout'] : 'layout-1';

		// Determine element order (drag & drop repeater or default).
		$order = self::resolve_order( $settings );

		// Build each element's HTML once.
		$image_html   = self::is_on( $settings, 'image' ) ? self::element_image( $product, $data, $settings ) : '';
		$content_html = '';

		foreach ( $order as $element ) {
			if ( 'image' === $element ) {
				continue; // Image handled by layout wrapper.
			}
			if ( ! self::is_on( $settings, $element ) ) {
				continue;
			}
			$content_html .= self::render_element( $element, $product, $data, $settings );
		}

		$image_size = isset( $settings['image_size'] ) ? (string) $settings['image_size'] : 'woocommerce_thumbnail';

		ob_start();
		?>
		<div class="stcwb-card stcwb-card--<?php echo esc_attr( $layout ); ?>" data-product-id="<?php echo esc_attr( (string) $data['id'] ); ?>">
			<?php if ( '' !== $image_html ) : ?>
				<div class="stcwb-card__media"><?php echo $image_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
			<div class="stcwb-card__body">
				<?php echo $content_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		</div>
		<?php
		unset( $image_size );

		return (string) ob_get_clean();
	}

	/**
	 * Resolve the element order list from settings.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return string[]
	 */
	private static function resolve_order( array $settings ): array {
		if ( ! empty( $settings['element_order'] ) && is_array( $settings['element_order'] ) ) {
			$order = array_values( array_filter( array_map( 'sanitize_key', $settings['element_order'] ) ) );
			// Append any missing default elements to keep things robust.
			foreach ( self::ELEMENTS as $el ) {
				if ( ! in_array( $el, $order, true ) ) {
					$order[] = $el;
				}
			}
			return $order;
		}

		return self::ELEMENTS;
	}

	/**
	 * Whether an element toggle is on. Default on for core elements.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @param string              $element  Element key.
	 * @return bool
	 */
	private static function is_on( array $settings, string $element ): bool {
		$key = 'show_' . $element;
		if ( ! array_key_exists( $key, $settings ) ) {
			// Sensible defaults.
			$defaults_on = array( 'image', 'name', 'price', 'rating', 'enquiry' );
			return in_array( $element, $defaults_on, true );
		}
		return 'yes' === $settings[ $key ];
	}

	/**
	 * Route an element key to its renderer.
	 *
	 * @param string              $element Element key.
	 * @param WC_Product          $product Product.
	 * @param array<string,mixed> $data    Product data.
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	private static function render_element( string $element, WC_Product $product, array $data, array $settings ): string {
		switch ( $element ) {
			case 'name':
				return sprintf(
					'<h3 class="stcwb-card__title"><a href="%s">%s</a></h3>',
					esc_url( (string) $data['permalink'] ),
					esc_html( (string) $data['name'] )
				);

			case 'sku':
				return $data['sku']
					? '<div class="stcwb-card__sku"><span>' . esc_html__( 'SKU:', 'stc-woo-builder' ) . '</span> ' . esc_html( (string) $data['sku'] ) . '</div>'
					: '';

			case 'brand':
				return ! empty( $data['brands'] )
					? '<div class="stcwb-card__brand">' . esc_html( implode( ', ', $data['brands'] ) ) . '</div>'
					: '';

			case 'category':
				return ! empty( $data['categories'] )
					? '<div class="stcwb-card__category">' . esc_html( implode( ', ', $data['categories'] ) ) . '</div>'
					: '';

			case 'variant':
				return $data['is_variable']
					? '<div class="stcwb-card__variant">' . esc_html__( 'Multiple options available', 'stc-woo-builder' ) . '</div>'
					: '';

			case 'short_description':
				$desc = wp_kses_post( (string) $data['short_description'] );
				return $desc ? '<div class="stcwb-card__excerpt">' . $desc . '</div>' : '';

			case 'features':
				if ( empty( $data['features'] ) ) {
					return '';
				}
				$items = '';
				foreach ( $data['features'] as $feature ) {
					$items .= '<li>' . esc_html( (string) $feature ) . '</li>';
				}
				return '<ul class="stcwb-card__features">' . $items . '</ul>';

			case 'rating':
				return Helpers::rating_html( (float) $data['rating'], (int) $data['review_count'] );

			case 'price':
				return '<div class="stcwb-card__price">' . wp_kses_post( (string) $data['price_html'] ) . '</div>';

			case 'enquiry':
				return self::element_enquiry( $product, $data );

			case 'quick_view':
				return self::element_quick_view( $data );

			default:
				return '';
		}
	}

	/**
	 * Product image element.
	 *
	 * @param WC_Product          $product  Product.
	 * @param array<string,mixed> $data     Product data.
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	private static function element_image( WC_Product $product, array $data, array $settings ): string {
		$image_size = isset( $settings['image_size'] ) ? (string) $settings['image_size'] : 'woocommerce_thumbnail';

		if ( $data['image_id'] ) {
			$img = wp_get_attachment_image(
				(int) $data['image_id'],
				$image_size,
				false,
				array(
					'class'   => 'stcwb-card__image',
					'loading' => 'lazy',
					'alt'     => esc_attr( (string) $data['name'] ),
				)
			);
		} else {
			$img = '<img class="stcwb-card__image" loading="lazy" src="' . esc_url( wc_placeholder_img_src( $image_size ) ) . '" alt="' . esc_attr( (string) $data['name'] ) . '" />';
		}

		return sprintf(
			'<a class="stcwb-card__image-link" href="%s">%s</a>',
			esc_url( (string) $data['permalink'] ),
			$img
		);
	}

	/**
	 * Enquiry button element.
	 *
	 * @param WC_Product          $product Product.
	 * @param array<string,mixed> $data    Product data.
	 * @return string
	 */
	private static function element_enquiry( WC_Product $product, array $data ): string {
		$label = Settings::get( 'button_text', __( 'Enquire Now', 'stc-woo-builder' ) );

		return sprintf(
			'<button type="button" class="stcwb-enquire-btn" data-stcwb-enquire="1" data-product-id="%1$d" data-product-name="%2$s" data-product-sku="%3$s" data-product-url="%4$s">%5$s</button>',
			(int) $data['id'],
			esc_attr( (string) $data['name'] ),
			esc_attr( (string) $data['sku'] ),
			esc_url( (string) $data['permalink'] ),
			esc_html( (string) $label )
		);
	}

	/**
	 * Quick view button element.
	 *
	 * @param array<string,mixed> $data Product data.
	 * @return string
	 */
	private static function element_quick_view( array $data ): string {
		return sprintf(
			'<button type="button" class="stcwb-quickview-btn" data-stcwb-quickview="1" data-product-id="%1$d">%2$s</button>',
			(int) $data['id'],
			esc_html__( 'Quick View', 'stc-woo-builder' )
		);
	}
}
