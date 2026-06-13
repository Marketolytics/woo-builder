<?php
/**
 * STC Product Grid widget.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use STCWB\Core\Helpers;
use STCWB\Core\Product_Query;
use STCWB\Templates\Card_Renderer;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays a queryable, customizable grid of WooCommerce products.
 */
class Product_Grid extends Base_Widget {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-grid';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Grid', 'stc-woo-builder' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-products-archive';
	}

	/**
	 * Required scripts.
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'stcwb-frontend' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->register_query_controls();
		$this->register_card_controls( true );
		$this->register_pagination_controls();
		$this->register_style_controls();
	}

	/**
	 * Render output on the frontend.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$query_args     = $this->build_query_args( $settings, 1 );
		$card_settings  = $this->build_card_settings( $settings );
		$pagination     = $settings['pagination_type'] ?? 'none';

		$query = ( new Product_Query() )->build( $query_args );

		$widget_id = $this->get_id();

		// Data attributes used by the AJAX load-more / infinite scroll script.
		$config = array(
			'query'      => $query_args,
			'card'       => $card_settings,
			'pagination' => $pagination,
			'maxPages'   => (int) $query->max_num_pages,
		);
		?>
		<div class="stcwb-grid-wrapper"
			data-stcwb-grid="1"
			data-widget-id="<?php echo esc_attr( $widget_id ); ?>"
			data-config="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>"
			data-page="1">

			<div class="stcwb-grid stcwb-grid--<?php echo esc_attr( (string) ( $settings['layout'] ?? 'layout-1' ) ); ?>">
				<?php
				if ( $query->have_posts() ) {
					while ( $query->have_posts() ) {
						$query->the_post();
						$product = wc_get_product( get_the_ID() );
						if ( $product instanceof WC_Product ) {
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							echo Card_Renderer::render( $product, $card_settings );
						}
					}
					wp_reset_postdata();
				} else {
					echo '<p class="stcwb-empty">' . esc_html__( 'No products found.', 'stc-woo-builder' ) . '</p>';
				}
				?>
			</div>

			<?php $this->render_pagination( $pagination, $settings, $query ); ?>
		</div>
		<?php
	}

	/**
	 * Render pagination UI based on type.
	 *
	 * @param string    $type     Pagination type.
	 * @param array     $settings Widget settings.
	 * @param \WP_Query $query    Query result.
	 * @return void
	 */
	private function render_pagination( string $type, array $settings, \WP_Query $query ): void {
		if ( $query->max_num_pages <= 1 || 'none' === $type ) {
			return;
		}

		if ( 'load_more' === $type ) {
			$label = $settings['load_more_text'] ?? __( 'Load More', 'stc-woo-builder' );
			printf(
				'<div class="stcwb-loadmore-wrap"><button type="button" class="stcwb-loadmore-btn">%s</button><span class="stcwb-spinner" hidden></span></div>',
				esc_html( $label )
			);
			return;
		}

		if ( 'infinite_scroll' === $type ) {
			echo '<div class="stcwb-infinite-trigger"><span class="stcwb-spinner" hidden></span></div>';
			return;
		}

		if ( 'numbers' === $type ) {
			echo '<nav class="stcwb-pagination">';
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo paginate_links(
				array(
					'total'     => $query->max_num_pages,
					'current'   => 1,
					'type'      => 'list',
					'prev_text' => '&laquo;',
					'next_text' => '&raquo;',
				)
			);
			echo '</nav>';
		}
	}
}
