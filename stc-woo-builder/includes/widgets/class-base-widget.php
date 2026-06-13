<?php
/**
 * Abstract base widget with reusable Elementor control groups.
 *
 * @package STC_Woo_Builder
 */

declare( strict_types=1 );

namespace STCWB\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use STCWB\Core\Helpers;
use STCWB\Integrations\Elementor_Integration;
use STCWB\Templates\Card_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class for all STC widgets.
 */
abstract class Base_Widget extends Widget_Base {

	/**
	 * Assign all widgets to the plugin category.
	 *
	 * @return string[]
	 */
	public function get_categories(): array {
		return array( Elementor_Integration::CATEGORY );
	}

	/**
	 * Common keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords(): array {
		return array( 'woocommerce', 'product', 'shop', 'store', 'stc', 'ganexa' );
	}

	/**
	 * Get options array of product categories for select controls.
	 *
	 * @param string $taxonomy Taxonomy slug.
	 * @return array<int,string>
	 */
	protected function get_term_options( string $taxonomy ): array {
		$options = array();

		if ( ! taxonomy_exists( $taxonomy ) ) {
			return $options;
		}

		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 300,
			)
		);

		if ( is_wp_error( $terms ) ) {
			return $options;
		}

		foreach ( $terms as $term ) {
			$options[ $term->term_id ] = $term->name;
		}

		return $options;
	}

	/* ---------------------------------------------------------------------
	 * QUERY CONTROLS.
	 * ------------------------------------------------------------------ */

	/**
	 * Register the query section common to grid + carousel.
	 *
	 * @return void
	 */
	protected function register_query_controls(): void {
		$this->start_controls_section(
			'section_query',
			array(
				'label' => __( 'Query', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Source', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'latest',
				'options' => array(
					'latest'       => __( 'Latest Products', 'stc-woo-builder' ),
					'featured'     => __( 'Featured Products', 'stc-woo-builder' ),
					'best_selling' => __( 'Best Selling', 'stc-woo-builder' ),
					'related'      => __( 'Related Products', 'stc-woo-builder' ),
					'manual'       => __( 'Manual Selection', 'stc-woo-builder' ),
					'category'     => __( 'By Category', 'stc-woo-builder' ),
					'tag'          => __( 'By Tag', 'stc-woo-builder' ),
					'brand'        => __( 'By Brand', 'stc-woo-builder' ),
					'sku'          => __( 'By SKU', 'stc-woo-builder' ),
					'taxonomy'     => __( 'By Custom Taxonomy', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_control(
			'product_ids',
			array(
				'label'       => __( 'Select Products', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Comma separated product IDs.', 'stc-woo-builder' ),
				'condition'   => array( 'source' => 'manual' ),
			)
		);

		$this->add_control(
			'categories',
			array(
				'label'       => __( 'Categories', 'stc-woo-builder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_term_options( 'product_cat' ),
				'label_block' => true,
				'condition'   => array( 'source' => 'category' ),
			)
		);

		$this->add_control(
			'tags',
			array(
				'label'       => __( 'Tags', 'stc-woo-builder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_term_options( 'product_tag' ),
				'label_block' => true,
				'condition'   => array( 'source' => 'tag' ),
			)
		);

		$this->add_control(
			'brands',
			array(
				'label'       => __( 'Brands', 'stc-woo-builder' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $this->get_term_options( Helpers::brand_taxonomy() ),
				'label_block' => true,
				'condition'   => array( 'source' => 'brand' ),
			)
		);

		$this->add_control(
			'skus',
			array(
				'label'       => __( 'SKUs', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Comma separated SKUs.', 'stc-woo-builder' ),
				'condition'   => array( 'source' => 'sku' ),
			)
		);

		$this->add_control(
			'taxonomy',
			array(
				'label'       => __( 'Taxonomy', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Custom taxonomy slug, e.g. product_collection.', 'stc-woo-builder' ),
				'condition'   => array( 'source' => 'taxonomy' ),
			)
		);

		$this->add_control(
			'terms',
			array(
				'label'       => __( 'Term IDs', 'stc-woo-builder' ),
				'type'        => Controls_Manager::TEXT,
				'description' => __( 'Comma separated term IDs for the custom taxonomy.', 'stc-woo-builder' ),
				'condition'   => array( 'source' => 'taxonomy' ),
			)
		);

		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Order By', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'date',
				'options' => array(
					'date'       => __( 'Date', 'stc-woo-builder' ),
					'title'      => __( 'Title', 'stc-woo-builder' ),
					'price'      => __( 'Price', 'stc-woo-builder' ),
					'popularity' => __( 'Popularity', 'stc-woo-builder' ),
					'rating'     => __( 'Rating', 'stc-woo-builder' ),
					'rand'       => __( 'Random', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_control(
			'order',
			array(
				'label'   => __( 'Order', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'DESC',
				'options' => array(
					'DESC' => __( 'Descending', 'stc-woo-builder' ),
					'ASC'  => __( 'Ascending', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_control(
			'per_page',
			array(
				'label'   => __( 'Products Per Page', 'stc-woo-builder' ),
				'type'    => Controls_Manager::NUMBER,
				'min'     => 1,
				'max'     => 100,
				'default' => 8,
			)
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * LAYOUT + ELEMENT TOGGLE CONTROLS.
	 * ------------------------------------------------------------------ */

	/**
	 * Register layout preset + responsive columns + element toggles.
	 *
	 * @param bool $with_columns Whether to include the responsive columns controls.
	 * @return void
	 */
	protected function register_card_controls( bool $with_columns = true ): void {
		$this->start_controls_section(
			'section_card',
			array(
				'label' => __( 'Card Layout', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout Preset', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'layout-1',
				'options' => array(
					'layout-1' => __( 'Layout 1 — Image Top', 'stc-woo-builder' ),
					'layout-2' => __( 'Layout 2 — Image Left', 'stc-woo-builder' ),
					'layout-3' => __( 'Layout 3 — Image Right', 'stc-woo-builder' ),
					'layout-4' => __( 'Layout 4 — Overlay Card', 'stc-woo-builder' ),
					'layout-5' => __( 'Layout 5 — Industrial Catalog', 'stc-woo-builder' ),
					'layout-6' => __( 'Layout 6 — Enterprise Card', 'stc-woo-builder' ),
					'layout-7' => __( 'Layout 7 — Minimal', 'stc-woo-builder' ),
					'layout-8' => __( 'Layout 8 — Custom Builder', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Image_Size::get_type(),
			array(
				'name'    => 'image_size',
				'default' => 'woocommerce_thumbnail',
			)
		);

		if ( $with_columns ) {
			$this->add_responsive_control(
				'columns',
				array(
					'label'           => __( 'Columns', 'stc-woo-builder' ),
					'type'            => Controls_Manager::SELECT,
					'default'         => '4',
					'tablet_default'  => '2',
					'mobile_default'  => '1',
					'options'         => array(
						'1' => '1',
						'2' => '2',
						'3' => '3',
						'4' => '4',
						'5' => '5',
						'6' => '6',
					),
					'selectors'       => array(
						'{{WRAPPER}} .stcwb-grid' => 'grid-template-columns: repeat({{VALUE}}, 1fr);',
					),
				)
			);
		}

		$this->add_responsive_control(
			'card_gap',
			array(
				'label'      => __( 'Gap', 'stc-woo-builder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 80 ) ),
				'default'    => array( 'size' => 24, 'unit' => 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .stcwb-grid'     => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .swiper-wrapper' => '--stcwb-gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		// Element toggles.
		$toggles = array(
			'image'             => __( 'Product Image', 'stc-woo-builder' ),
			'name'              => __( 'Product Name', 'stc-woo-builder' ),
			'sku'               => __( 'Product SKU', 'stc-woo-builder' ),
			'brand'             => __( 'Product Brand', 'stc-woo-builder' ),
			'category'          => __( 'Product Category', 'stc-woo-builder' ),
			'variant'           => __( 'Product Variant', 'stc-woo-builder' ),
			'short_description' => __( 'Short Description', 'stc-woo-builder' ),
			'features'          => __( 'Product Features', 'stc-woo-builder' ),
			'rating'            => __( 'Product Rating', 'stc-woo-builder' ),
			'price'             => __( 'Product Price', 'stc-woo-builder' ),
			'enquiry'           => __( 'Enquiry Button', 'stc-woo-builder' ),
			'quick_view'        => __( 'Quick View Button', 'stc-woo-builder' ),
		);

		$default_on = array( 'image', 'name', 'price', 'rating', 'enquiry' );

		$this->add_control(
			'elements_heading',
			array(
				'label'     => __( 'Card Elements (Show / Hide)', 'stc-woo-builder' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		foreach ( $toggles as $key => $label ) {
			$this->add_control(
				'show_' . $key,
				array(
					'label'        => $label,
					'type'         => Controls_Manager::SWITCHER,
					'label_on'     => __( 'Show', 'stc-woo-builder' ),
					'label_off'    => __( 'Hide', 'stc-woo-builder' ),
					'return_value' => 'yes',
					'default'      => in_array( $key, $default_on, true ) ? 'yes' : '',
				)
			);
		}

		// Drag & drop element ordering (Layout 8 / custom builder).
		$repeater = new Repeater();
		$repeater->add_control(
			'element',
			array(
				'label'   => __( 'Element', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array_combine( array_keys( $toggles ), array_values( $toggles ) ),
				'default' => 'name',
			)
		);

		$this->add_control(
			'custom_order',
			array(
				'label'        => __( 'Custom Element Order (drag to reorder)', 'stc-woo-builder' ),
				'type'         => Controls_Manager::REPEATER,
				'fields'       => $repeater->get_controls(),
				'title_field'  => '{{{ element }}}',
				'prevent_empty' => false,
				'separator'    => 'before',
				'description'  => __( 'Optional. Used for Layout 8 — Custom Builder. Drag rows to set element order.', 'stc-woo-builder' ),
			)
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * PAGINATION CONTROLS (grid only).
	 * ------------------------------------------------------------------ */

	/**
	 * Register pagination controls.
	 *
	 * @return void
	 */
	protected function register_pagination_controls(): void {
		$this->start_controls_section(
			'section_pagination',
			array(
				'label' => __( 'Pagination', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'pagination_type',
			array(
				'label'   => __( 'Pagination Type', 'stc-woo-builder' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'none',
				'options' => array(
					'none'            => __( 'None', 'stc-woo-builder' ),
					'numbers'         => __( 'Page Numbers', 'stc-woo-builder' ),
					'load_more'       => __( 'Load More Button', 'stc-woo-builder' ),
					'infinite_scroll' => __( 'Infinite Scroll', 'stc-woo-builder' ),
				),
			)
		);

		$this->add_control(
			'load_more_text',
			array(
				'label'     => __( 'Load More Text', 'stc-woo-builder' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => __( 'Load More', 'stc-woo-builder' ),
				'condition' => array( 'pagination_type' => 'load_more' ),
			)
		);

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * STYLE CONTROLS (typography, spacing, colors, advanced).
	 * ------------------------------------------------------------------ */

	/**
	 * Register style controls for the card and its key elements.
	 *
	 * @return void
	 */
	protected function register_style_controls(): void {
		$this->register_card_style_section();
		$this->register_element_style_section( 'title', __( 'Title', 'stc-woo-builder' ), '.stcwb-card__title' );
		$this->register_element_style_section( 'price', __( 'Price', 'stc-woo-builder' ), '.stcwb-card__price' );
		$this->register_button_style_section();
	}

	/**
	 * Card container styling.
	 *
	 * @return void
	 */
	protected function register_card_style_section(): void {
		$this->start_controls_section(
			'section_style_card',
			array(
				'label' => __( 'Card', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'card_bg',
			array(
				'label'     => __( 'Background Color', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-card' => 'background-color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			'card_padding',
			array(
				'label'      => __( 'Padding', 'stc-woo-builder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .stcwb-card__body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'card_radius',
			array(
				'label'      => __( 'Border Radius', 'stc-woo-builder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .stcwb-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; overflow: hidden;',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .stcwb-card',
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'card_shadow',
				'selector' => '{{WRAPPER}} .stcwb-card',
			)
		);

		$this->add_control(
			'card_hover_animation',
			array(
				'label' => __( 'Hover Animation', 'stc-woo-builder' ),
				'type'  => Controls_Manager::HOVER_ANIMATION,
			)
		);

		$this->add_control(
			'entrance_animation',
			array(
				'label' => __( 'Entrance Animation', 'stc-woo-builder' ),
				'type'  => Controls_Manager::ANIMATION,
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Generic text element style section (typography, color, spacing).
	 *
	 * @param string $id       Control id prefix.
	 * @param string $label    Section label.
	 * @param string $selector CSS selector inside the card.
	 * @return void
	 */
	protected function register_element_style_section( string $id, string $label, string $selector ): void {
		$this->start_controls_section(
			'section_style_' . $id,
			array(
				'label' => $label,
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => $id . '_typography',
				'selector' => '{{WRAPPER}} ' . $selector,
			)
		);

		$this->add_control(
			$id . '_color',
			array(
				'label'     => __( 'Text Color', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector => 'color: {{VALUE}};' ),
			)
		);

		$this->add_control(
			$id . '_hover_color',
			array(
				'label'     => __( 'Hover Color', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} ' . $selector . ':hover, {{WRAPPER}} ' . $selector . ' a:hover' => 'color: {{VALUE}};' ),
			)
		);

		$this->add_responsive_control(
			$id . '_margin',
			array(
				'label'      => __( 'Margin', 'stc-woo-builder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} ' . $selector => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Enquiry / quick view button styling with hover states.
	 *
	 * @return void
	 */
	protected function register_button_style_section(): void {
		$this->start_controls_section(
			'section_style_button',
			array(
				'label' => __( 'Buttons', 'stc-woo-builder' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .stcwb-enquire-btn, {{WRAPPER}} .stcwb-quickview-btn',
			)
		);

		$this->add_responsive_control(
			'button_padding',
			array(
				'label'      => __( 'Padding', 'stc-woo-builder' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .stcwb-enquire-btn, {{WRAPPER}} .stcwb-quickview-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'button_radius',
			array(
				'label'      => __( 'Border Radius', 'stc-woo-builder' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'selectors'  => array(
					'{{WRAPPER}} .stcwb-enquire-btn, {{WRAPPER}} .stcwb-quickview-btn' => 'border-radius: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->start_controls_tabs( 'button_style_tabs' );

		$this->start_controls_tab( 'button_normal', array( 'label' => __( 'Normal', 'stc-woo-builder' ) ) );
		$this->add_control(
			'button_color',
			array(
				'label'     => __( 'Text Color', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-enquire-btn, {{WRAPPER}} .stcwb-quickview-btn' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_bg',
			array(
				'label'     => __( 'Background', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-enquire-btn, {{WRAPPER}} .stcwb-quickview-btn' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->start_controls_tab( 'button_hover', array( 'label' => __( 'Hover', 'stc-woo-builder' ) ) );
		$this->add_control(
			'button_hover_color',
			array(
				'label'     => __( 'Text Color', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-enquire-btn:hover, {{WRAPPER}} .stcwb-quickview-btn:hover' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'button_hover_bg',
			array(
				'label'     => __( 'Background', 'stc-woo-builder' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .stcwb-enquire-btn:hover, {{WRAPPER}} .stcwb-quickview-btn:hover' => 'background-color: {{VALUE}};' ),
			)
		);
		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	/* ---------------------------------------------------------------------
	 * SHARED RENDER HELPERS.
	 * ------------------------------------------------------------------ */

	/**
	 * Normalize widget settings into Product_Query args.
	 *
	 * @param array<string,mixed> $s     Settings.
	 * @param int                 $paged Page number.
	 * @return array<string,mixed>
	 */
	protected function build_query_args( array $s, int $paged = 1 ): array {
		return array(
			'source'      => $s['source'] ?? 'latest',
			'per_page'    => (int) ( $s['per_page'] ?? 8 ),
			'paged'       => $paged,
			'orderby'     => $s['orderby'] ?? 'date',
			'order'       => $s['order'] ?? 'DESC',
			'categories'  => $s['categories'] ?? array(),
			'tags'        => $s['tags'] ?? array(),
			'brands'      => $s['brands'] ?? array(),
			'skus'        => $s['skus'] ?? '',
			'taxonomy'    => $s['taxonomy'] ?? '',
			'terms'       => $s['terms'] ?? '',
			'product_ids' => $s['product_ids'] ?? '',
			'related_to'  => is_product() ? get_queried_object_id() : 0,
		);
	}

	/**
	 * Build the card settings array passed to the Card_Renderer.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,mixed>
	 */
	protected function build_card_settings( array $s ): array {
		$card = array(
			'layout'     => $s['layout'] ?? 'layout-1',
			'image_size' => $s['image_size_size'] ?? ( $s['image_size'] ?? 'woocommerce_thumbnail' ),
		);

		foreach ( Card_Renderer::ELEMENTS as $el ) {
			$card[ 'show_' . $el ] = $s[ 'show_' . $el ] ?? '';
		}

		// Custom element order (Layout 8).
		if ( ! empty( $s['custom_order'] ) && is_array( $s['custom_order'] ) ) {
			$order = array();
			foreach ( $s['custom_order'] as $row ) {
				if ( ! empty( $row['element'] ) ) {
					$order[] = sanitize_key( $row['element'] );
				}
			}
			if ( $order ) {
				$card['element_order'] = $order;
			}
		}

		return $card;
	}
}
