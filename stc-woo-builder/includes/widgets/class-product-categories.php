<?php
/**
 * STC Product Categories widget.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Displays WooCommerce product categories as grid / masonry / carousel.
 */
class Product_Categories extends Base_Widget {

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name(): string {
		return 'stc-product-categories';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title(): string {
		return __( 'STC Product Categories', 'stc-woo-builder' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon(): string {
		return 'eicon-product-categories';
	}

	/**
	 * Script + style deps (carousel mode needs swiper).
	 *
	 * @return string[]
	 */
	public function get_script_depends(): array {
		return array( 'swiper', 'stcwb-frontend' );
	}

	/**
	 * Styles.
	 *
	 * @return string[]
	 */
	public function get_style_depends(): array {
		return array( 'swiper' );
	}

	/**
	 * Register controls.
	 *
	 * @return void
	 */
	protected function register_controls(): void {
		$this->start_controls_section(
			'section_cats',
			array(
				'label' => __( 'Categories', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'display',
			array(
				'label'   => __( 'Display Mode', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grid',
				'options' => array(
					'grid'     => __( 'Grid', 'stc-woo-builder' ),
					'masonry'  => __( 'Masonry', 'stc-woo-builder' ),
					'carousel' => __( 'Carousel', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_control(
			'selected_cats',
			array(
				'label'       => __( 'Categories (leave empty for all)', 'stc-woo-builder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'label_block' => true,
				'options'     => $this->get_term_options( 'product_cat' ),
			)
		);

		$this->add_control(
			'hide_empty',
			array(
				'label'        => __( 'Hide Empty', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_count',
			array(
				'label'        => __( 'Show Product Count', 'stc-woo-builder' ),
				'type'         => Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Limit', 'stc-woo-builder' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 12,
				'min'     => 1,
				'max'     => 100,
			)
		);

		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'stc-woo-builder' ),
				'type'           => Controls_Manager::NUMBER,
				'default'        => 4,
				'tablet_default' => 2,
				'mobile_default' => 1,
				'selectors'      => array(
					'{{WRAPPER}} .stcwb-cats--grid, {{WRAPPER}} .stcwb-cats--masonry' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Render.
	 *
	 * @return void
	 */
	protected function render(): void {
		$settings = $this->get_settings_for_display();
		$display  = $settings['display'] ?? 'grid';

		$args = array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => 'yes' === ( $settings['hide_empty'] ?? 'yes' ),
			'number'     => (int) ( $settings['limit'] ?? 12 ),
		);

		if ( ! empty( $settings['selected_cats'] ) ) {
			$args['include'] = array_map( 'absint', (array) $settings['selected_cats'] );
		}

		$terms = get_terms( $args );

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			echo '<p class="stcwb-empty">' . esc_html__( 'No categories found.', 'stc-woo-builder' ) . '</p>';
			return;
		}

		$is_carousel = 'carousel' === $display;
		$wrapper_cls = $is_carousel ? 'swiper stcwb-cats-carousel' : 'stcwb-cats stcwb-cats--' . esc_attr( $display );

		echo '<div class="' . esc_attr( $wrapper_cls ) . '"';
		if ( $is_carousel ) {
			$cfg = array( 'slidesPerView' => 1, 'arrows' => true, 'dots' => true, 'breakpoints' => array( '768' => array( 'slidesPerView' => 2 ), '1024' => array( 'slidesPerView' => (int) ( $settings['columns'] ?? 4 ) ) ) );
			echo ' data-stcwb-carousel="1" data-config="' . esc_attr( (string) wp_json_encode( $cfg ) ) . '"';
		}
		echo '>';

		if ( $is_carousel ) {
			echo '<div class="swiper-wrapper">';
		}

		foreach ( $terms as $term ) {
			if ( $is_carousel ) {
				echo '<div class="swiper-slide">';
			}
			$this->render_category_card( $term, $settings );
			if ( $is_carousel ) {
				echo '</div>';
			}
		}

		if ( $is_carousel ) {
			echo '</div><div class="swiper-pagination"></div><div class="swiper-button-prev"></div><div class="swiper-button-next"></div>';
		}

		echo '</div>';
	}

	/**
	 * Render a single category card.
	 *
	 * @param \WP_Term $term     Category term.
	 * @param array    $settings Settings.
	 * @return void
	 */
	private function render_category_card( \WP_Term $term, array $settings ): void {
		$thumb_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$link     = get_term_link( $term );
		$link     = is_wp_error( $link ) ? '#' : $link;

		echo '<a class="stcwb-cat-card" href="' . esc_url( $link ) . '">';
		echo '<span class="stcwb-cat-card__media">';
		if ( $thumb_id ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array( 'loading' => 'lazy', 'class' => 'stcwb-cat-card__img' ) );
		} else {
			echo '<img class="stcwb-cat-card__img" loading="lazy" src="' . esc_url( wc_placeholder_img_src() ) . '" alt="' . esc_attr( $term->name ) . '" />';
		}
		echo '</span>';
		echo '<span class="stcwb-cat-card__name">' . esc_html( $term->name );
		if ( 'yes' === ( $settings['show_count'] ?? 'yes' ) ) {
			echo ' <span class="stcwb-cat-card__count">(' . esc_html( (string) $term->count ) . ')</span>';
		}
		echo '</span></a>';
	}
}
